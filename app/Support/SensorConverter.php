<?php

namespace App\Support;

class SensorConverter
{
    public static function soilPct(int|float|null $raw): ?float
    {
        if ($raw === null) {
            return null;
        }

        $dry = (float) config('cora.soil_adc_dry', 80);
        $wet = (float) config('cora.soil_adc_wet', 450);

        if ($wet === $dry) {
            return 0.0;
        }

        $pct = (((float) $raw - $dry) / ($wet - $dry)) * 100.0;

        return round(max(0.0, min(100.0, $pct)), 1);
    }

    public static function gasPct(int|float|null $raw): ?float
    {
        if ($raw === null) {
            return null;
        }

        $clean = (float) config('cora.mq_adc_clean', 150);
        $alert = (float) config('cora.mq_adc_alert', 1500);

        if ($alert === $clean) {
            return 0.0;
        }

        $pct = (((float) $raw - $clean) / ($alert - $clean)) * 100.0;

        return round(max(0.0, min(100.0, $pct)), 1);
    }

    public static function convert(string $metric, int|float|null $value): ?float
    {
        if ($value === null) {
            return null;
        }

        return match ($metric) {
            'soil_moisture' => round(max(0.0, min(100.0, (float) $value)), 1),
            'soil_raw' => self::soilPct($value),
            'gas_raw' => self::gasPct($value),
            default => (float) $value,
        };
    }
}
