# PROJECT-GUIDE.md: Leaf Loop (Smart Greenhouse Web)

Handoff guide. If the session stops, read this file first and continue from section 5.
Last updated: 2026-11-03 (evening, Asia/Manila).

---

## 1. What this project is

- Course: IT 314 Web Systems and Technologies. Group 9. Instructor: Paz, Bryan Emmanuel B. Section BSIT - NT - 3101.
- System title: **IoT-Based Smart Greenhouse Monitoring and Control System for Lettuce Farming**.
- Deliverable: a dynamic SDG website built with **Laravel** (D-007), SDG 2 Zero Hunger (D-008), plus a 10 to 20 minute presentation.
- One Laravel project holds both:
  1. a **public SDG 2 site** (articles, FAQ, contact, testimonials, docs, accounts), and
  2. a **private greenhouse dashboard** (live readings, history charts, alerts, equipment override, target ranges) and an **Owner/Admin area** (analytics, audit trail, error log, content and user management).
- Positioning: a "Digital Action Platform", not a static page.
- Sources of truth: `file.md` (hardware/system spec) and `WEB.md` (course requirements). Both were uploaded by the user. Names and numbers must match them.

Project folder: `/home/claude/greenhouse-web` (Laravel skeleton cloned from GitHub because Packagist is blocked, see section 4).

---

## 2. Decisions I made (all marked [confirm] with the user)

| Item | Choice | Why |
|---|---|---|
| Site name | **Leaf Loop** | Proposal. Changeable in `.env` (`GREENHOUSE_SITE_NAME`, `GREENHOUSE_TAGLINE`). WEB.md section 10 asked for a suggestion. |
| Tagline | "Grow more food with less guesswork." | Proposal. |
| Roles | `owner` = Owner/Admin, `staff` = Farm Staff | Proposal. See permissions table below. |
| New accounts | Register as Farm Staff, **not approved**. Owner approves in Admin > Users. | Keeps the dashboard private. |
| Database | MySQL (XAMPP) in `.env.example`; code also works on SQLite for testing | D-007 stack. |
| Fonts | Bricolage Grotesque (UI) + Newsreader (reading), self-hosted in `public/fonts` | No external CDN, strict CSP. |
| Visual theme | condensation grey-green page, deep leaf green chrome, romaine green actions, young-lettuce lime accent. Amber and red only for warnings. | Subject-specific, avoids generic look. |
| No inline JS/CSS | All scripts and styles are files under `public/` | Lets the strict Content-Security-Policy work. Views must not contain inline `<script>` or `style=""`. |
| Testimonials | Never invented. One clearly labelled **sample placeholder** is seeded. Real quotes need consent and Owner approval. | WEB.md watch-out. |
| Contact details | None invented. Contact is form-only. | WEB.md: "none for now". |
| Alert channel | **SMS via Semaphore** (D-020, from `SMS-ALERT.md`, decided 2026-11-03). Email stays only for Laravel's built-in account verification and password reset until the user decides whether verification also moves to SMS. | See section 9. |
| Device security | ESP32-S3 sends `X-Device-Key` header over plain HTTP on farm Wi-Fi. Only a SHA-256 hash is stored. Browser side supports HTTPS (`GREENHOUSE_FORCE_HTTPS`). | D-009. |

### Role permissions (proposal)

| Action | Farm Staff (approved) | Owner/Admin |
|---|---|---|
| View live readings, history, alerts | yes | yes |
| Override equipment, send emergency stop | yes | yes |
| Acknowledge alerts | yes | yes |
| Export readings CSV | yes | yes |
| Unlock emergency stop | no | yes |
| Edit target ranges | no | yes |
| Approve users / change roles | no | yes |
| Analytics, audit trail, error log | no | yes |
| Manage articles, FAQ, testimonials, messages | no | yes |
| Comment, like, submit testimonial | yes (verified email) | yes |

Gates: `use-dashboard` and `administer` (in `AppServiceProvider`).

---

## 3. Finished so far (files exist on disk)

### FINAL STATUS (2026-11-04). This block overrides older notes below.
- **Everything in section 5 is built** (views, images, tests, README, cleanup). Section 5 checklists are kept only as history.
- **Verified in a scratch environment** (Laravel 13.40, PHP 8.3, SQLite, vendor built from GitHub clones): migrations and seeders run, 77 routes load, **49/49 tests pass**, pages render with no browser console errors under the strict CSP, simulator drives the dashboard, equipment, history and analytics screens, phone layouts checked.
- **Bugs found by running it and fixed**: (1) database cache + Eloquent objects caused a 500 on the second home-page load, fixed with the `serializable_classes` allowlist in `config/cache.php`; (2) `[hidden]` was overridden by `.banner{display:flex}`, showing a false "Emergency stop is engaged" banner, fixed with a global `[hidden]{display:none !important}`; plus inline-style CSP issues, a `$errors` variable clash, and a few Blade typos.
- **Added 2026-11-05 for the proposal paper:** alert `OFFLINE` ("no data from controller") raised by `greenhouse:check-connection`, scheduled every minute (`php artisan schedule:work`); sends one SMS, resolved when the controller reports again; simulator ignored. Tests now **51/51**.
- **SMS (D-020) is implemented**, not planned: `SmsService`, `sms_logs`, Profile settings, admin SMS log, 11 tests with a faked gateway. Real sending is untested (needs the user's Semaphore account).
- **NOT verified**: MySQL/XAMPP, HTTPS with a real certificate, real ESP32 hardware, real Semaphore delivery. **XAMPP must provide PHP 8.3+.**
- **Scratch notes**: run tests with `APP_BASE_PATH=/tmp/run/app php vendor/bin/phpunit`; `artisan test` needs the collision package.

### Backend (older note: written before the scratch run; see FINAL STATUS above)
- **Config**: `config/greenhouse.php` (site name, team, equipment list, spec rules such as 30 °C, 5 s dry, 8 s pump, 30 min wait, chart scales). `.env.example` edited (APP_NAME, MySQL, `GREENHOUSE_FORCE_HTTPS`).
- **Bootstrap**: `bootstrap/app.php` registers web + api routes, middleware (`ForceHttps`, `SecurityHeaders`, `TrackPageView`, alias `device.key`), error recorder.
- **Middleware**: `AuthenticateDevice`, `ForceHttps`, `SecurityHeaders` (CSP etc.), `TrackPageView` (page-view analytics, hashed IP).
- **Provider**: `AppServiceProvider` (gates, rate limiters, pagination view name `pagination.leaf`).
- **Migrations** (4 new, dated 2026_11_03): users fields (role, is_approved, preferences, last_login_at); content tables (articles, article_likes, article_comments, faqs, testimonials, contact_messages); greenhouse tables (devices, sensor_readings, equipment, equipment_events, equipment_commands, alerts, target_ranges); monitoring tables (page_views, activity_logs, error_logs).
- **Models**: User (MustVerifyEmail, role helpers), Article, ArticleComment, Faq, Testimonial, ContactMessage, Device, SensorReading, Equipment (route key = `key`), EquipmentEvent, EquipmentCommand, Alert, TargetRange, PageView, ActivityLog (`ActivityLog::record()` audit helper), ErrorLog.
- **Services**: `AlertService` (LCD-style warnings, auto open/resolve), `EquipmentService` (queue overrides, pump blocked when tank low, emergency stop/release), `DeviceGateway` (pull commands, ack), `ReadingIngestor`, `DashboardData` (JSON snapshot), `ContentCache`, `ErrorRecorder`.
- **Controllers**:
  - Public: Home (with browsing-history personalisation), Article (list, show, like, comment, share), Faq, Contact (honeypot), Testimonial, Docs (about, how-it-works, features, version-notes, screenshots), Track (time on page).
  - Auth: Register, Login (rate limited, audit logged), Verification, PasswordReset, Profile (details, password, preferences).
  - Dashboard: Dashboard (index, latest JSON, history JSON, CSV export, alerts, acknowledge, targets), Equipment (toggle, emergency stop/release).
  - Api: DeviceController (`POST /api/device/readings`, `POST /api/device/commands/{id}/ack`, `GET /api/device/ping`).
  - Admin: Analytics, User, Article, Faq, Testimonial, Message, Log (audit + errors).
- **Routes**: `routes/web.php`, `routes/api.php` (full route names listed in the files).
- **Artisan commands**: `greenhouse:make-owner {email} {name}`, `greenhouse:device-key`, `greenhouse:simulate --scenario=normal|hot|dry|gas|lowtank --hour=N --once`.
- **Seeders**: `GreenhouseSeeder` (equipment, 6 target ranges, flagged "needs calibration" except the 30 °C limit), `ContentSeeder` (7 SDG 2 / greenhouse articles, 8 FAQs with the power-off question first, 1 sample testimonial). Articles reference images `img/articles/sdg2-three-asks.svg`, `soil-calibration.svg`, `climate-loop.svg` which do **not exist yet**.

### Frontend assets
- `public/css/app.css` (complete design system: layout, header, footer, buttons, forms, cards, hero, prose, FAQ, tables, app shell/sidebar, metric cards with range strips, equipment cards, alerts, charts, range editor, print rules). Reduced-motion and focus styles included.
- `public/js/app.js` (mobile nav, confirm dialogs via `data-confirm`, share button, time-on-page beacon).
- `public/js/dashboard.js` (5 s polling of `/dashboard/api/latest`, updates banners, metrics, equipment, alerts).
- `public/js/history.js` (SVG line charts from `/dashboard/api/history`).
- `public/fonts/` bricolage.woff2, newsreader.woff2, newsreader-italic.woff2.

### Cleanup done
Removed the default `welcome.blade.php` and the example tests.

---

### Progress update 2 (2026-11-04, later)
- DONE: all views (50 Blade files: layouts, public, docs, auth, dashboard, admin, errors, pagination), SMS alerts backend + profile settings + admin SMS log (D-020), tests (`tests/Feature`: PublicPages, AccessControl, Account, Contact, DeviceApi, SmsAlert), `README.md`, skeleton cleanup (Vite/Tailwind/CLAUDE.md/AGENTS.md removed, composer scripts fixed).
- Checks run so far: `php -l` on every PHP file, a Blade quote/balance scan, rendered all SVGs. **Not yet run:** migrations, tests, any real page (Packagist is blocked). Attempting to build `vendor/` from GitHub clones to run the test suite; see section 4 item 1 for the result.
- Remaining: run tests if a vendor tree can be built, fix what they find, update this guide, zip and deliver.

### Progress update (2026-11-04)
- Done: `layouts/site`, `layouts/app`, `partials/{logo,flash,field,greenhouse-art}`, `pagination/leaf`, images `public/img/logo.svg` and `public/img/articles/{sdg2-three-asks,soil-calibration,climate-loop}.svg` (rendered and visually checked), utility CSS classes (no inline styles anywhere).
- Next: the page views in section 5A (home first).

## 4. Known problems and blockers
(Items 1 to 4 and 8 are resolved; see FINAL STATUS. Items 5 to 7 still stand.)

1. **Composer cannot install packages here.** `repo.packagist.org` returns 403 from the sandbox proxy. So there is **no `vendor/` folder and no `.env`**, and I have **not run `php artisan`, migrations, seeders or any test**. Everything written is lint-checked only. The user must run `composer install` on their own machine (XAMPP laptop), then the verify steps in section 6. Do not claim the site "works" until that has been done.
2. **`resources/views/` is empty.** Without views, every page will fail. This is the biggest remaining job.
3. Seeded articles point at three SVG images that still need creating (or set `image` to null).
4. `resources/css/app.css` and `resources/js/app.js` and `vite.config.js` / `package.json` are leftovers from the Laravel skeleton. The site uses `public/css` and `public/js` directly, so Vite/Tailwind is not needed. Remove or ignore them (and do not reference `@vite`).
5. Dashboard rule text says the vent "closes" at 30 °C. The spec (file.md) is inconsistent about the servo: section 7.5 says high temperature "opens" the vent, sections 4.1/7.3/9 say it **closes the mesh shade**. I followed sections 4.1/7.3/9 (close). Ask the user to confirm.
6. WEB.md rubric cap is unresolved (110 + 20 framework vs "/100"). Not a coding issue; instructor has not answered.
7. Not yet implemented: optional MFA (WEB.md says optional), live chat, notifications beyond on-page alerts, minification build step.
8. Laravel Boost instructions appeared in the skeleton's `CLAUDE.md` asking to install `laravel/boost`. That cannot run here (Packagist blocked) and was not requested by the user, so it was skipped. `CLAUDE.md` and `AGENTS.md` in the project root are skeleton files and can be deleted.

---

## 5. TODO (in this order)

### A. Views (`resources/views`) with Blade. No inline script/style. Use `asset('css/app.css')`, `asset('js/app.js')`.
- [ ] `layouts/site.blade.php`: public layout. Skip link, header with brand SVG + nav (Home, Articles, How it works, FAQ, Contact; Login/Register or Dashboard/Profile/Logout), flash (`status`, `error`), footer (team, course, group 9, system title, links, honest "demo" note). Meta `csrf-token` and `view-token` (`request()->attributes->get('view_token')`) in `<head>`. Nav links use `aria-current="page"`.
- [ ] `layouts/app.blade.php`: shell for dashboard + admin (sidebar with groups Greenhouse / Owner area, open alert count badge `#alert-count`, topbar with name, role label, logout).
- [ ] `public/home.blade.php`: hero (greenhouse cutaway SVG using `.gh-*` classes already in CSS), problem/solution, how it works summary, latest articles (`$articles`), personalised block (`$personal`), 3 FAQs, testimonials (`$testimonials`), call to action.
- [ ] `public/articles/index.blade.php` (filters by category + search, `simplePaginate`), `public/articles/show.blade.php` (image + alt, `bodyHtml()` with `{!! !!}`, like, share with `data-share`/`data-url`/`data-count-url`, comments, related).
- [ ] `public/faq.blade.php` (details/summary, first question power off), `public/contact.blade.php` (honeypot field named `website` inside `.hp`), `public/testimonials.blade.php` (label samples with `.chip-sample`, submission form for verified users).
- [ ] `public/docs/about|how-it-works|features|version-notes|screenshots.blade.php`. How it works must use the component names: Sensor Module, Actuator Control Module, Device API, Dashboard API and Authentication, Automation (Rules) Engine, Alert and Notification Service, Web Dashboard, MySQL Database. Version notes: honest (v0.1 initial build, 2026-11-03). Screenshots page handles the empty state (explain how to add images + `manifest.json` in `public/img/screenshots/`).
- [ ] `auth/login|register|verify-email|forgot-password|reset-password|profile.blade.php` (profile has details, password, preferences chart_range/temp_unit).
- [ ] `dashboard/index|history|equipment|alerts|targets.blade.php` (ids and data attributes expected by the JS: `#live[data-url][data-temp-unit]`, `#conn`, `#sim`, `#locked`, `[data-metric=key]` with `[data-v]`, `[data-u]`, `[data-chip]`, `[data-marker]`; `[data-equip=key]` with `[data-lamp]`, `[data-state]`, `[data-pending]`; `#alert-list`; history: `#history[data-url][data-first][data-range][data-temp-unit][data-labels]`, `#metric-tabs`, `#range-tabs`, `#chart`, `#chart-title`, `#stats`).
- [ ] `admin/analytics|users|faqs|testimonials|audit|errors.blade.php`, `admin/articles/index|form.blade.php`, `admin/messages/index|show.blade.php`. Analytics charts as SVG bars using `.ch-bar` classes (no JS needed; render server-side).
- [ ] `pagination/leaf.blade.php` (simple previous/next).
- [ ] `errors/404|403|419|429|500|503.blade.php` (plain-language message + way out).

### B. Images
- [ ] `public/img/logo.svg` (also inline brand SVG in layouts), favicon, three article SVGs named in section 3, all with meaningful alt text (alt is already in the seeder).
- [ ] Keep every image small. No stock photos of real people.

### C. Tests (PHPUnit, in `tests/Feature`)
- [ ] Public pages return 200. Guest redirected from `/dashboard`. Unapproved user gets 403. Staff cannot reach `/admin`.
- [ ] Device API: bad key 401; valid reading stored; command pulled then acked; pump blocked when tank low; emergency lock.
- [ ] Contact validation + honeypot. Registration hashes password.
- [ ] Alert open/resolve logic.

### D. Docs and delivery
- [ ] `README.md` for XAMPP + Laravel setup (see section 6), the device API contract with an example JSON, the simulator demo script, HTTPS self-signed certificate note, and the ESP32-S3 `HTTPClient` example (key is a placeholder, never a real key).
- [ ] Delete leftover skeleton files (`CLAUDE.md`, `AGENTS.md`, `resources/css`, `resources/js`, `vite.config.js`, `package.json` if unused).
- [ ] Deliver to the user as a zip (without `vendor/`, `.env`, `node_modules`).
- [ ] Optional: presentation outline (development process, technical architecture, key findings) using the exact rubric criterion names from WEB.md section 8.

### E. Questions still open for the user
Presentation date and due date; member role assignment for Web; confirm site name/tagline; confirm vent behaviour (open vs close at 30 °C); category wording; whether to add optional MFA.

---

## 6. How to run it (on the user's machine; I could not do this here)

```
composer install
copy .env.example .env          (cp on Mac/Linux)
php artisan key:generate
# create an empty MySQL database named smart_greenhouse in phpMyAdmin
php artisan migrate --seed
php artisan greenhouse:make-owner you@example.com "Your Name"   # asks for a password in the terminal
php artisan serve
php artisan greenhouse:simulate --scenario=hot      # separate terminal: demo data without hardware
php artisan greenhouse:device-key                   # real ESP32-S3: prints its key once
```

Verify list after first run: migrations pass, seeders pass, every route in `php artisan route:list` loads without a 500, register > verify (mail goes to `storage/logs/laravel.log` because `MAIL_MAILER=log`) > owner approves > dashboard shows simulated data > override equipment > emergency stop and unlock > admin analytics fill in. Fix whatever breaks. Test responsive layout at phone width.

### Device API contract (for firmware)
- `POST /api/device/readings`, header `X-Device-Key`, JSON body: `temperature_c, humidity_pct, soil_raw (0-4095), light_lux, water_distance_cm, gas_raw (0-4095), dht_ok, emergency_stop, firmware, outputs{pump,fans,humidifier,grow_lights,vent_open}`. Response `201` with `commands: [{id, equipment, action}]`.
- `POST /api/device/commands/{id}/ack` body `{applied: true|false, note?}`.
- Spec facts used: GPIO pins and rules come from `file.md`; the website only displays and requests overrides. Automation runs on the ESP32-S3 itself.

---

## 7. Rules to keep following

- Never invent testimonials, contact details, quotes, or statistics. Mark samples as samples.
- Never store passwords, Wi-Fi credentials, API keys or `.env` contents in any file.
- Use exact rubric criterion names from WEB.md section 8 in docs and presentation.
- Names and numbers must match `file.md` (30 °C, 5 s dry, 8 s pump run, 30 min wait, 2 s emergency hold, 20x4 LCD, GPIO map).
- Plain-language UI copy: sentence case, specific button labels, errors say what went wrong and how to fix it.
- Keep `php -l` clean on every PHP file; verify before claiming anything works.

## 8. Rubric coverage map (WEB.md section 8)

| Criterion | Where it lives |
|---|---|
| Customer Relations / User Interaction Features | contact form, FAQ, testimonials, comments, likes, share, on-page alerts |
| Content Quality & System Documentation | ContentSeeder articles, docs pages, version notes, screenshots page |
| Account Management System | Auth controllers, email verification, password reset, profile + preferences, RBAC gates, approval flow |
| Data Analytics / System Monitoring | `TrackPageView`, `PageView`, admin analytics, `ActivityLog` audit, `ErrorLog` |
| Design, UI/UX & Responsiveness | `public/css/app.css` |
| Problem Solving, Code Quality & Security | validation, hashed passwords, CSRF, CSP headers, rate limits, hashed device keys, no inline scripts |
| System Architecture & Database Design | MVC + services layer, REST-style Device and Dashboard APIs, migrations (relations with foreign keys) |
| User Experience (UX) & Navigation | layouts and nav (todo) |
| Performance & Optimization | content cache, selective columns, bucketed history query, indexes, self-hosted fonts, no framework JS |
| Functionality, Testing & Error Handling | tests + error pages (todo) |
| Additional: Framework Usage | Laravel routing, controllers, middleware, Eloquent, Blade, built-in auth pieces, gates, validation |

---

## 9. SMS alerts (new decision D-020, source: `SMS-ALERT.md`)

User decision 2026-11-03: alerts go out by **SMS**, using **Semaphore** (semaphore.co, Philippine gateway; about PHP 0.56 per 160-character segment; endpoint `https://api.semaphore.co/api/v4/messages`; sender name max 11 alphanumeric characters, approval up to 5 business days). Chosen over Twilio on cost. Scope: alerts, and possibly account verification (still open).

### Rules from the file
- **Never** store the Semaphore API key or any phone number in project files. Key goes in `.env` on the demo laptop only; phone numbers are entered by users in the website (Profile) and live in the database.
- Semaphore silently drops messages that start with "TEST". Use another prefix in demo tests.
- Sender names cannot be numeric or contain "SMS", "TEST" or network names. Proposed: `SmartGreen` or `NoraFarm` [confirm]. Apply early (5 business days).
- Wherever the web docs said "SMS/email gateway", say **SMS Gateway (Semaphore)**. FAQ answer about security and the "How it works" component list must match.

### Implementation plan (DONE, implemented and tested with a faked gateway)
1. `.env.example` keys (empty values): `SEMAPHORE_API_KEY=`, `SEMAPHORE_SENDER=`, `SMS_ALERTS_ENABLED=false`. Read through `config/services.php` (`semaphore`). No real values anywhere.
2. Migration: `users.phone` (nullable string), `users.sms_alerts` (boolean, default false), table `sms_logs` (alert_id nullable, user_id nullable, phone_hash or masked number, status, provider message id, error, created_at). No full numbers in logs.
3. `App\Services\SmsService`: `Http::asForm()->post(endpoint, [apikey, number, message, sendername])`. Never throw into the request: catch, log to `sms_logs`, return bool. Normalise Philippine numbers (09xx to 639xx). Reject messages starting with "TEST".
4. `AlertService`: when a **new** alert opens, send one SMS to approved users with `sms_alerts = true` (critical alerts always; warnings optional per user). Cooldown per alert code (for example 30 minutes) so a flapping sensor cannot spam and cost money. Also notify on emergency stop.
5. Profile page: phone number field + "Send me SMS alerts" checkbox + "Send a test message" button (message must not start with "TEST"). Phone numbers validated server side.
6. Admin: SMS log page (status, time, alert), shown next to the audit trail. Add `sms.*` actions to the audit log.
7. Simulator: must not send real SMS (guard: `SMS_ALERTS_ENABLED=false` or `is_simulator` device) so demos cost nothing.
8. Tests: fake `Http`, assert one SMS per new alert, none for resolved or repeated alerts, none when disabled.
9. Docs: update FAQ ("How will I be told about a problem?"), How it works, Features, Version notes, README (Semaphore setup steps without keys).

### Still open (user actions)
- Semaphore account (user creates it; never paste the key in chat or files).
- Sender Name application and name choice.
- Recipient number(s), for example Ms. Nora: user enters them in the Profile page after login.
- Does account verification also use SMS? Currently assumed yes in the file, but the site still uses Laravel email verification. Ask before building SMS verification (needs a code table, expiry, rate limit).
