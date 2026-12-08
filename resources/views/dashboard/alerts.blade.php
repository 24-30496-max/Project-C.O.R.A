@extends('layouts.app')
@section('title', 'Alerts')

@section('content')
<div class="cmd">
<div class="page-head">
    <div>
        <h1>Alerts</h1>
        <p>Sensor readings outside target thresholds appear below. Resolved alerts remain available for 30 days before automatic archiving.</p>
    </div>
</div>

<div class="tabs" role="tablist" aria-label="Alert status">
    <a class="btn btn-sm" href="#active" role="tab">Active ({{ $open->count() }})</a>
    <a class="btn btn-sm" href="#resolved" role="tab">Resolved ({{ $history->count() }})</a>
    <a class="btn btn-sm" href="#archived" role="tab">Archived ({{ $archived->count() }})</a>
    <a class="btn btn-sm" href="#sms-logs" role="tab">SMS Logs ({{ $smsLogs->count() }})</a>
</div>

<section id="active" aria-labelledby="open-h" class="cmd-block">
    <div class="section-head"><h2 id="open-h">Active now</h2></div>
    @forelse ($open as $a)
        <div class="alert-row {{ $a->severity }}">
            <div>
                <span class="title">{{ $a->message }}</span>
                <div class="small">{{ $a->detail }} · opened {{ $a->opened_at->diffForHumans() }}
                    @if ($a->acknowledged_at) · acknowledged by {{ $a->acknowledger?->name ?? 'staff' }} @endif
                </div>
            </div>
            @unless ($a->acknowledged_at)
                <form method="post" action="{{ route('dashboard.alerts.acknowledge', $a) }}">@csrf <button class="btn btn-sm" type="submit">Acknowledge</button></form>
            @endunless
        </div>
    @empty
        <p class="empty">No active alerts. Everything is within its target range.</p>
    @endforelse
</section>

<section id="resolved" aria-labelledby="past-h" class="cmd-block">
    <div class="section-head"><h2 id="past-h">Resolved in the last 30 days</h2></div>
    @if ($history->isEmpty())
        <p class="empty">Resolved alerts from the last 30 days will be listed here.</p>
    @else
        <div class="table-wrap"><table class="data">
            <thead><tr><th>Alert</th><th>Details</th><th>Opened</th><th>Resolved</th></tr></thead>
            <tbody>
            @foreach ($history as $a)
                <tr>
                    <td><span class="chip @if ($a->severity === 'critical') chip-bad @else chip-warn @endif">{{ $a->message }}</span></td>
                    <td>{{ $a->detail }}</td>
                    <td class="nowrap">{{ $a->opened_at->format('M j, g:i a') }}</td>
                    <td class="nowrap">{{ $a->resolved_at?->format('M j, g:i a') ?? '–' }}</td>
                </tr>
            @endforeach
            </tbody>
        </table></div>
        {{ $history->links() }}
    @endif
</section>

<section id="archived" aria-labelledby="archived-h" class="cmd-block">
    <div class="section-head"><h2 id="archived-h">Archived alerts</h2></div>
    @if ($archived->isEmpty())
        <p class="empty">Alerts older than 30 days will appear here after the archive schedule runs.</p>
    @else
        <div class="table-wrap"><table class="data">
            <thead><tr><th>Alert</th><th>Details</th><th>Resolved</th><th>Archived</th></tr></thead>
            <tbody>
            @foreach ($archived as $a)
                <tr>
                    <td><span class="chip chip-mute">{{ $a->message }}</span></td>
                    <td>{{ $a->detail }}</td>
                    <td class="nowrap">{{ $a->resolved_at?->format('M j, Y, g:i a') ?? '–' }}</td>
                    <td class="nowrap">{{ $a->archived_at?->format('M j, Y, g:i a') ?? '–' }}</td>
                </tr>
            @endforeach
            </tbody>
        </table></div>
        {{ $archived->links() }}
    @endif
</section>

<section id="sms-logs" aria-labelledby="sms-logs-h" class="cmd-block">
    <div class="section-head"><h2 id="sms-logs-h">Outgoing SMS Alert Logs (TextBee)</h2></div>
    @if ($smsLogs->isEmpty())
        <p class="empty">No outgoing SMS alert logs yet.</p>
    @else
        <div class="table-wrap"><table class="data">
            <thead>
                <tr>
                    <th>Recipient</th>
                    <th>Alert Trigger</th>
                    <th>Message Preview</th>
                    <th>Timestamp</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
            @foreach ($smsLogs as $log)
                <tr>
                    <td>
                        {{ $log->number_masked }}
                        @if ($log->user)
                            <div class="small muted">{{ $log->user->name }}</div>
                        @endif
                    </td>
                    <td>{{ $log->kind === 'test' ? 'Test message' : ($log->alert_code ?? 'Alert') }}</td>
                    <td>
                        {{ $log->message ? \Illuminate\Support\Str::limit($log->message, 80) : ($log->error ?? '–') }}
                        @if ($log->error && $log->message)
                            <div class="small muted">{{ $log->error }}</div>
                        @endif
                    </td>
                    <td class="nowrap">{{ $log->created_at?->format('M j, Y, g:i a') ?? '–' }}</td>
                    <td>
                        <span class="chip @if ($log->status === 'sent') chip-ok @elseif ($log->status === 'failed') chip-bad @elseif ($log->status === 'queued') chip-warn @else chip-mute @endif">
                            {{ ucfirst($log->status) }}
                        </span>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table></div>
        {{ $smsLogs->links() }}
    @endif
</section>
</div>
@endsection