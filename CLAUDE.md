# Project C.O.R.A. — Frontend Redesign & System Fixes ($10 Claude Blueprint)

## 1. Identity & Technical Guardrails
- **Product Name:** **Project C.O.R.A.** (*Crop Observation & Responsive Automation*) — replace any legacy "Leaf Loop" branding across titles, navbars, footers, logos, and copy.
- **Stack & Local Server:** Laravel (PHP/Blade) on XAMPP (`C:\xampp\htdocs\greenhouse-web`), served at `http://localhost/greenhouse-web/public/`.
- **Asset Pipeline (CRITICAL):** There is **NO `package.json`, NO Vite, and NO Node/npm build step**. All CSS lives in `public/css/app.css`. Never create `resources/css/app.css` or use `@vite(...)`.
- **Cache Busting:** Link CSS in Blade layouts with `{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}`.
- **Security Headers:** `app/Http/Middleware/SecurityHeaders.php` enforces a Content Security Policy (CSP). Any external fonts or icon libraries added to layouts must be explicitly permitted in `SecurityHeaders.php`.
- **Backend Preservation:** Keep all existing routes, controllers, database logic, PHP variables, form `action` URLs, HTTP methods, `@csrf` directives, `@extends`, `@section`, and `@include` targets intact unless fixing an explicit frontend/Blade bug.

## 2. Visual & UX Standards
- **Public Site (`layouts/site.blade.php`, `public/*`):** High-craft agritech aesthetic—clean daylight surfaces, deep chlorophyll greens, warm stone neutrals, crisp dark-slate typography, sticky translucent navigation with mobile drawer, clear visual hierarchy, and scannable feature/telemetry sections.
- **Dashboard & Admin (`layouts/app.blade.php`, `dashboard/*`, `admin/*`):** Precision telemetry command center—clean sidebar/topbar shell, scannable KPI sensor cards, unmistakable status pills (Optimal = emerald, Warning = amber, Critical = crimson), high-clarity data tables, and responsive forms.

## 3. Token & Budget Discipline ($10 Cap)
- **One Batch = One Fresh Chat:** Never chain multiple batches in one session.
- **Targeted Context Only:** Only read and edit the exact files `@`-mentioned in the prompt; never scan the entire repository.
- **Fast Mode OFF:** Keep Fast Mode disabled (it doubles token pricing).