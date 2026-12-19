<?php

namespace App\Services;

use App\Models\Alert;
use App\Models\Device;
use App\Models\SensorReading;
use App\Models\TelemetryReading;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;

/**
 * Evaluates, sanitizes, and caches C.O.R.A. AI environmental status
 * for both the web dashboard and the ESP32-S3 TFT Page 6/6 (/api/v1/device/poll).
 */
class CoraAiStatusService
{
    public function sanitizePlainText(string $text): string
    {
        $clean = str_replace(["\r\n", "\r"], "\n", $text);
        $clean = str_replace(['*', '`'], '', $clean);
        $clean = preg_replace('/^\s*#{1,6}\s+/m', '', $clean) ?? $clean;
        $clean = preg_replace('/^\s*•\s+/m', '- ', $clean) ?? $clean;
        $clean = preg_replace("/\n{3,}/", "\n\n", $clean) ?? $clean;

        return trim($clean);
    }

    public function singleLineSummary(string $text, int $limit = 120): string
    {
        $clean = $this->sanitizePlainText($text);
        $singleLine = trim((string) preg_replace('/\s+/', ' ', $clean));

        return Str::limit($singleLine, $limit, '');
    }

    public function forDevice(?Device $device): array
    {
        $cached = Cache::get($this->cacheKey($device));

        if (
            is_array($cached)
            && isset($cached['env_score'], $cached['status'], $cached['updated_at'])
            && ! empty($cached['summary'])
            && ! empty($cached['insight'])
            && ! empty($cached['forecast'])
        ) {
            return [
                'status' => strtoupper((string) $cached['status']),
                'env_score' => max(0, min(100, (int) $cached['env_score'])),
                'summary' => $this->singleLineSummary((string) $cached['summary'], 120),
                'insight' => Str::limit($this->sanitizePlainText((string) $cached['insight']), 90, ''),
                'forecast' => Str::limit($this->sanitizePlainText((string) $cached['forecast']), 90, ''),
                'updated_at' => (string) $cached['updated_at'],
            ];
        }

        if ($device !== null) {
            return $this->evaluateAndStore($device);
        }

        $evaluated = $this->evaluateFromTelemetry(null);

        return $this->formatPollPayload($evaluated);
    }

    public function evaluateAndStore(Device $device, ?SensorReading $reading = null): array
    {
        $evaluated = $this->evaluateFromTelemetry($device, $reading);

        return $this->storeForDevice($device, $evaluated);
    }

    public function storeFromAnalysis(?Device $device, array $analysis): array
    {
        $insight = $this->sanitizePlainText((string) ($analysis['insight'] ?? 'All greenhouse sensors nominal.'));
        $status = strtoupper((string) ($analysis['status'] ?? 'OPTIMAL'));
        $score = max(0, min(100, (int) ($analysis['env_score'] ?? 85)));

        $summary = $analysis['summary'] ?? sprintf('%s (%d%%): %s', $status, $score, $insight);

        return $this->storeForDevice($device, [
            'status' => $status,
            'env_score' => $score,
            'summary' => $summary,
            'insight' => $insight,
            'forecast' => (string) ($analysis['forecast'] ?? 'Conditions steady for the next 2 hours.'),
            'updated_at' => now()->toIso8601String(),
        ]);
    }

    public function storeFromChat(?Device $device, string $reply, array $analysis, bool $useReplyAsInsight = false): array
    {
        $summary = $this->singleLineSummary($reply, 120);
        if ($summary === '') {
            $summary = $this->singleLineSummary((string) ($analysis['insight'] ?? 'Greenhouse status synced.'), 120);
        }

        $status = strtoupper((string) ($analysis['status'] ?? 'OPTIMAL'));
        $insight = $useReplyAsInsight
            ? Str::limit($this->singleLineSummary($reply, 90), 90, '...')
            : (string) ($analysis['insight'] ?? $summary);

        return $this->storeForDevice($device, [
            'status' => $status,
            'env_score' => (int) ($analysis['env_score'] ?? 85),
            'summary' => $summary,
            'insight' => $insight !== '' ? $insight : (string) ($analysis['insight'] ?? $summary),
            'forecast' => (string) ($analysis['forecast'] ?? 'Conditions steady for the next 2 hours.'),
            'updated_at' => now()->toIso8601String(),
        ]);
    }

    public function storeForDevice(?Device $device, array $data): array
    {
        $payload = $this->formatPollPayload($data);
        Cache::put($this->cacheKey($device), $payload, now()->addHours(24));

        return $payload;
    }

    public function evaluateFromTelemetry(?Device $device = null, ?SensorReading $reading = null): array
    {
        $latestSr = $reading ?? ($device
            ? SensorReading::where('device_id', $device->id)->orderByDesc('recorded_at')->first()
            : SensorReading::query()->latest('recorded_at')->first());

        $latestTr = $reading === null ? TelemetryReading::query()->latest('id')->first() : null;

        $temp = $latestSr?->temperature_c ?? $latestTr?->temperature ?? 28.0;
        $humidity = $latestSr?->humidity_pct ?? $latestTr?->humidity ?? 64.0;
        $soil = $latestSr?->soil_moisture
            ?? ($latestSr?->soil_raw !== null ? \App\Support\SensorConverter::soilPct($latestSr->soil_raw) : ($latestTr?->soil_moisture ?? 45.0));
        $tankCm = $latestSr?->water_distance_cm ?? $latestTr?->water_level_cm ?? 5.0;
        $estop = (bool) ($latestSr?->emergency_stop ?? $latestTr?->estop ?? $device?->emergency_locked ?? false);

        $openAlerts = Alert::open()->latest('id')->take(6)->get();
        $activeErrors = [];
        $offlineSensors = 0;

        if ($estop) {
            $activeErrors[] = 'ERR 000: E-STOP ENGAGED';
        }
        if ($tankCm > 15.0) {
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

        $score = 100;
        $warnings = [];
        $hasCriticalFault = false;

        foreach ($activeErrors as $err) {
            if (str_contains($err, 'ERR 000') || str_contains($err, 'ERR 003') || str_contains($err, 'EMERGENCY')) {
                $hasCriticalFault = true;
            }
        }

        if ($hasCriticalFault || $estop) {
            return [
                'status' => 'CRITICAL',
                'env_score' => 12,
                'summary' => 'CRITICAL (12%): Emergency stop or hardware fault active. Actuators halted.',
                'insight' => 'Critical fault / E-STOP active. All actuators halted safely.',
                'forecast' => 'Inspect hardware fault & release E-STOP before resuming.',
            ];
        }

        if ($offlineSensors > 0) {
            $score -= (25 * $offlineSensors);
            $warnings[] = "{$offlineSensors} sensor offline (ERR 004)";
        }
        if ($temp >= 40.0) {
            $score -= 18;
            $warnings[] = 'High temp '.number_format($temp, 1).'C';
        }
        if ($humidity >= 82.0) {
            $score -= 18;
            $warnings[] = 'High RH '.round($humidity).'%';
        }
        if ($soil < 35.0) {
            $score -= 18;
            $warnings[] = 'Dry soil '.round($soil).'%';
        }
        if ($tankCm > 15.0) {
            $score -= 18;
            $warnings[] = 'Low tank '.number_format($tankCm, 1).'cm';
        }

        $score = max(0, min(100, $score));
        $status = $score < 50 ? 'CRITICAL' : ($score < 85 || ! empty($warnings) ? 'ATTENTION' : 'OPTIMAL');

        if (empty($warnings)) {
            $insight = sprintf('Temp %.1fC & %d%% RH steady; all sensors nominal.', $temp, round($humidity));
            $forecast = sprintf('Soil %d%% holds ~6h; tank %.1fcm ready for next cycle.', round($soil), $tankCm);
        } else {
            $insight = 'Attention: '.implode(', ', array_slice($warnings, 0, 2)).'.';
            if ($tankCm > 15.0) {
                $forecast = sprintf('Tank %.1fcm (>15cm cutoff): refill before pump runs.', $tankCm);
            } elseif ($soil < 35.0) {
                $forecast = sprintf('Soil %d%% (<40%% target): 8s pump cycle queues next.', round($soil));
            } elseif ($temp >= 40.0) {
                $forecast = sprintf('Temp %.1fC high: fans & shade mesh stay engaged.', $temp);
            } elseif ($humidity >= 82.0) {
                $forecast = sprintf('RH %d%% high: exhaust fans vent excess moisture.', round($humidity));
            } else {
                $forecast = sprintf('Soil %d%% & Temp %.1fC tracked; auto-caps active.', round($soil), $temp);
            }
        }

        $summary = sprintf('%s (%d%%): %s', $status, $score, $insight);

        return [
            'status' => $status,
            'env_score' => $score,
            'summary' => $summary,
            'insight' => $insight,
            'forecast' => $forecast,
        ];
    }

    private function formatPollPayload(array $data): array
    {
        $status = strtoupper((string) ($data['status'] ?? 'OPTIMAL'));
        if (! in_array($status, ['OPTIMAL', 'ATTENTION', 'CRITICAL'], true)) {
            $status = 'OPTIMAL';
        }
        $insight = Str::limit($this->sanitizePlainText((string) ($data['insight'] ?? 'All sensors nominal.')), 90, '');
        $forecast = Str::limit($this->sanitizePlainText((string) ($data['forecast'] ?? 'Conditions steady for the next 2 hours.')), 90, '');
        $summary = $this->singleLineSummary((string) ($data['summary'] ?? $insight), 120);
        $updatedAt = (string) ($data['updated_at'] ?? now()->toIso8601String());

        return [
            'status' => $status,
            'env_score' => max(0, min(100, (int) ($data['env_score'] ?? 85))),
            'summary' => $summary !== '' ? $summary : 'Greenhouse sensors nominal.',
            'insight' => $insight !== '' ? $insight : 'All sensors nominal.',
            'forecast' => $forecast !== '' ? $forecast : 'Conditions steady for the next 2 hours.',
            'updated_at' => $updatedAt,
        ];
    }

    private function cacheKey(?Device $device): string
    {
        return $device ? "cora_ai_status:device:{$device->id}" : 'cora_ai_status:default';
    }
}
