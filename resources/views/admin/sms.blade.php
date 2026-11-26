@extends('layouts.app')
@section('title', 'SMS log')

@section('content')
<div class="page-head">
    <h1>SMS log</h1>
    <p>Every text message the site tried to send. Only masked numbers are kept. Demo simulator alerts never send messages.</p>
</div>

<div class="banner @unless ($enabled) banner-offline @endunless">
    @if ($enabled)
        <strong>SMS sending is on.</strong> {{ $recipients }} {{ \Illuminate\Support\Str::plural('person', $recipients) }} will receive alerts (Owner only).
    @else
        <strong>SMS sending is off.</strong> Set <code>SMS_ALERTS_ENABLED=true</code>, <code>SEMAPHORE_API_KEY</code> and <code>SEMAPHORE_SENDER</code> in the private <code>.env</code> file, then restart the site.
    @endif
</div>

<div class="table-wrap"><table class="data">
    <thead><tr><th>When</th><th>To</th><th>Person</th><th>Reason</th><th>Result</th></tr></thead>
    <tbody>
    @forelse ($logs as $l)
        <tr>
            <td class="nowrap">{{ $l->created_at->format('M j, g:i a') }}</td>
            <td>{{ $l->number_masked }}</td>
            <td>{{ $l->user?->name ?? '–' }}</td>
            <td>{{ $l->kind === 'test' ? 'Test message' : ($l->alert_code ?? 'Alert') }}</td>
            <td><span class="chip @if ($l->status === 'failed') chip-bad @elseif ($l->status === 'skipped') chip-mute @else chip-ok @endif">{{ ucfirst($l->status) }}</span>@if ($l->error)<div class="small muted">{{ $l->error }}</div>@endif</td>
        </tr>
    @empty
        <tr><td colspan="5">No messages yet.</td></tr>
    @endforelse
    </tbody>
</table></div>
{{ $logs->links() }}
@endsection
