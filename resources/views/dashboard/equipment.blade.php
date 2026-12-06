@extends('layouts.app')
@section('title', 'Equipment')
@push('head')<script src="{{ asset('js/dashboard.js') }}" defer></script>@endpush

@php($dev = $snapshot['device'])
@php($canSend = $dev['exists'] && $dev['online'] && ! $dev['emergency_locked'])

@section('content')
<div id="live" class="cmd" data-url="{{ route('dashboard.api.latest') }}" data-temp-unit="c">
    <div class="page-head">
        <h1>Equipment</h1>
        <p>Override the greenhouse's automatic rules. A command reaches the controller on its next report, usually within seconds, and the rules take over again afterwards.</p>
    </div>

    @include('dashboard._status')

    @unless ($canSend)
        <p class="flash flash-error">Commands are paused: @if (! $dev['exists']) no controller has connected yet. @elseif (! $dev['online']) the controller is offline. @else the emergency stop is engaged. @endif</p>
    @endunless

    <div class="equip-grid cmd-block">
        @foreach ($snapshot['equipment'] as $e)
            <div class="equip" data-equip="{{ $e['key'] }}" data-actuator="{{ $e['key'] }}">
                <h3>{{ $e['label'] }}</h3>
                <p class="state"><span class="lamp @if ($e['is_on']) on @endif" data-lamp></span><span data-state>{{ $e['state'] }}</span></p>
                <p class="meta">
                    @if ($e['changed_at'])
                        Changed {{ \Carbon\Carbon::parse($e['changed_at'])->diffForHumans() }}@if ($e['source']) by {{ $e['source'] === 'device' ? 'the controller' : $e['source'] }}@endif.
                    @else
                        No change recorded yet.
                    @endif
                </p>
                <p class="meta" data-pending @if (! $e['pending']) hidden @endif>Waiting for the controller to confirm.</p>
                <form method="post" action="{{ route('dashboard.equipment.toggle', ['equipment' => $e['key']]) }}" data-actuator-form>
                    @csrf
                    <input type="hidden" name="on" value="{{ $e['is_on'] ? 0 : 1 }}">
                    <button class="btn btn-primary w-full" type="submit" @disabled(! $canSend) data-actuator-button>{{ $e['is_on'] ? $e['verb_off'] : $e['verb_on'] }}</button>
                </form>
            </div>
        @endforeach
    </div>

    <section class="danger-zone cmd-block" aria-labelledby="stop-h">
        <h2 id="stop-h">Emergency stop</h2>
        <p class="mt-1 maxw-m">Stops the pump, fans, humidifier and grow lights and closes the mesh cover. This is a software stop. For a real power cut-off, use the physical emergency switch.</p>
        <div class="form-actions">
            <form method="post" action="{{ route('dashboard.equipment.stop') }}" data-confirm="Stop all greenhouse equipment now?">
                @csrf
                <button class="btn btn-danger-solid" type="submit" @disabled(! $dev['exists'] || ! $dev['online'] || $dev['emergency_locked'])>Stop Everything</button>
            </form>
            @can('administer')
                @if ($locked)
                    <form method="post" action="{{ route('dashboard.equipment.release') }}" data-confirm="Only unlock after the cause is fixed. Unlock the emergency stop?">
                        @csrf
                        <button class="btn btn-danger" type="submit">Unlock Emergency Stop</button>
                    </form>
                @endif
            @endcan
        </div>
        @cannot('administer')
            @if ($locked)<p class="mt-1 muted">Only an Owner/Admin can unlock the emergency stop.</p>@endif
        @endcannot
    </section>

    <div class="grid grid-2 cmd-block">
        <section aria-labelledby="ev-h">
            <div class="section-head"><h2 id="ev-h">Recent changes</h2></div>
            @if ($events->isEmpty())
                <p class="empty">No equipment changes recorded yet.</p>
            @else
                <div class="table-wrap"><table class="data">
                    <thead><tr><th>When</th><th>Equipment</th><th>State</th><th>Source</th></tr></thead>
                    <tbody>
                    @foreach ($events as $ev)
                        <tr>
                            <td class="nowrap">{{ $ev->created_at->diffForHumans() }}</td>
                            <td>{{ $ev->equipment->label }}</td>
                            <td>{{ config('greenhouse.equipment.'.$ev->equipment->key.'.'.($ev->is_on ? 'on' : 'off')) }}</td>
                            <td>{{ $ev->user?->name ?? ($ev->source === 'auto' ? 'Controller (automatic)' : ucfirst($ev->source)) }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table></div>
            @endif
        </section>
        <section aria-labelledby="cmd-h">
            <div class="section-head"><h2 id="cmd-h">Recent commands</h2></div>
            @if ($commands->isEmpty())
                <p class="empty">No commands sent yet.</p>
            @else
                <div class="table-wrap"><table class="data">
                    <thead><tr><th>Sent</th><th>Command</th><th>By</th><th>Result</th></tr></thead>
                    <tbody>
                    @foreach ($commands as $c)
                        <tr>
                            <td class="nowrap">{{ $c->created_at->diffForHumans() }}</td>
                            <td>{{ $c->equipment?->label ?? str_replace('_', ' ', $c->action) }} @if ($c->equipment)<span class="muted">{{ $c->action }}</span>@endif</td>
                            <td>{{ $c->requester?->name ?? '–' }}</td>
                            <td><span class="chip @if (in_array($c->status, ['pending', 'delivered'])) chip-warn @elseif (in_array($c->status, ['rejected', 'expired'])) chip-bad @endif">{{ $c->status === 'applied' ? 'Done' : ucfirst($c->status) }}</span></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table></div>
            @endif
        </section>
    </div>
</div>
@endsection
