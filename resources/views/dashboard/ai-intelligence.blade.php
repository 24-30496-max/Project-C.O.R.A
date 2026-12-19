@extends('layouts.app')
@section('title', 'C.O.R.A. AI Intelligence')

@php
    $status = $analysis['status'] ?? 'OPTIMAL';
    $score = (int) ($analysis['env_score'] ?? 98);
    $stateKey = match ($status) {
        'CRITICAL' => 'critical',
        'ATTENTION' => 'attention',
        default => 'optimal',
    };
    $pillClass = match ($status) {
        'CRITICAL' => 'cora-pill cora-pill--crit',
        'ATTENTION' => 'cora-pill cora-pill--warn',
        default => 'cora-pill cora-pill--ok',
    };
    $pillLabel = match ($status) {
        'CRITICAL' => '! CRITICAL',
        'ATTENTION' => '! ATTENTION',
        default => '✓ OPTIMAL',
    };
    $circumference = 339.29;
    $dashOffset = number_format($circumference * (1 - $score / 100), 2, '.', '');

    // Sensor statuses
    $tempStatus = ($telemetry['temp'] >= 40) ? 'crit' : (($telemetry['temp'] >= 35) ? 'warn' : 'ok');
    $humStatus = ($telemetry['humidity'] >= 82) ? 'warn' : 'ok';
    $soilStatus = ($telemetry['soil'] < 35) ? 'warn' : 'ok';
    $tankStatus = ($telemetry['tank_cm'] > 15) ? 'crit' : (($telemetry['tank_cm'] > 12) ? 'warn' : 'ok');
    $mqStatus = ($telemetry['mq135_v'] >= 1.5) ? 'warn' : 'ok';

    // Build SVG polyline path for 24h trend
    $pts = $trendPoints ?? [];
    $countPts = max(1, count($pts));
    $svgCoords = [];
    foreach ($pts as $idx => $pt) {
        $x = $countPts > 1 ? round(26 + ($idx / ($countPts - 1)) * 306) : 179;
        $sVal = max(0, min(100, (int) ($pt['score'] ?? 95)));
        $y = round(108 - ($sVal / 100) * 92);
        $svgCoords[] = ['x' => $x, 'y' => $y, 'status' => $pt['status'] ?? 'OPTIMAL'];
    }
    $linePath = implode(' L', array_map(fn ($c) => "{$c['x']},{$c['y']}", $svgCoords));
    $areaPath = $linePath ? "M{$linePath} L{$svgCoords[count($svgCoords)-1]['x']},108 L{$svgCoords[0]['x']},108 Z" : '';
    $avgScore = $countPts > 0 ? round(array_sum(array_column($pts, 'score')) / $countPts) : $score;
@endphp

@section('content')
<div class="cora-ai"
     id="cora-ai-module"
     data-state="{{ $stateKey }}"
     data-device-id="{{ $deviceId }}"
     data-csrf="{{ csrf_token() }}"
     data-analyze-url="{{ route('admin.ai-intelligence.analyze') }}"
     data-ask-url="{{ route('admin.ai-intelligence.ask') }}">

    {{-- 1. Top Header Bar --}}
    <header class="cora-head">
        <div>
            <p class="cora-eyebrow">GREENHOUSE / INTELLIGENCE</p>
            <h1 class="cora-title">C.O.R.A. AI Intelligence</h1>
            <p class="cora-subtitle">AI insights, live readings, and greenhouse forecasts.</p>
        </div>
        <div class="cora-head-controls">
            <span class="cora-pill cora-pill--mono" id="ai-mode-badge">{{ $telemetry['mode'] }}</span>
            <span class="cora-pill cora-pill--ok cora-pill--mono" id="ai-ws-pill">
                <span class="cora-dot" aria-hidden="true"></span>
                <span id="ai-ws-text">WS: CONNECTED</span>
            </span>
            <span class="cora-pill cora-pill--crit cora-pill--mono" id="ai-err-badge" @if(empty($activeErrors)) hidden @endif>
                <span class="cora-dot" aria-hidden="true"></span>
                <span id="ai-err-text">{{ $activeErrors[0] ?? 'ERR 002: LOW H2O' }}</span>
            </span>
            <button type="button" class="cora-btn-primary" id="ai-refresh-btn">
                <svg id="ai-refresh-icon" width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                    <path d="M21 12a9 9 0 1 1-2.64-6.36"/><polyline points="21 3 21 9 15 9"/>
                </svg>
                <span id="ai-refresh-label">Refresh AI Analysis</span>
            </button>
        </div>
    </header>

    {{-- 2. Main 2-Column Responsive Grid --}}
    <div class="cora-grid">

        {{-- LEFT COLUMN: AI Summary & Ask C.O.R.A. AI --}}
        <div class="cora-col">

            {{-- AI Summary Card --}}
            <section class="cora-card" aria-labelledby="ai-summary-title">
                <div class="cora-card-head">
                    <div>
                        <p class="cora-card-eyebrow">AI ANALYSIS</p>
                        <h2 class="cora-card-title" id="ai-summary-title">AI Summary</h2>
                    </div>
                    <span class="{{ $pillClass }}" id="ai-status-pill">{{ $pillLabel }}</span>
                </div>

                <div class="cora-summary-body">
                    {{-- 132px ENV SCORE Gauge Box --}}
                    <div class="cora-gauge-box">
                        <div class="cora-gauge-ring" role="img" aria-label="Environment Score">
                            <svg width="132" height="132" viewBox="0 0 132 132" aria-hidden="true">
                                <circle class="cora-gauge-track" cx="66" cy="66" r="54" fill="none" stroke="#D1E7DD" stroke-width="10" />
                                <circle class="cora-gauge-fill" id="ai-gauge-arc" cx="66" cy="66" r="54"
                                        fill="none" stroke="#15803D" stroke-width="10" stroke-linecap="round"
                                        stroke-dasharray="339.29" stroke-dashoffset="{{ $dashOffset }}" />
                            </svg>
                            <div class="cora-gauge-center">
                                <span class="cora-gauge-score" id="ai-env-score">{{ $score }}%</span>
                                <span class="cora-gauge-sub">ENV SCORE</span>
                            </div>
                        </div>
                        <span class="cora-gauge-delta" id="ai-gauge-delta">
                            {{ ($analysis['source'] ?? 'deterministic') === 'gemini' ? 'Gemini 2.5 Flash' : 'Rule-based baseline' }}
                        </span>
                    </div>

                    {{-- [INSIGHT] & [FORECAST] Callout Boxes --}}
                    <div class="cora-callouts">
                        <div class="cora-callout cora-callout--insight">
                            <div class="cora-callout-head">
                                <span class="cora-callout-ico" aria-hidden="true">
                                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><path d="M9 18h6"/><path d="M10 22h4"/><path d="M12 2a7 7 0 0 0-4 12.7c.6.5 1 1.2 1 2h6c0-.8.4-1.5 1-2A7 7 0 0 0 12 2z"/></svg>
                                </span>
                                <span class="cora-callout-tag">[INSIGHT]</span>
                            </div>
                            <p class="cora-callout-text" id="ai-insight-text">{{ $analysis['insight'] }}</p>
                            <div class="cora-skeleton" aria-hidden="true"></div>
                            <div class="cora-skeleton cora-skeleton--short" aria-hidden="true"></div>
                        </div>

                        <div class="cora-callout cora-callout--forecast">
                            <div class="cora-callout-head">
                                <span class="cora-callout-ico" aria-hidden="true">
                                    <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round"><polyline points="22 7 13.5 15.5 8.5 10.5 2 17"/><polyline points="16 7 22 7 22 13"/></svg>
                                </span>
                                <span class="cora-callout-tag">[FORECAST]</span>
                            </div>
                            <p class="cora-callout-text" id="ai-forecast-text">{{ $analysis['forecast'] }}</p>
                            <div class="cora-skeleton" aria-hidden="true"></div>
                            <div class="cora-skeleton cora-skeleton--short" aria-hidden="true"></div>
                        </div>
                    </div>
                </div>

                <footer class="cora-summary-foot">
                    <span class="cora-sync-indicator">
                        <span class="cora-dot" style="background: var(--ai-ok);" aria-hidden="true"></span>
                        <span id="ai-tft-sync">Synced with TFT Page 6/6</span>
                    </span>
                    <span class="cora-pill--mono" id="ai-updated-at">Updated {{ $lastSyncedAt }}</span>
                </footer>
            </section>

            {{-- Ask C.O.R.A. AI Card --}}
            <section class="cora-card" aria-labelledby="ai-console-title">
                <div class="cora-card-head">
                    <div>
                        <h2 class="cora-card-title" id="ai-console-title">
                            <span class="cora-icon-badge" aria-hidden="true">
                                <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3l1.9 4.6L18.5 9.5l-4.6 1.9L12 16l-1.9-4.6L5.5 9.5l4.6-1.9L12 3z"/></svg>
                            </span>
                            <span>Ask C.O.R.A. AI</span>
                        </h2>
                        <p class="cora-card-sub">Query live ESP32-S3 telemetry, relay states, and irrigation forecasts.</p>
                    </div>
                </div>

                <div class="cora-prompts" role="group" aria-label="Quick diagnostic prompts">
                    <button type="button" class="cora-prompt-chip" data-prompt="Full System Diagnosis">Full System Diagnosis</button>
                    <button type="button" class="cora-prompt-chip" data-prompt="Water &amp; Irrigation Forecast">Water &amp; Irrigation Forecast</button>
                    <button type="button" class="cora-prompt-chip" data-prompt="Climate &amp; VPD Check">Climate &amp; VPD Check</button>
                    <button type="button" class="cora-prompt-chip" data-prompt="Explain Active Faults">Explain Active Faults</button>
                </div>

                <div class="cora-thread" id="ai-chat-thread" aria-live="polite">
                    <div class="cora-msg-row">
                        <div class="cora-msg-avatar" aria-hidden="true">
                            <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 3l1.9 4.6L18.5 9.5l-4.6 1.9L12 16l-1.9-4.6L5.5 9.5l4.6-1.9L12 3z"/></svg>
                        </div>
                        <div class="cora-msg-bubble cora-msg-bubble--ai">
                            <span class="cora-msg-meta">C.O.R.A. AI &bull; {{ $lastSyncedAt }}</span>
                            <div>
                                Live telemetry grounded: Temp <strong>{{ number_format($telemetry['temp'], 1) }}°C</strong>, Humidity <strong>{{ round($telemetry['humidity']) }}%</strong>, Soil <strong>{{ round($telemetry['soil']) }}%</strong>, Tank <strong>{{ number_format($telemetry['tank_cm'], 1) }} cm</strong>. Mode is <strong>{{ $telemetry['mode'] }}</strong>.
                            </div>
                            <div class="cora-tel-row" id="ai-chat-tel-tags">
                                <span class="cora-tel-tag">R1: {{ $relays['R1'] ? 'ON' : 'OFF' }}</span>
                                <span class="cora-tel-tag">R2: {{ $relays['R2'] ? 'ON' : 'OFF' }}</span>
                                <span class="cora-tel-tag">SHADE: {{ $relays['shade_deg'] }}°</span>
                                <span class="cora-tel-tag">TANK: {{ number_format($telemetry['tank_cm'], 1) }} cm</span>
                            </div>
                        </div>
                    </div>
                </div>

                <form id="ai-chat-form">
                    @csrf
                    <div class="cora-input-wrap">
                        <input type="text" id="ai-chat-input" placeholder="Ask about sensor trends, irrigation timing, or active faults..." autocomplete="off">
                        <button type="submit" class="cora-send-btn" id="ai-send-btn" aria-label="Send message">
                            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                                <line x1="22" y1="2" x2="11" y2="13"/><polygon points="22 2 15 22 11 13 2 9 22 2"/>
                            </svg>
                        </button>
                    </div>
                    <label class="cora-switch-label" for="ai-push-tft">
                        <span class="cora-switch">
                            <input type="checkbox" id="ai-push-tft">
                            <span class="cora-switch-slider"></span>
                        </span>
                        <span>Push summary to TFT display (Page 6/6)</span>
                    </label>
                </form>
            </section>
        </div>

        {{-- RIGHT COLUMN: Live Sensors, Trend Chart, History --}}
        <div class="cora-col">

            {{-- Live Sensors Card (2x3 Grid) --}}
            <section class="cora-card" aria-labelledby="ai-sensors-title">
                <div class="cora-card-head">
                    <h2 class="cora-card-title" id="ai-sensors-title">Live Sensors</h2>
                    <span class="cora-pill cora-pill--ok cora-pill--mono">
                        <span class="cora-dot" aria-hidden="true"></span>
                        <span>LIVE</span>
                    </span>
                </div>

                <div class="cora-sensor-grid">
                    <div class="cora-sensor-card" data-sensor="temp" data-status="{{ $tempStatus }}">
                        <div class="cora-sensor-top">
                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M14 14.76V3.5a2.5 2.5 0 0 0-5 0v11.26a4.5 4.5 0 1 0 5 0z"/></svg>
                            <span>Temp</span>
                        </div>
                        <div class="cora-sensor-val" id="ai-temp-val">{{ number_format($telemetry['temp'], 1) }} °C</div>
                        <span class="cora-pill cora-pill--{{ $tempStatus }}" id="ai-temp-pill"><span class="cora-dot"></span><span>{{ $tempStatus === 'ok' ? 'Optimal' : ($tempStatus === 'warn' ? 'Attention' : 'Critical') }}</span></span>
                    </div>

                    <div class="cora-sensor-card" data-sensor="humidity" data-status="{{ $humStatus }}">
                        <div class="cora-sensor-top">
                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M12 2.69l5.66 5.66a8 8 0 1 1-11.31 0z"/></svg>
                            <span>Humidity</span>
                        </div>
                        <div class="cora-sensor-val" id="ai-hum-val">{{ round($telemetry['humidity']) }} %</div>
                        <span class="cora-pill cora-pill--{{ $humStatus }}" id="ai-hum-pill"><span class="cora-dot"></span><span>{{ $humStatus === 'ok' ? 'Optimal' : 'Attention' }}</span></span>
                    </div>

                    <div class="cora-sensor-card" data-sensor="soil" data-status="{{ $soilStatus }}">
                        <div class="cora-sensor-top">
                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M7 20h10"/><path d="M10 20c5.5-2.5.8-6.4 3-10"/><path d="M9.5 9.4c1.1.8 1.8 2.2 2.3 3.7-2 .4-3.5.4-4.8-.3-1.2-.6-2.3-1.9-3-4.2 2.8-.5 4.4 0 5.5.8z"/></svg>
                            <span>Soil</span>
                        </div>
                        <div class="cora-sensor-val" id="ai-soil-val">{{ round($telemetry['soil']) }} %</div>
                        <span class="cora-pill cora-pill--{{ $soilStatus }}" id="ai-soil-pill"><span class="cora-dot"></span><span>{{ $soilStatus === 'ok' ? 'Optimal' : 'Attention' }}</span></span>
                    </div>

                    <div class="cora-sensor-card" data-sensor="tank" data-status="{{ $tankStatus }}">
                        <div class="cora-sensor-top">
                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><rect x="4" y="3" width="16" height="18" rx="2"/><path d="M4 12h16"/></svg>
                            <span>Tank</span>
                        </div>
                        <div class="cora-sensor-val" id="ai-tank-val">{{ number_format($telemetry['tank_cm'], 1) }} cm</div>
                        <span class="cora-pill cora-pill--{{ $tankStatus }}" id="ai-tank-pill"><span class="cora-dot"></span><span id="ai-tank-status-text">{{ $tankStatus === 'ok' ? 'Optimal' : ($tankStatus === 'warn' ? 'Attention' : 'Critical') }}</span></span>
                    </div>

                    <div class="cora-sensor-card" data-sensor="light" data-status="ok">
                        <div class="cora-sensor-top">
                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M6.34 17.66l-1.41 1.41M19.07 4.93l-1.41 1.41"/></svg>
                            <span>Light</span>
                        </div>
                        <div class="cora-sensor-val" id="ai-lux-val">{{ round($telemetry['lux']) }} lx</div>
                        <span class="cora-pill cora-pill--ok"><span class="cora-dot"></span>Optimal</span>
                    </div>

                    <div class="cora-sensor-card" data-sensor="mq135" data-status="{{ $mqStatus }}">
                        <div class="cora-sensor-top">
                            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M9.59 4.59A2 2 0 1 1 11 8H2m10.59 11.41A2 2 0 1 0 14 16H2m15.73-8.27A2.5 2.5 0 1 1 19.5 12H2"/></svg>
                            <span>MQ-135</span>
                        </div>
                        <div class="cora-sensor-val" id="ai-mq-val">{{ number_format($telemetry['mq135_v'], 2) }} V</div>
                        <span class="cora-pill cora-pill--{{ $mqStatus }}" id="ai-mq-pill"><span class="cora-dot"></span><span>{{ $mqStatus === 'ok' ? 'Optimal' : 'Attention' }}</span></span>
                    </div>
                </div>
            </section>

            {{-- ENV SCORE Trend Card --}}
            <section class="cora-card" aria-labelledby="ai-trend-title">
                <div class="cora-card-head">
                    <h2 class="cora-card-title" id="ai-trend-title">ENV SCORE Trend</h2>
                    <span class="cora-pill cora-pill--mono">24H</span>
                </div>

                <svg class="cora-chart-svg" height="160" viewBox="0 0 340 135" role="img" aria-label="24-hour Environmental Score trend chart">
                    <defs>
                        <linearGradient id="coraScoreGrad" x1="0" y1="0" x2="0" y2="1">
                            <stop offset="0%" stop-color="#15803d" stop-opacity="0.22" />
                            <stop offset="100%" stop-color="#15803d" stop-opacity="0.0" />
                        </linearGradient>
                    </defs>
                    <line x1="26" y1="16" x2="332" y2="16" stroke="#e5e7eb" stroke-dasharray="3 3" />
                    <line x1="26" y1="54" x2="332" y2="54" stroke="#e5e7eb" stroke-dasharray="3 3" />
                    <line x1="26" y1="92" x2="332" y2="92" stroke="#e5e7eb" stroke-dasharray="3 3" />
                    <text x="20" y="19" text-anchor="end" font-size="9" fill="#6b7280" font-family="var(--ai-mono)">100</text>
                    <text x="20" y="57" text-anchor="end" font-size="9" fill="#6b7280" font-family="var(--ai-mono)">70</text>
                    <text x="20" y="95" text-anchor="end" font-size="9" fill="#6b7280" font-family="var(--ai-mono)">40</text>

                    @if($areaPath)
                        <path d="{{ $areaPath }}" fill="url(#coraScoreGrad)" />
                        <path d="M{{ $linePath }}" fill="none" stroke="#15803d" stroke-width="2.2" stroke-linejoin="round" stroke-linecap="round" />
                    @endif
                    @foreach($svgCoords as $c)
                        @if($c['status'] !== 'OPTIMAL')
                            <circle cx="{{ $c['x'] }}" cy="{{ $c['y'] }}" r="4" fill="{{ $c['status'] === 'CRITICAL' ? '#b91c1c' : '#b45309' }}" stroke="#ffffff" stroke-width="1.5" />
                        @endif
                    @endforeach

                    <text x="26" y="126" font-size="9" fill="#6b7280" font-family="var(--ai-mono)">-24h</text>
                    <text x="179" y="126" text-anchor="middle" font-size="9" fill="#6b7280" font-family="var(--ai-mono)">-12h</text>
                    <text x="332" y="126" text-anchor="end" font-size="9" fill="#6b7280" font-family="var(--ai-mono)">Now</text>
                </svg>

                <div class="cora-chart-legend">
                    <span class="cora-legend-dot">Environmental score</span>
                    <span class="cora-pill--mono" style="font-size:11px;">Avg {{ $avgScore }}%</span>
                </div>
            </section>

            {{-- AI Recommendation History Card --}}
            <section class="cora-card" aria-labelledby="ai-history-title">
                <div class="cora-card-head">
                    <h2 class="cora-card-title" id="ai-history-title">AI Recommendation History</h2>
                    <span class="cora-icon-badge" aria-hidden="true">
                        <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="9"/><polyline points="12 7 12 12 15 14"/></svg>
                    </span>
                </div>

                <div class="cora-history-list" id="ai-history-list">
                    @forelse($historyLog as $item)
                        @php
                            $hClass = $item['status'] === 'CRITICAL' ? 'crit' : ($item['status'] === 'OPTIMAL' ? 'ok' : 'warn');
                        @endphp
                        <article class="cora-history-item">
                            <div class="cora-history-top">
                                <span class="cora-history-time">{{ $item['time'] }}</span>
                                <span class="cora-pill cora-pill--{{ $hClass }}"><span class="cora-dot"></span>{{ ucfirst(strtolower($item['status'])) }}</span>
                            </div>
                            <p class="cora-history-text">{{ $item['message'] }}</p>
                        </article>
                    @empty
                        <article class="cora-history-item">
                            <div class="cora-history-top">
                                <span class="cora-history-time">{{ $lastSyncedAt }}</span>
                                <span class="cora-pill {{ $pillClass }}"><span class="cora-dot"></span>{{ ucfirst(strtolower($status)) }}</span>
                            </div>
                            <p class="cora-history-text">ENV SCORE {{ $score }}%. {{ $analysis['insight'] }}</p>
                        </article>
                    @endforelse
                </div>
            </section>
        </div>
    </div>
</div>
<script src="{{ asset('js/ai-intelligence.js') }}?v={{ filemtime(public_path('js/ai-intelligence.js')) }}" defer></script>
@endsection
