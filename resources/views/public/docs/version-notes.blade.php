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
            <p class="mt-1">Project C.O.R.A. v0.3 — Telemetry Parity, AI Intelligence &amp; Hardware Calibration Release.</p>
            <ul class="mt-2">
                <li><strong>End-to-End Soil Moisture (%) Migration:</strong> Unified Soil Moisture as a 0–100% reading across Live readings, History charts, Target ranges, Ask C.O.R.A. AI, and the ESP32-S3 TFT display.</li>
                <li><strong>Air Quality (MQ-135) Percentage Calibration:</strong> Calibrated MQ-135 to 0–100% with a 0–30% safe target range and a clear Clean / Elevated / Alert zone indicator on Live readings.</li>
                <li><strong>Water Pump Cooldown Lock Sync:</strong> Synced the ESP32-S3 safety cooldown timer (<code>LOCKED / MM:SS</code> on TFT Page 4) with a live <code>Locked · MM:SS</code> countdown and toggle lock on the web dashboard.</li>
                <li><strong>Always-On ESP32-S3 Local Portal (Port 80):</strong> Added a persistent controller portal with a 1-tap LOCAL/ONLINE toggle and an interactive Mesh Shade Calibration stopwatch tool persisted to NVS.</li>
                <li><strong>Animated 6-Page TFT &amp; AI Summary Sync:</strong> Added real-time <code>env_score</code>, <code>insight</code>, and <code>forecast</code> sync to TFT Page 6/6 with automatic refresh and clean Ask C.O.R.A. AI formatting.</li>
                <li><strong>Role Separation:</strong> Kept the Owner/Admin workspace clean by restricting <code>/admin/errors</code> and its sidebar link to <code>super_admin</code>.</li>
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
                <li>Device API for the ESP32-S3, and a demo simulator.</li>
                <li>SMS alerts for new alerts through Semaphore, sent to the Farm Owner only, capped at an Owner-adjustable number of repeats (default 5) with a gap between repeats, and a message log.</li>
                <li>Admin-adjustable Time of ON for the pump (up to 120 seconds by default) and misting, and an alert repeat limit, on the target ranges page.</li>
                <li>Owner tools: analytics, audit trail, error log, content management.</li>
            </ul>
        </article>
    </div>
</div>
@endsection
