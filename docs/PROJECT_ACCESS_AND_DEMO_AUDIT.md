# Project C.O.R.A. — Access, Routes, Actuator Control & Layout Audit

## 1. Current Auth & Role Setup

### `users` Table Columns
Combined from `0001_01_01_000000_create_users_table.php`, `2026_11_03_000001_add_greenhouse_fields_to_users_table.php`, and `2026_11_04_000001_add_sms_alerts.php`:

| Column | Type / Modifiers | Notes |
| --- | --- | --- |
| `id` | `id()` (bigint unsigned PK) | |
| `name` | `string` | |
| `email` | `string`, `unique` | |
| `phone` | `string(15)`, `nullable` | Normalized `639XXXXXXXXX` mobile number |
| `sms_alerts` | `boolean`, default `false` | Owner SMS alert opt-in |
| `email_verified_at` | `timestamp`, `nullable` | Used by `MustVerifyEmail` |
| `password` | `string` | Cast `'hashed'` on `User` model |
| `role` | `string(16)`, default `'staff'`, indexed | `'owner'` (`User::ROLE_OWNER`) or `'staff'` (`User::ROLE_STAFF`) |
| `is_approved` | `boolean`, default `false` | Must be `true` for dashboard access |
| `preferences` | `json`, `nullable` | Cast `'array'` (e.g. `temp_unit`, `chart_range`) |
| `last_login_at` | `timestamp`, `nullable` | |
| `remember_token` | `rememberToken()` | |
| `created_at` / `updated_at` | `timestamps()` | |

### Role & Access Flags (`app/Models/User.php`, `app/Providers/AppServiceProvider.php`)
- `User` implements `MustVerifyEmail`.
- `$fillable = ['name', 'email', 'password', 'preferences']` (`role` and `is_approved` are intentionally excluded from mass assignment).
- Role constants: `User::ROLE_OWNER = 'owner'` (`Owner/Admin`) and `User::ROLE_STAFF = 'staff'` (`Farm Staff`).
- `User::canUseDashboard()` returns `$this->is_approved && in_array($this->role, [self::ROLE_OWNER, self::ROLE_STAFF], true)`.
- Authorization gates in `AppServiceProvider::boot()`:
  - `use-dashboard`: `$user->canUseDashboard()`
  - `administer`: `$user->canUseDashboard() && $user->isOwner()`

### Registration Flow (`app/Http/Controllers/Auth/RegisterController.php`)
1. `GET /register` renders `auth.register`.
2. `POST /register` (throttled via `throttle:auth`) validates `name`, `email`, `password` (`Password::min(8)->letters()->numbers()`), and `terms` (`accepted`).
3. Creates the `User` with DB defaults (`role = 'staff'`, `is_approved = false`).
4. Records `ActivityLog` (`auth.register`), calls `$user->sendEmailVerificationNotification()`, logs the user in, regenerates the session, and redirects to `verification.notice` (`/email/verify`).
5. Even after email verification, the user cannot access `/dashboard/*` until an Owner/Admin sets `is_approved = true`.

### Pending Approvals Query & Owner UI
- **Sidebar badge count** (`resources/views/layouts/app.blade.php`):
  - Queries `\App\Models\User::where('is_approved', false)->count()` when `auth()->user()->isOwner()`.
  - Displayed as a `<span class="badge">` next to the **Users** link in the `Owner/Admin` sidebar group.
- **Users management list** (`app/Http/Controllers/Admin/UserController.php` & `resources/views/admin/users.blade.php`):
  - `Admin\UserController::index()` queries `User::orderBy('is_approved')->orderBy('name')->simplePaginate(20)` so unapproved (`is_approved = 0`) accounts appear at the top.
  - `PATCH /admin/users/{user}` (`admin.users.update`) validates `role` (`owner` | `staff`) and `is_approved` (`boolean`), prevents an Owner/Admin from removing their own `owner` role or `is_approved` status, saves the changes, and logs `user.update`.

---

## 2. Public vs. Authenticated Routes (`routes/web.php`)

### Public Visitor Routes (No Auth Middleware)
- `GET /` (`home`) — Homepage (`HomeController@index`)
- `GET /snapshot.json` (`home.snapshot`, `throttle:track`) — Public live snapshot JSON (`HomeController@snapshotJson`)
- `GET /about` (`about`), `GET /how-it-works` (`how`), `GET /features` (`features`), `GET /version-notes` (`versions`), `GET /screenshots` (`screenshots`) (`DocsController`)
- `GET /articles` (`articles.index`), `GET /articles/{article}` (`articles.show`), `POST /articles/{article}/share` (`articles.share`, `throttle:interact`) (`ArticleController`)
- `GET /faq` (`faq`) (`FaqController@index`)
- `GET /contact` (`contact`), `POST /contact` (`contact.store`, `throttle:contact`) (`ContactController`)
- `GET /testimonials` (`testimonials`) (`TestimonialController@index`)
- `POST /track/duration` (`track.duration`, `throttle:track`) (`TrackController@duration`)

### Guest Auth Routes (`middleware('guest')`)
- `GET /register`, `POST /register` (`throttle:auth`)
- `GET /login`, `POST /login` (`throttle:auth`)
- `GET /forgot-password`, `POST /forgot-password` (`throttle:auth`), `GET /reset-password/{token}`, `POST /reset-password` (`throttle:auth`)

### Authenticated Account Routes (`middleware('auth')`)
- `POST /logout` (`logout`)
- `GET /email/verify` (`verification.notice`), `GET /email/verify/{id}/{hash}` (`verification.verify`, `signed`), `POST /email/verification-notification` (`verification.send`, `throttle:auth`)
- `GET /profile` (`profile`), `PUT /profile` (`profile.update`), `PUT /profile/password` (`profile.password`), `PUT /profile/preferences` (`profile.preferences`), `PUT /profile/sms` (`profile.sms`), `POST /profile/sms/test` (`profile.sms.test`, `verified` + `throttle:3,10`)

### Comments, Likes & Testimonials (`middleware(['auth', 'verified', 'throttle:interact'])`)
- `POST /articles/{article}/like` (`articles.like`)
- `POST /articles/{article}/comments` (`articles.comment`)
- `POST /testimonials` (`testimonials.store`)

### Staff & Owner Dashboard (`middleware(['auth', 'verified', 'can:use-dashboard'])`, prefix `/dashboard`)
- `GET /dashboard` (`dashboard`) — Live readings
- `GET /dashboard/api/latest` (`dashboard.api.latest`) — Polling JSON snapshot
- `GET /dashboard/api/history` (`dashboard.api.history`) — Chart series JSON
- `GET /dashboard/history` (`dashboard.history`), `GET /dashboard/export` (`dashboard.export`)
- `GET /dashboard/alerts` (`dashboard.alerts`), `POST /dashboard/alerts/{alert}/acknowledge` (`dashboard.alerts.acknowledge`)
- `GET /dashboard/equipment` (`dashboard.equipment`), `POST /dashboard/equipment/{equipment}` (`dashboard.equipment.toggle`), `POST /dashboard/equipment/emergency-stop` (`dashboard.equipment.stop`)
- `POST /dashboard/equipment/emergency-release` (`dashboard.equipment.release`) — additionally gated by `can:administer`
- `GET /dashboard/targets` (`dashboard.targets`)
- `PUT /dashboard/targets` (`dashboard.targets.update`) — additionally gated by `can:administer`

### Owner/Admin Controls (`middleware(['auth', 'verified', 'can:administer'])`, prefix `/admin`, name prefix `admin.`)
- `GET /admin` (`admin.analytics`)
- `GET /admin/users` (`admin.users`), `PATCH /admin/users/{user}` (`admin.users.update`)
- `Route::resource('articles', Admin\ArticleController::class)->except('show')` (`admin.articles.*`)
- `GET /admin/faqs` (`admin.faqs`), `POST /admin/faqs`, `PUT /admin/faqs/{faq}`, `DELETE /admin/faqs/{faq}`
- `GET /admin/testimonials` (`admin.testimonials`), `POST /admin/testimonials`, `PATCH /admin/testimonials/{testimonial}`, `DELETE /admin/testimonials/{testimonial}`
- `GET /admin/messages` (`admin.messages`), `GET /admin/messages/{message}` (`admin.messages.show`), `PATCH /admin/messages/{message}`
- `GET /admin/audit` (`admin.audit`), `GET /admin/errors` (`admin.errors`), `GET /admin/sms` (`admin.sms`)

---

## 3. Actuator Override Mechanism

### Frontend to `equipment_commands`
1. **UI (`resources/views/dashboard/equipment.blade.php`)**:
   - Computes `$canSend = $dev['exists'] && $dev['online'] && ! $dev['emergency_locked']`.
   - Each equipment card submits `POST /dashboard/equipment/{equipment}` (`dashboard.equipment.toggle`) with hidden `on` (`0` or `1`). Buttons are `@disabled(! $canSend)`.
   - **Stop everything** submits `POST /dashboard/equipment/emergency-stop` (disabled if `!exists`, `!online`, or `emergency_locked`).
   - **Unlock emergency stop** submits `POST /dashboard/equipment/emergency-release` (visible only to `@can('administer')` when `$locked` is true).
2. **Controller & Service (`app/Http/Controllers/Dashboard/EquipmentController.php`, `app/Services/EquipmentService.php`)**:
   - `EquipmentController::toggle()` validates `on` (`required|boolean`) and calls `EquipmentService::request($user, $equipment, $on)`.
   - `EquipmentService::usableDevice()` throws `CommandRejected` if:
     - No `Device::current()` exists,
     - `! $device->isOnline()` (offline after `config('greenhouse.device_offline_after_seconds')`, 45 s), or
     - `$device->emergency_locked` is `true`.
   - **Low-water interlock**: If `$equipment->key === 'water_pump'` and `$on === true` while an open `TANK_LOW` alert exists (`Alert::open()->where('code', 'TANK_LOW')->exists()`), `EquipmentService::request()` throws `CommandRejected`.
   - Any existing `pending` commands for the same `device_id` and `equipment_id` are marked `expired` (`note: 'Replaced by a newer command'`).
   - Inserts a new `EquipmentCommand` row (`status` defaults to `'pending'`, `action` = `'ON'` or `'OFF'`, `requested_by = $user->id`) and records `equipment.command` in `ActivityLog`.

### `GET /api/v1/device/poll` & Acknowledgement (`routes/api.php`, `DeviceV1Controller.php`, `DeviceGateway.php`)
1. `GET /api/v1/device/poll` is protected by `['auth.device', 'throttle:device']` (30 req/min keyed by `X-API-Key` SHA-256 hash).
2. `DeviceV1Controller::poll()` returns JSON with `emergency_locked`, `target_ranges` (mapped by `TargetRange::pollKey()`), and `commands` from `DeviceGateway::pullV1($device)`.
3. `DeviceGateway::collect($device)`:
   - Expires any `pending` commands older than `config('greenhouse.command_ttl_seconds')` (`120` s) to `status = 'expired'`.
   - Fetches remaining `pending` commands ordered by `id`, updates them to `status = 'delivered'` with `delivered_at = now()`, and returns `{command_id, equipment_key, action}` (`ON` | `OFF` | `EMERGENCY_STOP` | `EMERGENCY_RELEASE`).
4. `POST /api/v1/device/ack` calls `DeviceGateway::acknowledgeV1()`:
   - Marks the matching `command_id` as `status = 'completed'` (`applied_at = now()`).
   - Handles `emergency_stop` (`devices.emergency_locked = true`, turns all equipment `false` with source `'emergency'`), `emergency_release` (`devices.emergency_locked = false`), or records the equipment state + `EquipmentEvent` via `EquipmentService::recordState()`.

---

## 4. Nav Bar & Layout Files

- **Public / Main Site Header & Navigation**: `resources/views/layouts/site.blade.php`
  - Main `<nav class="site-nav" id="site-nav" aria-label="Main">` (lines 31–49) contains public links (`Home`, `Articles`, `How it works`, `FAQ`, `Testimonials`, `Contact`), `@auth` links (`Dashboard`, `Profile`, `Sign out`), and `@else` links (`Sign in`, `Create account`).
- **Dashboard Layout & Sidebar Navigation**: `resources/views/layouts/app.blade.php`
  - `<aside class="sidebar">` contains `<nav class="sidebar-nav" id="site-nav" aria-label="Dashboard">` (lines 39–66) with the `Greenhouse` and `Owner/Admin` link groups, plus `<div class="topbar">` (lines 70–77) and `@include('partials.flash')` (line 78) above `@yield('content')`.
- **Dashboard Status & Simulator Banners**: `resources/views/dashboard/_status.blade.php`
  - Renders `#conn` (controller online/offline), `#sim` (simulator/demo data banner), and `#locked` (emergency stop banner). Included by `resources/views/dashboard/index.blade.php` (line 31) and `resources/views/dashboard/equipment.blade.php` (line 15).
