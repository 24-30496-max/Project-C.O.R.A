<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Raw ADC Calibration Bounds (0–100% Dashboard Scale)
    |--------------------------------------------------------------------------
    |
    | ESP32 sends raw ADC readings for capacitive soil moisture and MQ-135 gas.
    | These bounds map raw ADC values to 0–100% on the web dashboard, alerts,
    | history charts, and target ranges without altering ESP32 telemetry.
    |
    */
    'soil_adc_dry' => (float) env('SOIL_ADC_DRY', 80),
    'soil_adc_wet' => (float) env('SOIL_ADC_WET', 450),

    'mq_adc_clean' => (float) env('MQ_ADC_CLEAN', 150),
    'mq_adc_alert' => (float) env('MQ_ADC_ALERT', 1500),
];
