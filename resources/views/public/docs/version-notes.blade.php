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
            <h2>Planned: version 0.3</h2>
            <ul class="mt-2">
                <li>Optional multi-factor sign-in (TOTP / authenticator app).</li>
                <li>Automated daily sensor summary exports (CSV / PDF).</li>
                <li><strong>C.O.R.A. AI Farm Copilot:</strong> Natural-language daily shift briefings and Q&amp;A backed by live sensor history, alert logs, and equipment overrides.</li>
                <li><strong>Predictive Microclimate &amp; Sensor Drift Alerts:</strong> Early anomaly warnings for gradual humidity/soil moisture shifts and faulty probe detection (advisory-only, keeping ESP32-S3 threshold safety rules deterministic).</li>
                <li><strong>Smart Operations &amp; Content Assistants:</strong> AI-suggested staff maintenance tasks, automatic Contact Inbox triage/reply drafts, and field-note article drafting in the CMS.</li>
            </ul>
        </article>
        <article class="card">
            <h2>Version 0.2 <span class="muted small">December 2026</span> <span class="chip chip-ok">Current release</span></h2>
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
                <li>Device API for the ESP32-S3, and a demo simulator.</li>
                <li>SMS alerts for new alerts through Semaphore, sent to the Farm Owner only, capped at an Owner-adjustable number of repeats (default 5) with a gap between repeats, and a message log.</li>
                <li>Admin-adjustable Time of ON for the pump (up to 120 seconds by default) and misting, and an alert repeat limit, on the target ranges page.</li>
                <li>Owner tools: analytics, audit trail, error log, content management.</li>
            </ul>
        </article>
    </div>
</div>
@endsection
