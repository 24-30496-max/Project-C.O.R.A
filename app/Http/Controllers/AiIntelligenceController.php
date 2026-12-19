<?php

namespace App\Http\Controllers;

use App\Events\TelemetryUpdated;
use App\Exceptions\CommandRejected;
use App\Models\ActivityLog;
use App\Models\Alert;
use App\Models\Device;
use App\Models\Equipment;
use App\Models\SensorReading;
use App\Models\TargetRange;
use App\Models\TelemetryReading;
use App\Services\CoraAiStatusService;
use App\Services\EquipmentService;
use App\Support\SensorConverter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AiIntelligenceController extends Controller
{
    public function __construct(
        private EquipmentService $equipmentService,
        private CoraAiStatusService $aiStatus,
    ) {
    }

    public function index(): View
    {
        $context = $this->gatherTelemetryContext();
        $analysis = $this->calculateDeterministicAnalysis(
            $context['telemetry'],
            $context['active_errors'],
            $context['offline_sensors']
        );

        return view('dashboard.ai-intelligence', [
            'telemetry' => $context['telemetry'],
            'relays' => $context['relays'],
            'activeErrors' => $context['active_errors'],
            'analysis' => $analysis,
            'trendPoints' => $context['trend_points'],
            'historyLog' => $context['history_log'],
            'deviceId' => $context['device_id'],
            'lastSyncedAt' => $context['last_synced_at'],
        ]);
    }

    public function analyze(Request $request): JsonResponse
    {
        $pushToTft = $request->boolean('push_to_tft', false);
        $context = $this->gatherTelemetryContext();
        $geminiError = null;
        $result = $this->runGeminiAnalysis($context, $geminiError)
            ?? $this->calculateDeterministicAnalysis(
                $context['telemetry'],
                $context['active_errors'],
                $context['offline_sensors']
            );

        $stored = $this->aiStatus->storeFromAnalysis(Device::current(), $result);

        $result['pushed_to_tft'] = false;
        if ($pushToTft) {
            $this->broadcastToTft($context['device_id'], $stored);
            $result['pushed_to_tft'] = true;
            Log::info('TFT Page 6/6 summary pushed', [
                'source' => 'analyze',
                'device_id' => Device::current()?->id,
                'device_slug' => $context['device_id'],
                'status' => $stored['status'],
                'env_score' => $stored['env_score'],
                'updated_at' => $stored['updated_at'],
            ]);
        }

        return response()->json([
            'ok' => true,
            'analysis' => $result,
            'error' => $geminiError,
            'telemetry' => $context['telemetry'],
            'active_errors' => $context['active_errors'],
            'updated_at' => now()->format('g:i A'),
        ]);
    }

    public function tftSummary(Request $request): JsonResponse
    {
        $device = $request->attributes->get('device') ?? Device::current();
        $payload = $this->aiStatus->forDevice($device);

        Log::info('ESP32 fetched TFT Page 6/6 summary', [
            'device_id' => $device?->id,
            'device_slug' => $device?->slug,
            'status' => $payload['status'],
            'env_score' => $payload['env_score'],
            'updated_at' => $payload['updated_at'],
        ]);

        return response()->json($payload);
    }

    public function tftRefresh(Request $request): JsonResponse
    {
        $context = $this->gatherTelemetryContext();
        $result = $this->runGeminiAnalysis($context)
            ?? $this->calculateDeterministicAnalysis(
                $context['telemetry'],
                $context['active_errors'],
                $context['offline_sensors']
            );

        $this->aiStatus->storeFromAnalysis(Device::current(), $result);
        $this->broadcastToTft($context['device_id'], $result);

        return response()->json([
            'ok' => true,
            'page' => '6/6',
            'payload' => [
                'status' => $result['status'],
                'env_score' => $result['env_score'],
                'insight' => Str::limit($result['insight'], 68, ''),
                'forecast' => Str::limit($result['forecast'], 68, ''),
            ],
        ]);
    }

    public function ask(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'message' => ['required_without:question', 'nullable', 'string', 'max:500'],
            'question' => ['required_without:message', 'nullable', 'string', 'max:500'],
            'history' => ['nullable', 'array', 'max:20'],
            'push_to_tft' => ['nullable', 'boolean'],
        ]);

        $question = trim((string) ($validated['message'] ?? $validated['question'] ?? ''));
        $history = is_array($validated['history'] ?? null) ? $validated['history'] : [];
        $pushToTft = (bool) ($validated['push_to_tft'] ?? false);
        $context = $this->gatherTelemetryContext();

        $geminiError = null;
        $actionBadge = null;
        $answer = $this->runGeminiChat($question, $context, $history, $geminiError, $actionBadge, $request->user());

        if ($actionBadge !== null) {
            $context = $this->gatherTelemetryContext();
        }

        if ($answer === null) {
            $errorReply = $geminiError ?: 'Unable to reach Gemini API.';

            return response()->json([
                'ok' => false,
                'reply' => $errorReply,
                'answer' => $errorReply,
                'error' => $errorReply,
                'action_badge' => $actionBadge,
                'pushed_to_tft' => false,
                'telemetry' => $context['telemetry'],
                'relays' => $context['relays'],
                'timestamp' => now()->format('g:i A'),
            ], 200);
        }

        $answer = trim((string) preg_replace("/\n{3,}/", "\n\n", str_replace(["\r\n", "\r"], "\n", $answer)));

        $analysis = $this->calculateDeterministicAnalysis(
            $context['telemetry'],
            $context['active_errors'],
            $context['offline_sensors']
        );

        $device = Device::current();
        $pushed = false;

        if ($pushToTft) {
            try {
                $stored = $this->aiStatus->storeFromChat($device, $answer, $analysis, true);
                $this->broadcastToTft($context['device_id'], $stored);
                $pushed = true;

                Log::info('TFT Page 6/6 summary pushed', [
                    'source' => 'ask',
                    'device_id' => $device?->id,
                    'device_slug' => $context['device_id'],
                    'status' => $stored['status'],
                    'env_score' => $stored['env_score'],
                    'updated_at' => $stored['updated_at'],
                ]);
            } catch (\Throwable $e) {
                Log::error('TFT Page 6/6 summary push failed', [
                    'device_id' => $device?->id,
                    'device_slug' => $context['device_id'],
                    'error' => $e->getMessage(),
                ]);

                return response()->json([
                    'ok' => false,
                    'reply' => $answer,
                    'answer' => $answer,
                    'error' => 'Failed to push summary to TFT display: '.$e->getMessage(),
                    'action_badge' => $actionBadge,
                    'pushed_to_tft' => false,
                    'telemetry' => $context['telemetry'],
                    'relays' => $context['relays'],
                    'timestamp' => now()->format('g:i A'),
                ], 500);
            }
        } else {
            $this->aiStatus->storeFromChat($device, $answer, $analysis, false);
        }

        return response()->json([
            'ok' => true,
            'reply' => $answer,
            'answer' => $answer,
            'error' => null,
            'action_badge' => $actionBadge,
            'pushed_to_tft' => $pushed,
            'telemetry' => $context['telemetry'],
            'relays' => $context['relays'],
            'timestamp' => now()->format('g:i A'),
        ]);
    }

    private function gatherTelemetryContext(): array
    {
        $latestTr = TelemetryReading::query()->latest('id')->first();
        $latestSr = SensorReading::query()->latest('recorded_at')->first();
        $device = Device::current();
        $deviceId = $latestTr?->device_id ?? ($device?->slug ?? 'esp32-01');

        // Build normalized telemetry snapshot with safe fallbacks
        $telemetry = [
            'temp' => $latestTr?->temperature ?? $latestSr?->temperature_c ?? 30.0,
            'humidity' => $latestTr?->humidity ?? $latestSr?->humidity_pct ?? 64.0,
            'soil' => $latestTr?->soil_moisture
                ?? ($latestSr?->soil_raw !== null ? (SensorConverter::soilPct($latestSr->soil_raw) ?? 45.0) : 45.0),
            'tank_cm' => $latestTr?->water_level_cm ?? $latestSr?->water_distance_cm ?? 5.0,
            'lux' => $latestTr?->lux ?? $latestSr?->light_lux ?? 294.0,
            'mq135_v' => $latestTr?->air_volts
                ?? ($latestSr?->gas_raw !== null ? round(($latestSr->gas_raw / 4095) * 3.3, 2) : 0.12),
            'mq135_pct' => $latestSr?->gas_raw !== null
                ? (SensorConverter::gasPct($latestSr->gas_raw) ?? 5.0)
                : ($latestTr?->air_volts !== null ? round(max(0, min(100, ($latestTr->air_volts / 3.3) * 100)), 1) : 5.0),
            'mode' => strtoupper($latestTr?->mode ?? 'AUTO'),
            'estop' => (bool) ($latestTr?->estop ?? $latestSr?->emergency_stop ?? false),
            'has_live_data' => (bool) ($latestTr || $latestSr),
        ];

        // Relay / actuator states (aligned with ESP32-S3 V19: R1=Water Pump, R2=Ventilation Fans, R3=Grow Lights, R4=Misting Humidifier, SHADE=Mesh Cover)
        $equipment = Equipment::query()->get()->keyBy('key');
        $actuators = $latestTr?->actuators ?? [];
        $meshOpen = (bool) ($actuators['shade_mesh'] ?? $actuators['mesh_cover'] ?? $equipment->get('mesh_cover')?->is_on ?? false);
        $relays = [
            'R1' => (bool) ($actuators['R1'] ?? $actuators['water_pump'] ?? $actuators['pump'] ?? $equipment->get('water_pump')?->is_on ?? $equipment->get('pump')?->is_on ?? false),
            'R2' => (bool) ($actuators['R2'] ?? $actuators['ventilation_fans'] ?? $actuators['exhaust_fans'] ?? $actuators['exhaust_fan'] ?? $actuators['fans'] ?? $equipment->get('ventilation_fans')?->is_on ?? $equipment->get('fans')?->is_on ?? false),
            'R3' => (bool) ($actuators['R3'] ?? $actuators['grow_lights'] ?? $actuators['grow_light'] ?? $equipment->get('grow_lights')?->is_on ?? $equipment->get('light')?->is_on ?? false),
            'R4' => (bool) ($actuators['R4'] ?? $actuators['humidifier'] ?? $actuators['misting'] ?? $equipment->get('humidifier')?->is_on ?? $equipment->get('misting')?->is_on ?? false),
            'shade_deg' => (int) ($actuators['shade_deg'] ?? ($meshOpen ? 180 : 0)),
        ];

        // Active faults (ERR 000 - ERR 007)
        $openAlerts = Alert::open()->latest('id')->take(6)->get();
        $activeErrors = [];
        $offlineSensors = 0;

        if ($telemetry['estop']) {
            $activeErrors[] = 'ERR 000: E-STOP ENGAGED';
        }
        if ($telemetry['tank_cm'] > 15.0) {
            $activeErrors[] = 'ERR 002: LOW H2O';
        }
        foreach ($openAlerts as $alert) {
            $label = trim(($alert->code ? $alert->code.': ' : '').$alert->message);
            if ($label !== '' && ! in_array($label, $activeErrors, true)) {
                $activeErrors[] = $label;
            }
            if ($alert->code === 'ERR 004') {
                $offlineSensors++;
            }
        }

        // Last 30 minutes of readings for trend context
        $recent30m = TelemetryReading::query()
            ->where('created_at', '>=', now()->subMinutes(30))
            ->orderBy('id')
            ->get(['temperature', 'humidity', 'soil_moisture', 'water_level_cm', 'lux', 'air_volts', 'created_at']);

        // 24-hour trend points for chart
        $historyRows = TelemetryReading::query()
            ->where('created_at', '>=', now()->subHours(24))
            ->orderBy('id')
            ->get(['temperature', 'humidity', 'soil_moisture', 'water_level_cm', 'estop', 'created_at']);

        $trendPoints = [];
        if ($historyRows->isNotEmpty()) {
            $step = max(1, (int) floor($historyRows->count() / 8));
            foreach ($historyRows->nth($step)->take(8) as $row) {
                $rowTel = [
                    'temp' => $row->temperature ?? 30.0,
                    'humidity' => $row->humidity ?? 64.0,
                    'soil' => $row->soil_moisture ?? 45.0,
                    'tank_cm' => $row->water_level_cm ?? 5.0,
                    'estop' => (bool) $row->estop,
                ];
                $calc = $this->calculateDeterministicAnalysis($rowTel, $row->estop ? ['ERR 000'] : [], 0);
                $trendPoints[] = [
                    'score' => $calc['env_score'],
                    'status' => $calc['status'],
                    'time' => $row->created_at?->format('H:i') ?? '',
                ];
            }
        } else {
            $trendPoints = [
                ['score' => 94, 'status' => 'OPTIMAL', 'time' => '-24h'],
                ['score' => 93, 'status' => 'OPTIMAL', 'time' => '-20h'],
                ['score' => 86, 'status' => 'OPTIMAL', 'time' => '-16h'],
                ['score' => 81, 'status' => 'ATTENTION', 'time' => '-12h'],
                ['score' => 91, 'status' => 'OPTIMAL', 'time' => '-8h'],
                ['score' => 96, 'status' => 'OPTIMAL', 'time' => '-4h'],
                ['score' => 97, 'status' => 'OPTIMAL', 'time' => '-2h'],
                ['score' => 98, 'status' => 'OPTIMAL', 'time' => 'Now'],
            ];
        }

        // Recent AI / Alert history feed
        $historyLog = $openAlerts->map(fn ($a) => [
            'time' => $a->created_at?->format('g:i A') ?? 'Recent',
            'status' => strtoupper($a->severity ?? 'ATTENTION'),
            'message' => $a->message.($a->detail ? ' — '.$a->detail : ''),
        ])->values()->all();

        $lastSyncedAt = $latestTr?->created_at ?? $latestSr?->recorded_at ?? now();
        $latestTimestamp = $latestTr?->created_at ?? $latestSr?->recorded_at;
        $ageSeconds = $latestTimestamp !== null ? (int) abs(now()->diffInSeconds($latestTimestamp)) : null;
        $deviceStatus = ($ageSeconds !== null && $ageSeconds <= 30)
            ? "ONLINE (last seen {$ageSeconds}s ago)"
            : 'OFFLINE';

        $targetRanges = TargetRange::orderBy('id')
            ->get(['metric', 'label', 'unit', 'min_value', 'max_value'])
            ->map(fn (TargetRange $r) => [
                'metric' => $r->metric,
                'label' => $r->label,
                'unit' => $r->unit,
                'min' => $r->min_value,
                'max' => $r->max_value,
            ])
            ->values()
            ->all();

        return [
            'device_id' => $deviceId,
            'device_status' => $deviceStatus,
            'telemetry' => $telemetry,
            'relays' => $relays,
            'target_ranges' => $targetRanges,
            'active_errors' => $activeErrors,
            'offline_sensors' => $offlineSensors,
            'recent_30m' => $recent30m->toArray(),
            'trend_points' => $trendPoints,
            'history_log' => $historyLog,
            'last_synced_at' => $lastSyncedAt->format('g:i A'),
        ];
    }

    /**
     * Deterministic rule-based fallback calculator.
     */
    private function calculateDeterministicAnalysis(array $tel, array $activeErrors, int $offlineSensors): array
    {
        $score = 100;
        $warnings = [];
        $hasCriticalFault = false;

        foreach ($activeErrors as $err) {
            if (str_contains($err, 'ERR 000') || str_contains($err, 'ERR 003')) {
                $hasCriticalFault = true;
            }
        }

        if ($hasCriticalFault || ($tel['estop'] ?? false)) {
            $score = 12;
            $status = 'CRITICAL';

            return [
                'status' => $status,
                'env_score' => $score,
                'insight' => Str::limit('Critical fault / E-STOP active. All actuators halted safely.', 68, ''),
                'forecast' => Str::limit('Inspect hardware fault & release E-STOP before resuming.', 68, ''),
                'source' => 'deterministic',
            ];
        }

        if ($offlineSensors > 0) {
            $score -= (25 * $offlineSensors);
            $warnings[] = "{$offlineSensors} sensor offline (ERR 004)";
        }

        if (($tel['temp'] ?? 0) >= 40.0) {
            $score -= 18;
            $warnings[] = 'High temp '.number_format($tel['temp'], 1).'C';
        }
        if (($tel['humidity'] ?? 0) >= 82.0) {
            $score -= 18;
            $warnings[] = 'High RH '.round($tel['humidity']).'%';
        }
        if (($tel['soil'] ?? 100) < 35.0) {
            $score -= 18;
            $warnings[] = 'Dry soil '.round($tel['soil']).'%';
        }
        if (($tel['tank_cm'] ?? 0) > 15.0) {
            $score -= 18;
            $warnings[] = 'Low tank '.number_format($tel['tank_cm'], 1).'cm';
        }

        $score = max(0, min(100, $score));
        $status = $score < 50 ? 'CRITICAL' : ($score < 85 || ! empty($warnings) ? 'ATTENTION' : 'OPTIMAL');

        if (empty($warnings)) {
            $insight = sprintf(
                'Temp %.1fC & %d%% RH steady; all sensors nominal.',
                $tel['temp'],
                round($tel['humidity'])
            );
            $forecast = sprintf(
                'Soil %d%% holds ~6h; tank %.1fcm ready for next cycle.',
                round($tel['soil']),
                $tel['tank_cm']
            );
        } else {
            $insight = 'Attention: '.implode(', ', array_slice($warnings, 0, 2)).'.';
            if (($tel['tank_cm'] ?? 0) > 15.0) {
                $forecast = sprintf('Tank %.1fcm (>15cm cutoff): refill before pump runs.', $tel['tank_cm']);
            } elseif (($tel['soil'] ?? 100) < 35.0) {
                $forecast = sprintf('Soil %d%% (<40%% target): 8s pump cycle queues next.', round($tel['soil']));
            } elseif (($tel['temp'] ?? 0) >= 40.0) {
                $forecast = sprintf('Temp %.1fC high: fans & shade mesh stay engaged.', $tel['temp']);
            } elseif (($tel['humidity'] ?? 0) >= 82.0) {
                $forecast = sprintf('RH %d%% high: exhaust fans vent excess moisture.', round($tel['humidity']));
            } else {
                $forecast = sprintf('Soil %d%% & Temp %.1fC tracked; auto-caps active.', round($tel['soil']), $tel['temp']);
            }
        }

        return [
            'status' => $status,
            'env_score' => $score,
            'insight' => Str::limit($insight, 68, ''),
            'forecast' => Str::limit($forecast, 68, ''),
            'source' => 'deterministic',
        ];
    }

    private function buildSystemKnowledge(array $context): string
    {
        $rangesText = collect($context['target_ranges'] ?? [])
            ->map(function ($rng) {
                if ($rng['metric'] === 'soil_moisture' || $rng['metric'] === 'soil_raw') {
                    return 'Soil Moisture: '.($rng['min'] ?? 40).'-'.($rng['max'] ?? 75).'%';
                }
                if ($rng['metric'] === 'gas_raw') {
                    return 'MQ-135 Air Quality: 0-30%';
                }

                return sprintf(
                    '%s: %s-%s%s',
                    $rng['label'],
                    $rng['min'] ?? 'unset',
                    $rng['max'] ?? 'unset',
                    $rng['unit'] ? ' '.$rng['unit'] : ''
                );
            })
            ->implode('; ');

        return "System Architecture & Safety Rules:\n"
            ."- 5 Actuators: R1 Water Pump, R2 Ventilation Fans, R3 Grow Lights, R4 Misting Humidifier, and Retractable Mesh Cover (0-180 deg).\n"
            ."- ESP32-S3 Deterministic Safety Caps: 8s max pump runtime per watering cycle, 30m (1800s) mandatory pump cooldown lockout after shutoff, 15 cm ultrasonic low-tank cutoff (ERR 002 blocks pump), and MQ-135 >= 65% gas alarm (ERR 005 forces ventilation).\n"
            ."- Percentage-Based Targets: Soil Moisture 40-75%, MQ-135 Air Quality 0-30%. Active Target Ranges: ".($rangesText ?: 'Standard greenhouse defaults').'.';
    }

    private function runGeminiAnalysis(array $context, ?string &$error = null): ?array
    {
        $apiKey = env('GEMINI_API_KEY') ?: config('services.gemini.key');
        if (empty($apiKey)) {
            $error = 'GEMINI_API_KEY is not configured; using deterministic fallback.';
            return null;
        }

        $endpoint = $this->buildGeminiEndpoint((string) $apiKey);
        $knowledge = $this->buildSystemKnowledge($context);

        $prompt = "You are C.O.R.A. AI for an ESP32-S3 greenhouse controller. Analyze the live telemetry, active faults (ERR 000-ERR 007), and 30-min trend below.\n"
            .$knowledge."\n\n"
            ."Telemetry: ".json_encode($context['telemetry'])."\n"
            ."Relays: ".json_encode($context['relays'])."\n"
            ."Active Errors: ".json_encode($context['active_errors'])."\n"
            ."30m Trend samples: ".json_encode(array_slice($context['recent_30m'], -10))."\n\n"
            ."Instructions:\n"
            ."- [INSIGHT] (max 68 chars): Name the exact sensor, value, or fault needing attention right now (or confirm all nominal with key values).\n"
            ."- [FORECAST] (max 68 chars): Give a specific, short prediction based on actual readings, thresholds, and safety caps (e.g. pump 8s cycle / 30m cooldown / 15cm cutoff). Never write generic filler like 'Monitor greenhouse thresholds'.\n"
            .'Return ONLY strict JSON matching: {"status":"OPTIMAL|ATTENTION|CRITICAL","env_score":0-100,"insight":"max 68 chars","forecast":"max 68 chars"}';

        try {
            $response = Http::withoutVerifying()->timeout(15)->post($endpoint, [
                'contents' => [['parts' => [['text' => $prompt]]]],
                'generationConfig' => [
                    'responseMimeType' => 'application/json',
                    'temperature' => 0.2,
                ],
            ]);

            if ($response->failed()) {
                $error = 'API Error ('.$response->status().'): '.($response->json('error.message') ?? 'Request failed');
                return null;
            }

            $text = (string) data_get($response->json(), 'candidates.0.content.parts.0.text', '');
            $cleanText = preg_replace('/^```(?:json)?\s*|\s*```$/m', '', trim($text));
            $parsed = json_decode($cleanText, true);

            if (! is_array($parsed) || ! isset($parsed['status'], $parsed['env_score'], $parsed['insight'], $parsed['forecast'])) {
                $error = 'Gemini returned invalid JSON structure; using deterministic fallback.';
                return null;
            }

            $status = strtoupper((string) $parsed['status']);
            if (! in_array($status, ['OPTIMAL', 'ATTENTION', 'CRITICAL'], true)) {
                $status = 'ATTENTION';
            }

            return [
                'status' => $status,
                'env_score' => max(0, min(100, (int) $parsed['env_score'])),
                'insight' => Str::limit($this->aiStatus->sanitizePlainText((string) $parsed['insight']), 68, ''),
                'forecast' => Str::limit($this->aiStatus->sanitizePlainText((string) $parsed['forecast']), 68, ''),
                'source' => 'gemini',
            ];
        } catch (\Throwable $e) {
            $error = 'API Error: '.$e->getMessage();
            return null;
        }
    }

    private function runGeminiChat(
        string $question,
        array $context,
        array $history = [],
        ?string &$error = null,
        ?string &$actionBadge = null,
        $user = null
    ): ?string {
        $apiKey = env('GEMINI_API_KEY') ?: config('services.gemini.key');
        if (empty($apiKey)) {
            $error = 'API Error: GEMINI_API_KEY is missing in .env.';
            return null;
        }

        $endpoint = $this->buildGeminiEndpoint((string) $apiKey);

        $t = $context['telemetry'];
        $r = $context['relays'];
        $faultsText = empty($context['active_errors']) ? 'None' : implode(', ', $context['active_errors']);
        $rangesText = collect($context['target_ranges'] ?? [])
            ->map(function ($rng) {
                if ($rng['metric'] === 'soil_moisture' || $rng['metric'] === 'soil_raw') {
                    return 'Soil Moisture (%): '.($rng['min'] ?? 40).'–'.($rng['max'] ?? 75).' %';
                }
                if ($rng['metric'] === 'gas_raw') {
                    return 'MQ-135 Air Quality (%): 0–30 %';
                }

                return sprintf(
                    '%s (%s): %s–%s%s',
                    $rng['metric'],
                    $rng['label'],
                    $rng['min'] ?? 'unset',
                    $rng['max'] ?? 'unset',
                    $rng['unit'] ? ' '.$rng['unit'] : ''
                );
            })
            ->implode('; ');

        $knowledge = $this->buildSystemKnowledge($context);

        $systemInstruction = sprintf(
            "You are C.O.R.A. AI, a friendly, natural-sounding greenhouse assistant and operator copilot.\n"
            ."%s\n"
            ."Device Status: %s\n"
            ."Mode: %s | Actuators: R1 Water Pump=%s, R2 Ventilation Fans=%s, R3 Grow Lights=%s, R4 Misting Humidifier=%s, Retractable Mesh Cover=%d deg\n"
            ."Live Telemetry: Temp %.1f°C, Humidity %.0f%%, Soil Moisture %.0f%% (Target: 40–75%%), Tank %.1f cm, Light %.0f lux, MQ-135 Air Quality %.0f%% (Target: 0–30%%), Active Faults: %s\n"
            ."Target Threshold Ranges: %s\n\n"
            ."Complete Project C.O.R.A. Hardware Map (ESP32-S3 + Dashboard):\n"
            ."- R1 -> Water Pump (key: water_pump; aliases: pump, water pump, irrigation, watering)\n"
            ."- R2 -> Ventilation Fans (key: ventilation_fans; 2 intake + 1 exhaust 12V fans; aliases: ventilation fans, fans, fan, exhaust fan, exhaust fans, intake fan, blower)\n"
            ."- R3 -> Grow Lights (key: grow_lights; LED grow lights; aliases: grow lights, grow light, lights, light, LED, lamp)\n"
            ."- R4 -> Misting Humidifier (key: humidifier; aliases: misting humidifier, humidifier, misting, mist, mister, fogger)\n"
            ."- shade -> Retractable Mesh Cover Servo (key: mesh_cover; 0-180 deg; aliases: shade, mesh, mesh cover, retractable mesh cover, shade mesh, cover, canopy)\n\n"
            ."Natural Command Phrasing Rules:\n"
            ."- \"open\" / \"turn on\" / \"start\" + an electrical actuator (water pump, ventilation fans, misting humidifier, grow lights) = turn that relay ON (e.g., \"open grow light\" -> set_relay(relay=\"R3\", state=\"ON\"); \"open fan\" -> set_relay(relay=\"R2\", state=\"ON\")).\n"
            ."- \"close\" / \"turn off\" / \"stop\" + an electrical actuator = turn that relay OFF.\n"
            ."- \"open shade\" / \"close shade\" / \"retract\" / \"mesh\" / \"cover\" = control the Retractable Mesh Cover servo via set_relay(relay=\"shade\", state=\"180\" to open/deploy or \"0\" to close/retract, or exact angle 0-180).\n\n"
            ."Tool, Safety & Confirmation Guardrails:\n"
            ."- Only call set_relay, set_mode, or update_threshold when the operator gives a direct, explicit command targeting a specific known actuator or setting.\n"
            ."- NEVER guess or default to shade (180°) when a command is unclear or does not clearly match one of the 5 actuators above. Instead, ask the user to clarify which actuator they mean.\n"
            ."- If the request changes critical irrigation/thresholds indirectly (e.g., \"Cool it down\", \"Water the plants\", \"Adjust thresholds for lettuce\"), do NOT call any tool yet—ask for confirmation with the exact proposed action first.\n"
            ."- Always confirm actuator actions using the friendly equipment name (e.g., \"Grow lights turned ON\", \"Ventilation fans turned ON\", \"Water pump turned OFF\", \"Misting humidifier turned ON\", \"Retractable mesh cover set to 180°\"). NEVER reply with raw relay codes like R1, R2, R3, or R4.\n"
            ."- For casual greetings or general chat, reply naturally without dumping sensor numbers unless asked.\n\n"
            ."Formatting Rules:\n"
            ."- Always report Soil Moisture in %% (target 40–75%%) and MQ-135 Air Quality in %% (target 0–30%%), never raw ADC or voltage.\n"
            ."- For sensor summaries, diagnostics, or status checks, use clean Markdown bullet points (`- `) with bolded key labels, live values, italic target ranges, and bolded warnings, e.g.:\n"
            ."  - **Light Level:** 5 lux *(Target: 100–300)* — **Warning: Low light**\n"
            ."- Keep responses concise and easy to scan. Do not use hashtags (#) or code blocks.",
            $knowledge,
            $context['device_status'] ?? 'OFFLINE',
            $t['mode'],
            $r['R1'] ? 'ON' : 'OFF',
            $r['R2'] ? 'ON' : 'OFF',
            $r['R3'] ? 'ON' : 'OFF',
            $r['R4'] ? 'ON' : 'OFF',
            $r['shade_deg'],
            $t['temp'],
            $t['humidity'],
            $t['soil'],
            $t['tank_cm'],
            $t['lux'],
            $t['mq135_pct'] ?? 5.0,
            $faultsText,
            $rangesText ?: 'None configured'
        );

        $tools = [[
            'functionDeclarations' => [
                [
                    'name' => 'set_relay',
                    'description' => 'Control a greenhouse actuator: R1 (Water Pump), R2 (Ventilation Fans), R3 (Grow Lights), R4 (Misting Humidifier), or shade (Retractable Mesh Cover servo, 0-180 degrees). Automatically switches mode to MANUAL.',
                    'parameters' => [
                        'type' => 'OBJECT',
                        'properties' => [
                            'relay' => [
                                'type' => 'STRING',
                                'description' => 'Target actuator: R1 (Water Pump), R2 (Ventilation Fans), R3 (Grow Lights), R4 (Misting Humidifier), or shade (Retractable Mesh Cover)',
                                'enum' => ['R1', 'R2', 'R3', 'R4', 'shade'],
                            ],
                            'state' => [
                                'type' => 'STRING',
                                'description' => 'ON or OFF for R1/R2/R3/R4, or angle 0-180 (0=close/retract, 180=open) for shade',
                            ],
                        ],
                        'required' => ['relay', 'state'],
                    ],
                ],
                [
                    'name' => 'set_mode',
                    'description' => 'Switch greenhouse control mode between AUTO and MANUAL.',
                    'parameters' => [
                        'type' => 'OBJECT',
                        'properties' => [
                            'mode' => [
                                'type' => 'STRING',
                                'description' => 'Control mode: AUTO or MANUAL',
                                'enum' => ['AUTO', 'MANUAL'],
                            ],
                        ],
                        'required' => ['mode'],
                    ],
                ],
                [
                    'name' => 'update_threshold',
                    'description' => 'Update target min/max threshold range for a greenhouse metric.',
                    'parameters' => [
                        'type' => 'OBJECT',
                        'properties' => [
                            'metric' => [
                                'type' => 'STRING',
                                'description' => 'Metric key: temperature_c, humidity_pct, soil_moisture, light_lux, gas_raw, or water_distance_cm',
                            ],
                            'min' => [
                                'type' => 'NUMBER',
                                'description' => 'Optional minimum threshold value',
                            ],
                            'max' => [
                                'type' => 'NUMBER',
                                'description' => 'Optional maximum threshold value',
                            ],
                        ],
                        'required' => ['metric'],
                    ],
                ],
            ],
        ]];

        $contents = [];
        foreach (array_slice($history, -10) as $turn) {
            if (! is_array($turn) || empty($turn['text'])) {
                continue;
            }
            $role = ($turn['role'] ?? 'user') === 'model' ? 'model' : 'user';
            $contents[] = [
                'role' => $role,
                'parts' => [['text' => (string) $turn['text']]],
            ];
        }
        $contents[] = [
            'role' => 'user',
            'parts' => [['text' => $question]],
        ];

        try {
            $response = Http::withoutVerifying()->timeout(15)->post($endpoint, [
                'system_instruction' => [
                    'parts' => [['text' => $systemInstruction]],
                ],
                'tools' => $tools,
                'contents' => $contents,
                'generationConfig' => [
                    'temperature' => 0.4,
                    'maxOutputTokens' => 350,
                ],
            ]);

            if ($response->failed()) {
                $error = 'API Error ('.$response->status().'): '.($response->json('error.message') ?? 'Request failed');
                return null;
            }

            $parts = data_get($response->json(), 'candidates.0.content.parts', []);
            $functionCall = null;
            $textParts = [];

            foreach ($parts as $part) {
                if (isset($part['functionCall']['name'])) {
                    $functionCall = $part['functionCall'];
                    break;
                }
                if (isset($part['text'])) {
                    $textParts[] = $part['text'];
                }
            }

            if ($functionCall !== null) {
                $fnName = (string) $functionCall['name'];
                $fnArgs = is_array($functionCall['args'] ?? null) ? $functionCall['args'] : [];
                $toolResult = $this->executeGeminiTool($fnName, $fnArgs, $user);

                if ($toolResult['ok'] && ! empty($toolResult['badge'])) {
                    $actionBadge = $toolResult['badge'];
                }

                $contents[] = [
                    'role' => 'model',
                    'parts' => [['functionCall' => $functionCall]],
                ];
                $contents[] = [
                    'role' => 'user',
                    'parts' => [[
                        'functionResponse' => [
                            'name' => $fnName,
                            'response' => [
                                'ok' => $toolResult['ok'],
                                'message' => $toolResult['message'],
                                'badge' => $toolResult['badge'],
                            ],
                        ],
                    ]],
                ];

                $followUp = Http::withoutVerifying()->timeout(15)->post($endpoint, [
                    'system_instruction' => [
                        'parts' => [['text' => $systemInstruction]],
                    ],
                    'tools' => $tools,
                    'contents' => $contents,
                    'generationConfig' => [
                        'temperature' => 0.4,
                        'maxOutputTokens' => 300,
                    ],
                ]);

                if ($followUp->successful()) {
                    $followText = $this->aiStatus->sanitizePlainText((string) data_get($followUp->json(), 'candidates.0.content.parts.0.text', ''));
                    if ($followText !== '') {
                        return $followText;
                    }
                }

                return $this->aiStatus->sanitizePlainText((string) $toolResult['message']);
            }

            $text = $this->aiStatus->sanitizePlainText(implode("\n", $textParts));
            if ($text === '') {
                $error = 'API Error: Gemini returned an empty response.';
                return null;
            }

            return $text;
        } catch (\Throwable $e) {
            $error = 'API Error: '.$e->getMessage();
            return null;
        }
    }

    private function executeGeminiTool(string $name, array $args, $user = null): array
    {
        return match ($name) {
            'set_relay' => $this->executeSetRelay($args, $user),
            'set_mode' => $this->executeSetMode($args, $user),
            'update_threshold' => $this->executeUpdateThreshold($args, $user),
            default => ['ok' => false, 'message' => "Unknown tool: {$name}", 'badge' => null],
        };
    }

    private function executeSetRelay(array $args, $user = null): array
    {
        $rawRelay = strtoupper(trim((string) ($args['relay'] ?? '')));
        $rawState = strtoupper(trim((string) ($args['state'] ?? '')));

        $relayAliases = [
            'R1' => 'R1', 'WATER_PUMP' => 'R1', 'PUMP' => 'R1',
            'R2' => 'R2', 'VENTILATION_FANS' => 'R2', 'EXHAUST_FAN' => 'R2', 'EXHAUST_FANS' => 'R2', 'FANS' => 'R2', 'FAN' => 'R2',
            'R3' => 'R3', 'GROW_LIGHTS' => 'R3', 'GROW_LIGHT' => 'R3', 'LIGHTS' => 'R3', 'LIGHT' => 'R3',
            'R4' => 'R4', 'HUMIDIFIER' => 'R4', 'MISTING' => 'R4', 'MIST' => 'R4',
            'SHADE' => 'SHADE', 'MESH' => 'SHADE', 'MESH_COVER' => 'SHADE', 'SHADE_MESH' => 'SHADE', 'COVER' => 'SHADE',
        ];
        $relay = $relayAliases[$rawRelay] ?? null;

        if ($relay === null) {
            return ['ok' => false, 'message' => 'Unknown actuator. Specify Water Pump, Ventilation Fans, Grow Lights, Misting Humidifier, or Retractable Mesh Cover.', 'badge' => null];
        }

        $latestTr = TelemetryReading::query()->latest('id')->first();

        if ($relay === 'SHADE') {
            if (in_array($rawState, ['OPEN', 'ON', 'TRUE', '1'], true)) {
                $angle = 180;
            } elseif (in_array($rawState, ['CLOSE', 'CLOSED', 'RETRACT', 'OFF', 'FALSE', '0'], true)) {
                $angle = 0;
            } else {
                $angle = max(0, min(180, (int) $rawState));
            }

            $on = $angle > 0;
            $equipment = Equipment::where('key', 'mesh_cover')->first();

            if ($equipment && $user) {
                try {
                    $this->equipmentService->request($user, $equipment, $on);
                } catch (CommandRejected $e) {
                    return ['ok' => false, 'message' => $e->getMessage(), 'badge' => null];
                }
            }

            if ($latestTr) {
                $actuators = is_array($latestTr->actuators) ? $latestTr->actuators : [];
                $actuators['shade_deg'] = $angle;
                $actuators['shade_mesh'] = $on;
                $latestTr->forceFill(['mode' => 'MANUAL', 'actuators' => $actuators])->save();
            }

            ActivityLog::record('ai.set_relay', "C.O.R.A. AI set Retractable mesh cover to {$angle}° (MANUAL)", ['relay' => 'shade', 'angle' => $angle], $user);

            return [
                'ok' => true,
                'message' => "Retractable mesh cover set to {$angle}° and system mode switched to MANUAL.",
                'badge' => "Mesh Cover: {$angle}°",
            ];
        }

        $isOn = in_array($rawState, ['ON', '1', 'TRUE', 'START', 'OPEN'], true);
        $isOff = in_array($rawState, ['OFF', '0', 'FALSE', 'STOP', 'CLOSE'], true);

        $relayMap = [
            'R1' => ['keys' => ['water_pump', 'pump'], 'label' => 'Water pump', 'alias' => 'water_pump'],
            'R2' => ['keys' => ['ventilation_fans', 'fans', 'exhaust'], 'label' => 'Ventilation fans', 'alias' => 'ventilation_fans'],
            'R3' => ['keys' => ['grow_lights', 'light'], 'label' => 'Grow lights', 'alias' => 'grow_lights'],
            'R4' => ['keys' => ['humidifier', 'misting'], 'label' => 'Misting humidifier', 'alias' => 'humidifier'],
        ];
        $meta = $relayMap[$relay];

        if (! $isOn && ! $isOff) {
            return ['ok' => false, 'message' => "Invalid state for {$meta['label']}. Use ON or OFF.", 'badge' => null];
        }

        $equipment = Equipment::whereIn('key', $meta['keys'])->first();

        if ($equipment && $user) {
            try {
                $this->equipmentService->request($user, $equipment, $isOn);
            } catch (CommandRejected $e) {
                return ['ok' => false, 'message' => $e->getMessage(), 'badge' => null];
            }
        }

        if ($latestTr) {
            $actuators = is_array($latestTr->actuators) ? $latestTr->actuators : [];
            $actuators[$relay] = $isOn;
            $actuators[$meta['alias']] = $isOn;
            $latestTr->forceFill(['mode' => 'MANUAL', 'actuators' => $actuators])->save();
        }

        $stateLabel = $isOn ? 'ON' : 'OFF';
        ActivityLog::record('ai.set_relay', "C.O.R.A. AI turned {$meta['label']} {$stateLabel} (MANUAL)", ['relay' => $relay, 'equipment' => $meta['alias'], 'on' => $isOn], $user);

        return [
            'ok' => true,
            'message' => "{$meta['label']} turned {$stateLabel} and system mode switched to MANUAL.",
            'badge' => "{$meta['label']}: {$stateLabel}",
        ];
    }

    private function executeSetMode(array $args, $user = null): array
    {
        $mode = strtoupper(trim((string) ($args['mode'] ?? '')));
        if (! in_array($mode, ['AUTO', 'MANUAL'], true)) {
            return ['ok' => false, 'message' => 'Invalid mode. Use AUTO or MANUAL.', 'badge' => null];
        }

        $latestTr = TelemetryReading::query()->latest('id')->first();
        if ($latestTr) {
            $latestTr->forceFill(['mode' => $mode])->save();
        }

        ActivityLog::record('ai.set_mode', "C.O.R.A. AI switched system mode to {$mode}", ['mode' => $mode], $user);

        return [
            'ok' => true,
            'message' => "System mode switched to {$mode}.",
            'badge' => "MODE: {$mode}",
        ];
    }

    private function executeUpdateThreshold(array $args, $user = null): array
    {
        $rawMetric = strtolower(trim((string) ($args['metric'] ?? '')));
        $metricMap = [
            'temp' => 'temperature_c',
            'temperature' => 'temperature_c',
            'temperature_c' => 'temperature_c',
            'humidity' => 'humidity_pct',
            'rh' => 'humidity_pct',
            'humidity_pct' => 'humidity_pct',
            'soil' => 'soil_moisture',
            'soil_moisture' => 'soil_moisture',
            'soil_raw' => 'soil_moisture',
            'light' => 'light_lux',
            'lux' => 'light_lux',
            'light_lux' => 'light_lux',
            'gas' => 'gas_raw',
            'mq135' => 'gas_raw',
            'gas_raw' => 'gas_raw',
            'water' => 'water_distance_cm',
            'tank' => 'water_distance_cm',
            'water_distance_cm' => 'water_distance_cm',
        ];

        $metric = $metricMap[$rawMetric] ?? $rawMetric;
        $range = TargetRange::where('metric', $metric)->first()
            ?? ($metric === 'soil_moisture' ? TargetRange::where('metric', 'soil_raw')->first() : null);

        if (! $range) {
            return ['ok' => false, 'message' => "Unknown target range metric: {$rawMetric}.", 'badge' => null];
        }

        $bounds = [
            'temperature_c' => [10.0, 45.0, '°C'],
            'humidity_pct' => [0.0, 100.0, '%'],
            'soil_moisture' => [0.0, 100.0, '%'],
            'soil_raw' => [0.0, 100.0, '%'],
            'light_lux' => [0.0, 50000.0, 'lx'],
            'gas_raw' => [0.0, 4095.0, ''],
            'water_distance_cm' => [0.0, 40.0, 'cm'],
        ];
        [$hardMin, $hardMax, $unit] = $bounds[$metric] ?? [-100000.0, 1000000.0, $range->unit ?? ''];

        $newMin = array_key_exists('min', $args) && $args['min'] !== null ? (float) $args['min'] : $range->min_value;
        $newMax = array_key_exists('max', $args) && $args['max'] !== null ? (float) $args['max'] : $range->max_value;

        if ($newMin !== null && ($newMin < $hardMin || $newMin > $hardMax)) {
            return ['ok' => false, 'message' => "Rejected: {$range->label} min ({$newMin}) must be within {$hardMin}–{$hardMax}{$unit}.", 'badge' => null];
        }
        if ($newMax !== null && ($newMax < $hardMin || $newMax > $hardMax)) {
            return ['ok' => false, 'message' => "Rejected: {$range->label} max ({$newMax}) must be within {$hardMin}–{$hardMax}{$unit}.", 'badge' => null];
        }
        if ($newMin !== null && $newMax !== null && $newMax < $newMin) {
            return ['ok' => false, 'message' => "Rejected: max ({$newMax}) cannot be less than min ({$newMin}).", 'badge' => null];
        }

        $range->min_value = $newMin;
        $range->max_value = $newMax;
        $range->updated_by = $user?->id;
        $range->save();

        ActivityLog::record('targets.update', "C.O.R.A. AI changed target range: {$range->label}", [
            'metric' => $metric,
            'min' => $newMin,
            'max' => $newMax,
        ], $user);

        $shortLabel = strtoupper(str_replace(['_c', '_pct', '_raw', '_lux', '_distance_cm'], '', $metric));
        $badgeVal = ($newMin ?? '—').'–'.($newMax ?? '—').$unit;

        return [
            'ok' => true,
            'message' => "{$range->label} target updated to {$badgeVal}.",
            'badge' => "{$shortLabel}: {$badgeVal}",
        ];
    }

    private function buildGeminiEndpoint(string $apiKey): string
    {
        $rawModel = trim((string) (env('GEMINI_MODEL') ?: config('services.gemini.model', 'gemini-3.5-flash-lite')));
        $model = preg_replace('/^models\//', '', $rawModel);

        return "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key=".trim($apiKey);
    }

    private function broadcastToTft(string $deviceId, array $result): void
    {
        TelemetryUpdated::dispatch($deviceId, [
            'ai_summary' => [
                'page' => '6/6',
                'status' => $result['status'],
                'env_score' => $result['env_score'],
                'insight' => Str::limit($result['insight'], 68, ''),
                'forecast' => Str::limit($result['forecast'], 68, ''),
                'updated_at' => now()->format('g:i A'),
            ],
        ]);
    }
}
