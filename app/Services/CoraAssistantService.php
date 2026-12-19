<?php

namespace App\Services;

use App\Models\Alert;
use App\Models\ContactMessage;
use App\Models\Device;
use App\Models\EquipmentCommand;
use App\Models\EquipmentEvent;
use App\Models\SensorReading;
use App\Models\TargetRange;
use App\Models\Task;
use App\Models\TelemetryReading;
use App\Support\SensorConverter;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * Shared AI assistant service for Version 0.3 Smart Operations & Content Assistants:
 * - Maintenance task suggestions (Tasks page)
 * - Contact inbox triage & reply drafts (Messages inbox)
 * - Field-note article drafting from greenhouse logs (Articles CMS)
 *
 * Uses Gemini when configured and falls back deterministically offline or without API credits.
 * Read-only against ESP32-S3 telemetry and threshold rules.
 */
class CoraAssistantService
{
    public function __construct(
        private CoraAiStatusService $aiStatus,
    ) {
    }

    /**
     * Generate 2-4 actionable maintenance task suggestions from live sensors, alerts, and equipment logs.
     */
    public function suggestMaintenanceTasks(): array
    {
        $context = $this->gatherOperationsContext();
        $geminiError = null;

        $prompt = "You are C.O.R.A. Operations Assistant for an ESP32-S3 smart greenhouse.\n"
            ."Based ONLY on the live telemetry, open/recent alerts, equipment command/override logs, and open tasks below, "
            ."suggest 2 to 4 concrete, non-duplicate staff maintenance tasks.\n"
            ."Telemetry: ".json_encode($context['telemetry'])."\n"
            ."Target Ranges: ".json_encode($context['targets'])."\n"
            ."Recent/Open Alerts: ".json_encode($context['alerts'])."\n"
            ."Recent Equipment Commands/Overrides: ".json_encode($context['commands'])."\n"
            ."Recent Equipment Events: ".json_encode($context['events'])."\n"
            ."Already Open Tasks: ".json_encode($context['open_task_titles'])."\n\n"
            ."Return ONLY strict JSON matching:\n"
            .'{"tasks":[{"title":"concise action title (max 80 chars)","priority":"low|normal|high","category":"Irrigation|Climate|Sensors|Air Quality|Hardware|Preventive","reason":"1 concise sentence referencing actual sensor values, alert codes, or override logs"}]}';

        $parsed = $this->callGeminiJson($prompt, $geminiError, 0.3);

        if (is_array($parsed) && ! empty($parsed['tasks']) && is_array($parsed['tasks'])) {
            $tasks = [];
            foreach (array_slice($parsed['tasks'], 0, 4) as $item) {
                if (! is_array($item) || empty($item['title'])) {
                    continue;
                }
                $priority = strtolower((string) ($item['priority'] ?? 'normal'));
                if (! in_array($priority, ['low', 'normal', 'high'], true)) {
                    $priority = 'normal';
                }
                $tasks[] = [
                    'title' => Str::limit($this->aiStatus->sanitizePlainText((string) $item['title']), 120, ''),
                    'priority' => $priority,
                    'category' => Str::limit($this->aiStatus->sanitizePlainText((string) ($item['category'] ?? 'Operations')), 40, ''),
                    'reason' => Str::limit($this->aiStatus->sanitizePlainText((string) ($item['reason'] ?? 'Recommended based on current greenhouse logs.')), 220, ''),
                ];
            }

            if (count($tasks) >= 2) {
                return [
                    'tasks' => $tasks,
                    'source' => 'gemini',
                    'note' => null,
                ];
            }
        }

        return [
            'tasks' => $this->fallbackMaintenanceTasks($context),
            'source' => 'fallback',
            'note' => $geminiError,
        ];
    }

    /**
     * Fast deterministic category/priority classification for inbox list badges on load.
     */
    public function quickClassify(ContactMessage $message): array
    {
        $haystack = strtolower($message->subject.' '.$message->message.' '.($message->type ?? ''));

        $category = 'Support';
        $priority = 'normal';

        if (preg_match('/\b(urgent|emergency|broken|down|offline|leak|fire|smoke|critical|err\s*00\d|immediately|asap)\b/', $haystack)) {
            $category = 'Urgent';
            $priority = 'urgent';
        } elseif (preg_match('/\b(partner|partnership|collaborat|sponsor|grant|research|university|school|pilot|deploy)\b/', $haystack)) {
            $category = 'Partnership';
            $priority = 'high';
        } elseif (preg_match('/\b(price|pricing|quote|buy|purchase|order|cost|plan|demo|sales|subscription|commercial)\b/', $haystack)) {
            $category = 'Sales';
            $priority = 'high';
        } elseif (preg_match('/\b(feedback|suggest|feature|love|great|thank|improve|idea|review|ui|dashboard)\b/', $haystack) || $message->type === 'feedback') {
            $category = 'Feedback';
            $priority = 'low';
        } elseif ($message->type === 'bug' || preg_match('/\b(bug|error|issue|help|trouble|not working|fail|unable|login|sensor|wifi|esp32)\b/', $haystack)) {
            $category = 'Support';
            $priority = 'high';
        }

        return [
            'category' => $category,
            'priority' => $priority,
        ];
    }

    /**
     * Triage a contact message and generate a concise, polite reply draft.
     */
    public function triageContactMessage(ContactMessage $message): array
    {
        $quick = $this->quickClassify($message);
        $geminiError = null;

        $prompt = "You are C.O.R.A. Inbox Assistant for Project C.O.R.A. (a smart greenhouse & SDG 2 agricultural telemetry platform).\n"
            ."Classify the contact message below and write a concise, polite, ready-to-send email reply.\n"
            ."Sender Name: {$message->name}\n"
            ."Sender Email: {$message->email}\n"
            ."Submitted Type: {$message->type}\n"
            ."Subject: {$message->subject}\n"
            ."Message:\n{$message->message}\n\n"
            ."Return ONLY strict JSON matching:\n"
            .'{"category":"Support|Sales|Partnership|Feedback|Urgent","priority":"urgent|high|normal|low","reason":"short 1-sentence triage rationale","reply_draft":"polite plain-text email reply addressed to the sender and signed by Project C.O.R.A. Team"}';

        $parsed = $this->callGeminiJson($prompt, $geminiError, 0.35);

        if (is_array($parsed) && ! empty($parsed['category']) && ! empty($parsed['reply_draft'])) {
            $allowedCategories = ['Support', 'Sales', 'Partnership', 'Feedback', 'Urgent'];
            $category = ucfirst(strtolower((string) $parsed['category']));
            if (! in_array($category, $allowedCategories, true)) {
                $category = $quick['category'];
            }

            $priority = strtolower((string) ($parsed['priority'] ?? $quick['priority']));
            if (! in_array($priority, ['urgent', 'high', 'normal', 'low'], true)) {
                $priority = $quick['priority'];
            }

            return [
                'category' => $category,
                'priority' => $priority,
                'reason' => $this->aiStatus->sanitizePlainText((string) ($parsed['reason'] ?? 'Classified from message content.')),
                'reply_draft' => $this->aiStatus->sanitizePlainText((string) $parsed['reply_draft']),
                'source' => 'gemini',
                'note' => null,
            ];
        }

        return $this->fallbackTriage($message, $quick, $geminiError);
    }

    /**
     * Summarize recent greenhouse sensor trends, alerts, and equipment activity into a CMS field-note draft.
     */
    public function draftFieldNote(?string $topic = null, string $dateRange = '7d'): array
    {
        $summary = $this->gatherFieldNoteContext($dateRange);
        $topicText = trim((string) $topic);
        $geminiError = null;

        $prompt = "You are C.O.R.A. Editorial Assistant for Project C.O.R.A. (an SDG 2 Zero Hunger smart greenhouse).\n"
            ."Write a clear, factual Field Note article in Markdown based on the greenhouse logs below.\n"
            .($topicText !== '' ? "Requested Focus/Topic: {$topicText}\n" : '')
            ."Period: {$summary['period_label']}\n"
            ."Sensor Summary: ".json_encode($summary['sensors'])."\n"
            ."Alerts Summary: ".json_encode($summary['alerts'])."\n"
            ."Equipment Activity: ".json_encode($summary['equipment'])."\n\n"
            ."Return ONLY strict JSON matching:\n"
            .'{"title":"compelling title (max 120 chars)","category":"Telemetry|Growing Guides|Irrigation|Sensors|Project Updates|SDG 2","summary":"1-2 sentence excerpt (max 280 chars)","reading_minutes":2-6,"body":"well-structured Markdown article with ## headings and - bullet points using only the metrics above"}';

        $parsed = $this->callGeminiJson($prompt, $geminiError, 0.45, 25);

        if (is_array($parsed) && ! empty($parsed['title']) && ! empty($parsed['body'])) {
            return [
                'title' => Str::limit($this->aiStatus->sanitizePlainText((string) $parsed['title']), 200, ''),
                'category' => Str::limit(trim((string) ($parsed['category'] ?? 'Telemetry')), 40, ''),
                'summary' => Str::limit($this->aiStatus->sanitizePlainText((string) ($parsed['summary'] ?? '')), 300, ''),
                'reading_minutes' => max(1, min(60, (int) ($parsed['reading_minutes'] ?? 3))),
                'body' => trim((string) $parsed['body']),
                'source' => 'gemini',
                'note' => null,
            ];
        }

        return $this->fallbackFieldNote($summary, $topicText, $geminiError);
    }

    private function callGeminiJson(string $prompt, ?string &$error = null, float $temperature = 0.3, int $timeout = 18): ?array
    {
        $apiKey = env('GEMINI_API_KEY') ?: config('services.gemini.key');
        if (empty($apiKey)) {
            $error = 'GEMINI_API_KEY is not configured; using smart rule-based fallback.';
            return null;
        }

        $rawModel = trim((string) (env('GEMINI_MODEL') ?: config('services.gemini.model', 'gemini-2.5-flash')));
        $model = preg_replace('/^models\//', '', $rawModel);
        $endpoint = "https://generativelanguage.googleapis.com/v1beta/models/{$model}:generateContent?key=".trim((string) $apiKey);

        try {
            $response = Http::withoutVerifying()->timeout($timeout)->post($endpoint, [
                'contents' => [['parts' => [['text' => $prompt]]]],
                'generationConfig' => [
                    'responseMimeType' => 'application/json',
                    'temperature' => $temperature,
                ],
            ]);

            if ($response->failed()) {
                $error = 'Gemini API returned HTTP '.$response->status().'; using smart fallback.';
                return null;
            }

            $text = (string) data_get($response->json(), 'candidates.0.content.parts.0.text', '');
            $clean = preg_replace('/^```(?:json)?\s*|\s*```$/m', '', trim($text)) ?? trim($text);
            $decoded = json_decode($clean, true);

            if (! is_array($decoded)) {
                $error = 'Gemini returned non-JSON output; using smart fallback.';
                return null;
            }

            return $decoded;
        } catch (\Throwable $e) {
            $error = 'Gemini unreachable ('.$e->getMessage().'); using smart fallback.';
            return null;
        }
    }

    private function gatherOperationsContext(): array
    {
        $device = Device::current();
        $latestSr = $device
            ? SensorReading::where('device_id', $device->id)->orderByDesc('recorded_at')->first()
            : SensorReading::query()->latest('recorded_at')->first();
        $latestTr = TelemetryReading::query()->latest('id')->first();

        $temp = $latestSr?->temperature_c ?? $latestTr?->temperature;
        $humidity = $latestSr?->humidity_pct ?? $latestTr?->humidity;
        $soilPct = $latestSr?->soil_moisture
            ?? ($latestSr?->soil_raw !== null
                ? SensorConverter::soilPct($latestSr->soil_raw)
                : $latestTr?->soil_moisture);
        $gasPct = $latestSr?->gas_raw !== null
            ? SensorConverter::gasPct($latestSr->gas_raw)
            : ($latestTr?->air_volts !== null ? round(min(100, max(0, ($latestTr->air_volts / 3.3) * 100)), 1) : null);
        $tankCm = $latestSr?->water_distance_cm ?? $latestTr?->water_level_cm;
        $lux = $latestSr?->light_lux ?? $latestTr?->lux;
        $estop = (bool) ($latestSr?->emergency_stop ?? $latestTr?->estop ?? $device?->emergency_locked ?? false);

        $alerts = Alert::query()
            ->whereNull('archived_at')
            ->orderByDesc('opened_at')
            ->take(8)
            ->get()
            ->map(fn ($a) => [
                'code' => $a->code,
                'severity' => $a->severity,
                'message' => $a->message,
                'open' => $a->resolved_at === null,
                'opened_at' => $a->opened_at?->diffForHumans(),
            ])
            ->values()
            ->all();

        $commands = EquipmentCommand::with('equipment')
            ->latest()
            ->take(8)
            ->get()
            ->map(fn ($c) => [
                'equipment' => $c->equipment?->name ?? 'Equipment #'.$c->equipment_id,
                'action' => $c->action,
                'status' => $c->status,
                'note' => $c->note,
                'at' => $c->created_at?->diffForHumans(),
            ])
            ->values()
            ->all();

        $events = EquipmentEvent::with('equipment')
            ->latest()
            ->take(8)
            ->get()
            ->map(fn ($e) => [
                'equipment' => $e->equipment?->name ?? 'Equipment #'.$e->equipment_id,
                'state' => $e->is_on ? 'ON' : 'OFF',
                'source' => $e->source,
                'at' => $e->created_at?->diffForHumans(),
            ])
            ->values()
            ->all();

        $targets = TargetRange::query()
            ->get(['metric', 'label', 'min_value', 'max_value', 'unit'])
            ->map(fn ($r) => [
                'metric' => $r->metric,
                'label' => $r->label,
                'min' => $r->min_value,
                'max' => $r->max_value,
                'unit' => $r->unit,
            ])
            ->values()
            ->all();

        $openTaskTitles = Task::where('status', '!=', 'done')->pluck('title')->all();

        return [
            'telemetry' => [
                'temperature_c' => $temp !== null ? round((float) $temp, 1) : null,
                'humidity_pct' => $humidity !== null ? round((float) $humidity, 1) : null,
                'soil_moisture_pct' => $soilPct !== null ? round((float) $soilPct, 1) : null,
                'air_quality_pct' => $gasPct !== null ? round((float) $gasPct, 1) : null,
                'tank_distance_cm' => $tankCm !== null ? round((float) $tankCm, 1) : null,
                'light_lux' => $lux !== null ? round((float) $lux, 0) : null,
                'estop' => $estop,
            ],
            'alerts' => $alerts,
            'commands' => $commands,
            'events' => $events,
            'targets' => $targets,
            'open_task_titles' => $openTaskTitles,
        ];
    }

    private function fallbackMaintenanceTasks(array $context): array
    {
        $t = $context['telemetry'];
        $alerts = $context['alerts'];
        $commands = $context['commands'];
        $openTitles = array_map('strtolower', $context['open_task_titles']);
        $suggestions = [];

        $addIfNew = function (array $task) use (&$suggestions, $openTitles): void {
            if (count($suggestions) >= 4) {
                return;
            }
            $needle = strtolower($task['title']);
            foreach ($openTitles as $existing) {
                if (str_contains($existing, $needle) || str_contains($needle, $existing)) {
                    return;
                }
            }
            $suggestions[] = $task;
        };

        if (! empty($t['estop'])) {
            $addIfNew([
                'title' => 'Inspect Emergency Stop & Relay Interlocks',
                'priority' => 'high',
                'category' => 'Hardware',
                'reason' => 'E-STOP is currently engaged; verify physical button, relay wiring, and actuator safety before releasing.',
            ]);
        }

        if ($t['tank_distance_cm'] !== null && $t['tank_distance_cm'] > 12.0) {
            $addIfNew([
                'title' => 'Refill Water Reservoir & Check Intake Filter',
                'priority' => $t['tank_distance_cm'] > 15.0 ? 'high' : 'normal',
                'category' => 'Irrigation',
                'reason' => sprintf('Ultrasonic tank distance is %.1f cm (low reserve threshold >12 cm); refill tank and inspect R1 pump intake.', $t['tank_distance_cm']),
            ]);
        }

        if ($t['soil_moisture_pct'] !== null && $t['soil_moisture_pct'] < 35.0) {
            $addIfNew([
                'title' => 'Check Soil Moisture Probe & Drip Lines',
                'priority' => 'high',
                'category' => 'Irrigation',
                'reason' => sprintf('Soil moisture is %.1f%% (below 35%% target); inspect drip emitters and verify capacitive probe seating.', $t['soil_moisture_pct']),
            ]);
        }

        if (($t['temperature_c'] !== null && $t['temperature_c'] >= 34.0) || ($t['humidity_pct'] !== null && $t['humidity_pct'] >= 80.0)) {
            $addIfNew([
                'title' => 'Clear Exhaust Fan Vents & Check Misting Nozzles',
                'priority' => 'high',
                'category' => 'Climate',
                'reason' => sprintf(
                    'Climate reading at %s°C / %s%% RH; verify exhaust fan airflow and inspect misting nozzles for uniform cooling.',
                    $t['temperature_c'] !== null ? number_format($t['temperature_c'], 1) : 'N/A',
                    $t['humidity_pct'] !== null ? round($t['humidity_pct']) : 'N/A'
                ),
            ]);
        }

        if ($t['air_quality_pct'] !== null && $t['air_quality_pct'] >= 40.0) {
            $addIfNew([
                'title' => 'Inspect Greenhouse Ventilation & MQ-135 Sensor',
                'priority' => 'normal',
                'category' => 'Air Quality',
                'reason' => sprintf('MQ-135 air quality index is %.1f%%; confirm fresh-air circulation and check sensor enclosure for dust.', $t['air_quality_pct']),
            ]);
        }

        foreach ($alerts as $alert) {
            if (! empty($alert['open'])) {
                $code = $alert['code'] ? $alert['code'].': ' : '';
                $addIfNew([
                    'title' => 'Investigate Open Alert ('.trim($alert['code'] ?: 'System').')',
                    'priority' => in_array($alert['severity'], ['critical', 'high'], true) ? 'high' : 'normal',
                    'category' => 'Sensors',
                    'reason' => 'Active alert "'.$code.$alert['message'].'" opened '.($alert['opened_at'] ?? 'recently').'.',
                ]);
                break;
            }
        }

        if (! empty($commands)) {
            $latestCmd = $commands[0];
            $addIfNew([
                'title' => 'Verify '.$latestCmd['equipment'].' After Recent Override',
                'priority' => 'normal',
                'category' => 'Hardware',
                'reason' => sprintf('Recent "%s" command (%s) logged %s; confirm relay state matches greenhouse schedule.', $latestCmd['action'], $latestCmd['status'], $latestCmd['at'] ?? 'recently'),
            ]);
        }

        // Fill up to 3 routine preventive tasks if greenhouse is nominal
        $preventive = [
            [
                'title' => 'Calibrate DHT & Soil Probes Against Reference Meter',
                'priority' => 'normal',
                'category' => 'Sensors',
                'reason' => sprintf(
                    'Current readings (%s°C, %s%% RH, %s%% soil) are nominal; perform routine weekly probe verification.',
                    $t['temperature_c'] !== null ? number_format($t['temperature_c'], 1) : '–',
                    $t['humidity_pct'] !== null ? round($t['humidity_pct']) : '–',
                    $t['soil_moisture_pct'] !== null ? round($t['soil_moisture_pct']) : '–'
                ),
            ],
            [
                'title' => 'Flush Misting Lines & Clean Reservoir Strainer',
                'priority' => 'low',
                'category' => 'Irrigation',
                'reason' => 'Prevent mineral buildup in overhead misting nozzles and keep water pump intake unobstructed.',
            ],
            [
                'title' => 'Inspect Grow Light Schedule & Canopy Clearance',
                'priority' => 'low',
                'category' => 'Preventive',
                'reason' => sprintf('Ambient light currently %s lx; confirm LED fixture height and clean dust from reflector.', $t['light_lux'] !== null ? number_format($t['light_lux']) : '–'),
            ],
        ];

        foreach ($preventive as $item) {
            if (count($suggestions) >= 3) {
                break;
            }
            $addIfNew($item);
        }

        return array_slice($suggestions, 0, 4);
    }

    private function fallbackTriage(ContactMessage $message, array $quick, ?string $note): array
    {
        $firstName = trim(explode(' ', trim($message->name))[0] ?: $message->name);
        $subject = trim($message->subject);

        $body = match ($quick['category']) {
            'Urgent' => "Hi {$firstName},\n\nThank you for flagging \"{$subject}\" right away. Our operations team has prioritized this as urgent and is reviewing the greenhouse/device details now.\n\nWe will follow up with an update shortly. If there is an active hardware fault, please keep the E-STOP engaged until our check is complete.\n\nBest regards,\nProject C.O.R.A. Team",
            'Partnership' => "Hi {$firstName},\n\nThank you for reaching out about \"{$subject}\". We appreciate your interest in collaborating with Project C.O.R.A. on smart, sustainable greenhouse agriculture.\n\nWe have routed your note to our project leads and would be glad to schedule a brief call to discuss how we can work together.\n\nBest regards,\nProject C.O.R.A. Team",
            'Sales' => "Hi {$firstName},\n\nThank you for your inquiry regarding \"{$subject}\". We would be happy to share deployment details, hardware requirements, and configuration options for Project C.O.R.A.\n\nCould you share a bit more about your greenhouse size and timeline so we can tailor the right recommendation?\n\nBest regards,\nProject C.O.R.A. Team",
            'Feedback' => "Hi {$firstName},\n\nThank you for taking the time to share your feedback on \"{$subject}\". Input from growers and visitors helps us keep improving Project C.O.R.A.\n\nWe have logged your notes with our product team and truly appreciate your support.\n\nBest regards,\nProject C.O.R.A. Team",
            default => "Hi {$firstName},\n\nThank you for contacting Project C.O.R.A. regarding \"{$subject}\". Our support team has received your message and is looking into your question.\n\nWe will get back to you with a detailed response as soon as possible.\n\nBest regards,\nProject C.O.R.A. Team",
        };

        $reasons = [
            'Urgent' => 'Detected urgent/fault keywords requiring immediate operator attention.',
            'Partnership' => 'Message discusses collaboration, research, or partnership opportunities.',
            'Sales' => 'Message asks about pricing, deployment, or purchasing details.',
            'Feedback' => 'Message provides user feedback or suggestions.',
            'Support' => 'General question or technical support inquiry.',
        ];

        return [
            'category' => $quick['category'],
            'priority' => $quick['priority'],
            'reason' => $reasons[$quick['category']] ?? 'Classified via rule-based triage.',
            'reply_draft' => $body,
            'source' => 'fallback',
            'note' => $note,
        ];
    }

    private function gatherFieldNoteContext(string $dateRange): array
    {
        $days = match ($dateRange) {
            '24h' => 1,
            '14d' => 14,
            '30d' => 30,
            default => 7,
        };
        $periodLabel = match ($dateRange) {
            '24h' => 'Last 24 hours',
            '14d' => 'Last 14 days',
            '30d' => 'Last 30 days',
            default => 'Last 7 days',
        };

        $since = Carbon::now()->subDays($days);

        $readings = SensorReading::query()
            ->where('recorded_at', '>=', $since)
            ->orderBy('recorded_at')
            ->get(['temperature_c', 'humidity_pct', 'soil_raw', 'gas_raw', 'light_lux', 'water_distance_cm']);

        $temps = $readings->pluck('temperature_c')->filter(fn ($v) => $v !== null)->values();
        $hums = $readings->pluck('humidity_pct')->filter(fn ($v) => $v !== null)->values();
        $soils = $readings->pluck('soil_raw')->filter(fn ($v) => $v !== null)->map(fn ($raw) => SensorConverter::soilPct($raw))->values();
        $gases = $readings->pluck('gas_raw')->filter(fn ($v) => $v !== null)->map(fn ($raw) => SensorConverter::gasPct($raw))->values();

        if ($readings->isEmpty()) {
            $tr = TelemetryReading::query()->where('created_at', '>=', $since)->get();
            $temps = $tr->pluck('temperature')->filter(fn ($v) => $v !== null)->values();
            $hums = $tr->pluck('humidity')->filter(fn ($v) => $v !== null)->values();
            $soils = $tr->pluck('soil_moisture')->filter(fn ($v) => $v !== null)->values();
            $gases = $tr->pluck('air_volts')->filter(fn ($v) => $v !== null)->map(fn ($v) => round(min(100, max(0, ($v / 3.3) * 100)), 1))->values();
        }

        $stats = function ($col, int $decimals = 1): ?array {
            if ($col->isEmpty()) {
                return null;
            }
            return [
                'avg' => round((float) $col->avg(), $decimals),
                'min' => round((float) $col->min(), $decimals),
                'max' => round((float) $col->max(), $decimals),
            ];
        };

        $alerts = Alert::query()
            ->where('opened_at', '>=', $since)
            ->orderByDesc('opened_at')
            ->take(12)
            ->get(['code', 'severity', 'message', 'resolved_at']);

        $events = EquipmentEvent::with('equipment')
            ->where('created_at', '>=', $since)
            ->orderByDesc('created_at')
            ->take(40)
            ->get();

        $byEquipment = $events->groupBy(fn ($e) => $e->equipment?->name ?? 'Equipment #'.$e->equipment_id)
            ->map(fn ($group) => [
                'activations' => $group->where('is_on', true)->count(),
                'total_events' => $group->count(),
            ])
            ->all();

        return [
            'period_label' => $periodLabel,
            'sample_count' => $readings->count(),
            'sensors' => [
                'temperature_c' => $stats($temps, 1),
                'humidity_pct' => $stats($hums, 1),
                'soil_moisture_pct' => $stats($soils, 1),
                'mq135_air_pct' => $stats($gases, 1),
            ],
            'alerts' => [
                'total' => $alerts->count(),
                'open' => $alerts->whereNull('resolved_at')->count(),
                'notable' => $alerts->take(4)->map(fn ($a) => trim(($a->code ? $a->code.': ' : '').$a->message))->values()->all(),
            ],
            'equipment' => [
                'total_events' => $events->count(),
                'by_equipment' => $byEquipment,
            ],
        ];
    }

    private function fallbackFieldNote(array $ctx, string $topic, ?string $note): array
    {
        $s = $ctx['sensors'];
        $period = $ctx['period_label'];
        $title = $topic !== ''
            ? Str::limit("Greenhouse Field Note: {$topic} ({$period})", 180, '')
            : "Greenhouse Field Note — {$period} Telemetry & Operations Summary";

        $tempLine = $s['temperature_c']
            ? sprintf('- **Temperature:** averaged **%.1f°C** (range %.1f°C – %.1f°C).', $s['temperature_c']['avg'], $s['temperature_c']['min'], $s['temperature_c']['max'])
            : '- **Temperature:** no readings logged in this window.';
        $humLine = $s['humidity_pct']
            ? sprintf('- **Humidity:** averaged **%.1f%% RH** (range %.1f%% – %.1f%%).', $s['humidity_pct']['avg'], $s['humidity_pct']['min'], $s['humidity_pct']['max'])
            : '- **Humidity:** no readings logged in this window.';
        $soilLine = $s['soil_moisture_pct']
            ? sprintf('- **Soil Moisture:** averaged **%.1f%%** (range %.1f%% – %.1f%%).', $s['soil_moisture_pct']['avg'], $s['soil_moisture_pct']['min'], $s['soil_moisture_pct']['max'])
            : '- **Soil Moisture:** no readings logged in this window.';
        $gasLine = $s['mq135_air_pct']
            ? sprintf('- **Air Quality (MQ-135):** averaged **%.1f%%** (peak %.1f%%).', $s['mq135_air_pct']['avg'], $s['mq135_air_pct']['max'])
            : '- **Air Quality (MQ-135):** no readings logged in this window.';

        $alertLines = $ctx['alerts']['total'] > 0
            ? '- **Alerts Logged:** '.$ctx['alerts']['total'].' total ('.$ctx['alerts']['open'].' currently open). Notable: '.implode('; ', $ctx['alerts']['notable']).'.'
            : '- **Alerts Logged:** Zero faults or threshold alerts triggered during this period.';

        $equipLines = [];
        foreach ($ctx['equipment']['by_equipment'] as $name => $counts) {
            $equipLines[] = sprintf('- **%s:** %d activation(s) across %d state event(s).', $name, $counts['activations'], $counts['total_events']);
        }
        if (empty($equipLines)) {
            $equipLines[] = '- **Equipment Activity:** No automated or manual relay changes recorded in this window.';
        }

        $focusIntro = $topic !== ''
            ? "This field note reviews greenhouse performance with a focus on **{$topic}** over the **{$period}**."
            : "This field note summarizes greenhouse climate stability, sensor trends, and actuator activity over the **{$period}**.";

        $body = "## Overview\n\n{$focusIntro}\n\n"
            ."## Sensor & Environment Trends\n\n"
            ."{$tempLine}\n{$humLine}\n{$soilLine}\n{$gasLine}\n\n"
            ."## Alerts & Equipment Activity\n\n"
            ."{$alertLines}\n"
            .implode("\n", $equipLines)."\n\n"
            ."## Operator Takeaways\n\n"
            ."- Continue monitoring soil moisture trends ahead of scheduled irrigation cycles.\n"
            ."- Review any open alerts and confirm sensor calibration during routine checks.";

        $summaryText = $s['temperature_c'] && $s['soil_moisture_pct']
            ? sprintf(
                '%s greenhouse summary: %.1f°C avg temp, %.1f%% avg soil moisture, %d alert(s), and %d equipment event(s).',
                $period,
                $s['temperature_c']['avg'],
                $s['soil_moisture_pct']['avg'],
                $ctx['alerts']['total'],
                $ctx['equipment']['total_events']
            )
            : "{$period} greenhouse field note covering sensor trends, alerts, and equipment activity.";

        return [
            'title' => $title,
            'category' => 'Telemetry',
            'summary' => Str::limit($summaryText, 290, ''),
            'reading_minutes' => 3,
            'body' => $body,
            'source' => 'fallback',
            'note' => $note,
        ];
    }
}
