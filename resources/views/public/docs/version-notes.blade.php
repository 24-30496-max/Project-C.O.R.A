@extends('layouts.site')
@section('title', 'Version notes')
@section('description', 'What changed in each version of the Project C.O.R.A. website.')

@section('content')
<div class="container section">
    <div class="page-head">
        <h1>Version notes</h1>
        <p class="lede">A short history of the website, newest first.</p>
    </div>
    <div class="stack maxw-m">
        <article class="card">
            <h2>Version 0.3 <span class="muted small">December 2026</span> <span class="chip chip-ok">Current release</span></h2>
            <p class="mt-1">AI, Design &amp; Hardware Sync Release.</p>
            <ul class="mt-2">
                <li><strong>AI-Powered Insights &amp; Automation</strong> &mdash; Integrated smarter environmental scoring, forecasts, and automated monitoring recommendations across the platform.</li>
                <li><strong>Enhanced &amp; Upgraded Design</strong> &mdash; Refined dashboard visuals, cleaner live sensor charts, and a smoother, more responsive interface.</li>
                <li><strong>Upgraded Hardware &amp; Web Sync</strong> &mdash; Seamless real-time coordination between greenhouse sensors, equipment controls, and the on-device display.</li>
                <li><strong>Expanded Local &amp; Offline Control</strong> &mdash; Improved local monitoring access and calibration tools so the system stays usable even without an internet connection.</li>
            </ul>
        </article>
        <article class="card">
            <h2>Version 0.2 <span class="muted small">December 2026</span></h2>
            <p class="mt-1">UI &amp; Workflow Release.</p>
            <ul class="mt-2">
                <li>Redesigned Owner &amp; Staff workspace with unified 2-column grids, single-card sensor target ranges, and live health pills.</li>
                <li>Added one-click task quick-fill templates and Active/Completed status filtering for farm staff workflows.</li>
                <li>Upgraded Articles CMS to a split-screen editor with instant popup previews, unified FAQ &amp; Testimonials moderation, and quick-reply Contact Inbox tools.</li>
                <li>Added 2-step email verification for profile password updates and opened public article discussions to community readers.</li>
            </ul>
        </article>
        <article class="card">
            <h2>Version 0.1 <span class="muted small">November 2026</span></h2>
            <p class="mt-1">First complete build.</p>
            <ul class="mt-2">
                <li>Public site: articles, FAQ, contact form, testimonials, documentation.</li>
                <li>Accounts with email verification, roles and owner approval.</li>
                <li>Dashboard: live readings, history, alerts, equipment override, emergency stop, target ranges.</li>
                <li>Device API for the ESP32-S3 controller and automated test harness.</li>
                <li>SMS alerts for new alerts through Semaphore, sent to the Farm Owner only, capped at an Owner-adjustable number of repeats (default 5) with a gap between repeats, and a message log.</li>
                <li>Admin-adjustable Time of ON for the pump (up to 120 seconds by default) and misting, and an alert repeat limit, on the target ranges page.</li>
                <li>Owner tools: analytics, audit trail, error log, content management.</li>
            </ul>
        </article>
    </div>
</div>
@endsection
