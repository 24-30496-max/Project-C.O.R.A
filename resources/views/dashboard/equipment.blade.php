@extends('layouts.app')
@section('title', 'Equipment & Safety')
@push('head')<script src="{{ asset('js/dashboard.js') }}" defer></script>@endpush

@php($dev = $snapshot['device'])
@php($canSend = $dev['exists'] && $dev['online'] && ! $dev['emergency_locked'])

@section('content')
<div id="live" class="cmd" data-url="{{ route('dashboard.api.latest') }}" data-temp-unit="c" data-poll-ms="2000">
    <div class="page-head">
        <h1>Equipment &amp; Safety</h1>
        <p>Manage actuator commands and confirm the state reported by the greenhouse controller.</p>
    </div>

    @include('dashboard._status')

    @unless ($canSend)
        @if (! $dev['exists']) <p class="flash flash-error">Commands are paused: no controller has connected yet.</p>
        @elseif (! $dev['online']) <p class="flash flash-error">Commands are paused: the controller is offline.</p>
        @else <p class="flash flash-error">Commands are paused: the emergency stop is engaged.</p> @endif
    @endunless

    {{-- Safety Override Control Card --}}
    <section id="safety-panel"
             class="safety-panel @if ($dev['emergency_locked']) is-engaged @endif"
             aria-labelledby="safety-override-title"
             data-device-exists="{{ $dev['exists'] ? '1' : '0' }}"
             data-device-online="{{ $dev['online'] ? '1' : '0' }}"
             data-emergency-locked="{{ $dev['emergency_locked'] ? '1' : '0' }}"
             data-can-administer="{{ auth()->user()?->can('administer') ? '1' : '0' }}"
             data-stop-url="{{ route('dashboard.equipment.stop') }}"
             data-release-url="{{ route('dashboard.equipment.release') }}">
        <div class="safety-panel-main">
            <div class="safety-panel-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M12 2v10"/>
                    <path d="M18.4 6.6a9 9 0 1 1-12.77.04"/>
                </svg>
            </div>
            <div class="safety-panel-body">
                <div class="safety-panel-kicker">Safety Override</div>
                <div class="safety-panel-heading">
                    <h2 id="safety-override-title">Emergency Stop</h2>
                    <span class="safety-status-pill @if ($dev['emergency_locked']) is-engaged @else is-armed @endif" data-safety-pill>
                        <span class="safety-status-dot" aria-hidden="true"></span>
                        <span data-safety-pill-text>{{ $dev['emergency_locked'] ? 'Engaged · Locked' : 'Ready · Armed' }}</span>
                    </span>
                </div>
                <p class="safety-panel-desc @if ($dev['emergency_locked']) is-locked-msg @endif" data-safety-desc>
                    @if ($dev['emergency_locked'])
                        All five actuators are locked off and normal automation is halted until unlocked.
                    @else
                        Immediately halts all five actuators. Only an Owner/Admin can unlock equipment after an emergency stop.
                    @endif
                </p>
            </div>
        </div>
        <div class="safety-panel-actions" data-safety-actions>
            <form method="post" action="{{ route('dashboard.equipment.stop') }}" data-emergency-stop-form @if ($dev['emergency_locked']) hidden @endif>
                @csrf
                <button class="safety-stop-btn" type="submit" data-estop-trigger @disabled(! $dev['exists'] || ! $dev['online'])>
                    <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                        <path d="M12 2v10"/>
                        <path d="M18.4 6.6a9 9 0 1 1-12.77.04"/>
                    </svg>
                    <span>Stop Everything</span>
                </button>
            </form>
            @can('administer')
                <form method="post" action="{{ route('dashboard.equipment.release') }}" data-emergency-release-form @if (! $dev['emergency_locked']) hidden @endif>
                    @csrf
                    <button class="safety-unlock-btn" type="submit" data-release-trigger @disabled(! $dev['exists'] || ! $dev['online'])>
                        <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">
                            <rect x="3" y="11" width="18" height="11" rx="2" ry="2"/>
                            <path d="M7 11V7a5 5 0 0 1 9.9-1"/>
                        </svg>
                        <span>Unlock Equipment</span>
                    </button>
                </form>
            @else
                <span class="safety-admin-note" data-safety-admin-note @if (! $dev['emergency_locked']) hidden @endif>Owner/Admin required to unlock</span>
            @endcan
        </div>
    </section>

    {{-- Equipment Controls --}}
    @php($pendingCount = collect($snapshot['equipment'])->whereNotNull('pending')->count())
    @php($compactLabels = [
        'water_pump' => 'Water pump',
        'ventilation_fans' => 'Ventilation fans',
        'humidifier' => 'Misting humidifier',
        'grow_lights' => 'Grow lights',
        'mesh_cover' => 'Retractable mesh cover',
    ])
    <div class="equip-section-head">
        <h2>Equipment controls</h2>
        <code class="equip-section-meta">5 ACTUATORS · <span data-pending-count>{{ $pendingCount }}</span> <span data-pending-word>{{ $pendingCount === 1 ? 'COMMAND' : 'COMMANDS' }}</span> PENDING</code>
    </div>

    <div class="equip-controls-grid cmd-block">
        @foreach ($snapshot['equipment'] as $e)
            <div class="equip-card" data-equip="{{ $e['key'] }}" data-actuator="{{ $e['key'] }}">
                <div class="equip-card-top">
                    <div class="equip-icon-box" aria-hidden="true">
                        @switch($e['key'])
                            @case('water_pump')
                                <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2.69l5.66 5.66a8 8 0 1 1-11.31 0z"/></svg>
                                @break
                            @case('ventilation_fans')
                                <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M10.827 16.379a6.082 6.082 0 0 1-8.618-7.002l5.412 1.45a6.082 6.082 0 0 1 7.002-8.618l-1.45 5.412a6.082 6.082 0 0 1 8.618 7.002l-5.412-1.45a6.082 6.082 0 0 1-7.002 8.618l1.45-5.412Z"/><circle cx="12" cy="12" r="1.5"/></svg>
                                @break
                            @case('humidifier')
                                <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M17.7 7.7a2.5 2.5 0 1 1 1.8 4.3H2"/><path d="M9.6 4.6A2 2 0 1 1 11 8H2"/><path d="M12.6 19.4A2 2 0 1 0 14 16H2"/></svg>
                                @break
                            @case('grow_lights')
                                <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="4"/><path d="M12 2v2"/><path d="M12 20v2"/><path d="m4.93 4.93 1.41 1.41"/><path d="m17.66 17.66 1.41 1.41"/><path d="M2 12h2"/><path d="M20 12h2"/><path d="m6.34 17.66-1.41 1.41"/><path d="m19.07 4.93-1.41 1.41"/></svg>
                                @break
                            @default
                                <svg viewBox="0 0 24 24" width="18" height="18" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="16" rx="2"/><line x1="7" y1="8" x2="17" y2="8"/><line x1="7" y1="12" x2="17" y2="12"/><line x1="7" y1="16" x2="17" y2="16"/></svg>
                        @endswitch
                    </div>
                    <form method="post" action="{{ route('dashboard.equipment.toggle', ['equipment' => $e['key']]) }}" data-actuator-form>
                        @csrf
                        <input type="hidden" name="on" value="{{ $e['is_on'] ? 0 : 1 }}">
                        @php($pumpLockedInit = $e['key'] === 'water_pump' && (int) ($e['lock_remaining_sec'] ?? 0) > 0)
                        <input type="checkbox" class="equip-toggle-pill" aria-label="Toggle {{ $compactLabels[$e['key']] ?? $e['label'] }}" @checked($e['is_on']) data-actuator-button @disabled(! $canSend || $pumpLockedInit)>
                    </form>
                </div>
                <div class="equip-card-middle">
                    <div class="equip-card-title" title="{{ $e['label'] }}">{{ $compactLabels[$e['key']] ?? $e['label'] }}</div>
                    <div class="equip-status-pills">
                        <span class="chip equip-state-pill @if ($e['is_on']) chip-ok @else chip-mute @endif" data-state-chip><span class="lamp @if ($e['is_on']) on @endif" data-lamp></span><span data-state>{{ $e['state'] }}</span></span>
                        <span class="chip equip-pill-nodot equip-sync-pill @if ($e['pending']) chip-warn @else chip-ok @endif" data-pending data-sync-pill>{{ $e['pending'] ? 'Pending ESP32 Sync...' : 'Done' }}</span>
                    </div>
                    @if ($e['key'] === 'water_pump')
                        @php($lockSec = (int) ($e['lock_remaining_sec'] ?? 0))
                        <div class="equip-cooldown-pill" data-pump-cooldown @if ($lockSec <= 0) hidden @endif>
                            <span class="equip-cooldown-dot" aria-hidden="true"></span>
                            <span data-pump-cooldown-text>Locked · {{ sprintf('%02d:%02d', intdiv($lockSec, 60), $lockSec % 60) }}</span>
                        </div>
                    @endif
                </div>
                <div class="equip-card-footer">
                    <code class="equip-time" data-changed>{{ $e['changed_at'] ? \Carbon\Carbon::parse($e['changed_at'])->timezone('Asia/Manila')->format('H:i:s') : '--:--:--' }}</code>
                    <span class="equip-source" data-source>{{ ($e['source'] ?? 'manual') === 'auto' ? 'Auto rule' : 'Manual' }}</span>
                </div>
            </div>
        @endforeach
    </div>

    {{-- Activity Section --}}
    <div class="equip-section-head equip-section-head-activity">
        <h2>Equipment activity</h2>
        <code class="equip-section-meta">LOCAL TIME · UTC+08</code>
    </div>

    <div class="activity-grid">
        <section class="activity-card">
            <div class="activity-card-head">
                <h3>Recent changes</h3>
                <p class="text-sm muted">Latest states confirmed by the controller.</p>
            </div>
            <div class="table-wrap"><table class="data">
                <thead><tr><th>Equipment</th><th>Changed at</th><th>State</th><th>Source</th></tr></thead>
                <tbody data-events-body>
                @forelse ($events->take(5) as $ev)
                    <tr>
                        <td>{{ $compactLabels[$ev->equipment->key] ?? $ev->equipment->label }}</td>
                        <td class="equip-td-mono">{{ $ev->created_at->timezone('Asia/Manila')->format('H:i:s') }}</td>
                        <td><span class="chip equip-state-pill @if ($ev->is_on) chip-ok @else chip-mute @endif"><span class="lamp @if ($ev->is_on) on @endif"></span>{{ config('greenhouse.equipment.'.$ev->equipment->key.'.'.($ev->is_on ? 'on' : 'off')) }}</span></td>
                        <td class="equip-td-nowrap">{{ $ev->source === 'auto' ? 'Auto rule' : 'Manual' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="muted">No state changes recorded yet.</td></tr>
                @endforelse
                </tbody>
            </table></div>
        </section>
        <section class="activity-card">
            <div class="activity-card-head">
                <h3>Recent commands</h3>
                <p class="text-sm muted">Delivery and application status from the ESP32.</p>
            </div>
            <div class="table-wrap"><table class="data">
                <thead><tr><th>Equipment</th><th>Requested</th><th>Command</th><th>Status</th></tr></thead>
                <tbody data-commands-body>
                @forelse ($commands->take(5) as $c)
                    <tr>
                        <td>{{ $c->equipment ? ($compactLabels[$c->equipment->key] ?? $c->equipment->label) : 'System' }}</td>
                        <td class="equip-td-mono">{{ $c->created_at->timezone('Asia/Manila')->format('H:i:s') }}</td>
                        <td>{{ ucfirst($c->action) }}</td>
                        <td><span class="chip equip-pill-nodot @if (in_array($c->status, ['applied', 'completed'], true)) chip-ok @elseif ($c->status === 'delivered') chip-delivered @elseif (in_array($c->status, ['cancelled', 'expired', 'rejected'], true)) chip-mute @else chip-warn @endif">{{ match($c->status) { 'applied', 'completed' => 'Done', 'delivered' => 'Delivered', 'cancelled' => 'Cancelled', 'expired' => 'Superseded', 'rejected' => 'Rejected', default => 'Pending' } }}</span></td>
                    </tr>
                @empty
                    <tr><td colspan="4" class="muted">No commands sent yet.</td></tr>
                @endforelse
                </tbody>
            </table></div>
        </section>
    </div>
    <div class="status-legend">
        <span class="status-legend-item"><span class="chip equip-pill-nodot chip-warn">Pending</span> Queued</span>
        <span class="status-legend-sep" aria-hidden="true">·</span>
        <span class="status-legend-item"><span class="chip equip-pill-nodot chip-delivered">Delivered</span> Received by ESP32</span>
        <span class="status-legend-sep" aria-hidden="true">·</span>
        <span class="status-legend-item"><span class="chip equip-pill-nodot chip-ok">Done</span> Applied and confirmed</span>
    </div>
</div>

<div id="cora-toast-region" class="cora-toast-region" aria-live="polite" aria-atomic="true"></div>

<dialog id="cora-estop-dialog" class="cora-modal" aria-labelledby="cora-estop-title" aria-describedby="cora-estop-desc">
    <div class="cora-modal-card">
        <div class="cora-modal-head">
            <div class="cora-modal-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round" stroke-linejoin="round">
                    <path d="M12 2v10"/>
                    <path d="M18.4 6.6a9 9 0 1 1-12.77.04"/>
                </svg>
            </div>
            <div>
                <p class="cora-modal-eyebrow">Safety Override</p>
                <h2 id="cora-estop-title" class="cora-modal-title">Confirm Emergency Stop</h2>
            </div>
        </div>
        <p id="cora-estop-desc" class="cora-modal-desc">
            This will immediately halt all five greenhouse actuators and lock automation until an Owner/Admin unlocks equipment.
        </p>
        <div class="cora-modal-meta">
            <div class="cora-modal-row">
                <span class="cora-modal-label">Controller status</span>
                <span class="cora-modal-conn" id="cora-estop-conn">Checking...</span>
            </div>
            <div class="cora-modal-running">
                <span class="cora-modal-label">Actuators that will be stopped immediately</span>
                <ul class="cora-modal-list" id="cora-estop-actuators"></ul>
            </div>
        </div>
        <div class="cora-modal-actions">
            <button type="button" class="cora-modal-cancel" data-estop-cancel>Cancel</button>
            <button type="button" class="cora-modal-confirm" data-estop-confirm>Confirm Emergency Stop</button>
        </div>
    </div>
</dialog>
@endsection
