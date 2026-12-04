# Project C.O.R.A. UI Inspection Report

> Scope: `routes/web.php`, `resources/views/public/`, `resources/views/admin/`, private dashboard views, and `public/` CSS/JS assets.
>
> Secrets from `.env` and configuration files are intentionally omitted. Any secret value should be represented as `<REDACTED>`.

## 1. Stack & File Tree

### CSS/JS setup

- No Vite or Tailwind detected.
  - No `package.json`
  - No `vite.config.js` or `vite.config.ts`
  - No `resources/css/` or `resources/js/`
- Hand-written assets:
  - `public/css/app.css` — shared public, dashboard, admin, form, table, and responsive styles
  - `public/js/app.js` — shared UI behavior
  - `public/js/home.js` — public homepage interactions
  - `public/js/dashboard.js` — live dashboard polling and ECharts widgets
  - `public/js/history.js` — history chart rendering
  - `public/js/admin-analytics.js` — admin analytics charts
  - `public/js/vendor/echarts.min.js` — Apache ECharts vendor bundle
- `public/css/home.css` exists in the asset tree but the inspected layouts load `app.css` as the main stylesheet.

### Fonts

Google Fonts are loaded by both layouts:

- Bricolage Grotesque
- Instrument Sans
- JetBrains Mono

Local fallbacks/assets:

```text
public/fonts/bricolage.woff2
public/fonts/newsreader.woff2
public/fonts/newsreader-italic.woff2
```

### Public Blade views

```text
resources/views/public/home.blade.php
resources/views/public/faq.blade.php
resources/views/public/contact.blade.php
resources/views/public/testimonials.blade.php
resources/views/public/testimonial-card.blade.php

resources/views/public/articles/index.blade.php
resources/views/public/articles/card.blade.php
resources/views/public/articles/show.blade.php

resources/views/public/docs/about.blade.php
resources/views/public/docs/features.blade.php
resources/views/public/docs/how-it-works.blade.php
resources/views/public/docs/screenshots.blade.php
resources/views/public/docs/version-notes.blade.php
```

Public layout/components:

```text
resources/views/layouts/site.blade.php
resources/views/partials/logo.blade.php
resources/views/partials/flash.blade.php
resources/views/partials/greenhouse-art.blade.php
resources/views/partials/home/*.blade.php
resources/views/partials/showcase/*.blade.php
resources/views/partials/field.blade.php
```

### Private greenhouse dashboard views

```text
resources/views/dashboard/index.blade.php
resources/views/dashboard/history.blade.php
resources/views/dashboard/alerts.blade.php
resources/views/dashboard/equipment.blade.php
resources/views/dashboard/targets.blade.php
resources/views/dashboard/_status.blade.php
```

### Owner/Admin views

```text
resources/views/admin/analytics.blade.php
resources/views/admin/users.blade.php
resources/views/admin/articles/index.blade.php
resources/views/admin/articles/form.blade.php
resources/views/admin/faqs.blade.php
resources/views/admin/testimonials.blade.php
resources/views/admin/messages/index.blade.php
resources/views/admin/messages/show.blade.php
resources/views/admin/audit.blade.php
resources/views/admin/errors.blade.php
resources/views/admin/sms.blade.php
resources/views/admin/_faq-fields.blade.php
```

Private/Admin layout:

```text
resources/views/layouts/app.blade.php
```

### Relevant routes from `routes/web.php`

Public routes include:

```text
/                         home
/articles                 articles.index
/articles/{article}       articles.show
/faq                      faq
/contact                  contact
/testimonials             testimonials
/about                    about
/how-it-works             how
/features                 features
/version-notes            versions
/screenshots              screenshots
```

Authenticated account routes include:

```text
/profile                  profile
/profile/password         profile.password
/profile/preferences      profile.preferences
/profile/sms              profile.sms
/logout                   logout
```

Private greenhouse dashboard routes use `/dashboard`:

```text
GET  /dashboard                         dashboard
GET  /dashboard/api/latest              dashboard.api.latest
GET  /dashboard/api/history              dashboard.api.history
GET  /dashboard/history                 dashboard.history
GET  /dashboard/export                  dashboard.export
GET  /dashboard/alerts                  dashboard.alerts
POST /dashboard/alerts/{alert}/acknowledge dashboard.alerts.acknowledge
GET  /dashboard/equipment               dashboard.equipment
POST /dashboard/equipment/emergency-stop dashboard.equipment.stop
POST /dashboard/equipment/emergency-release dashboard.equipment.release
POST /dashboard/equipment/{equipment}   dashboard.equipment.toggle
GET  /dashboard/targets                 dashboard.targets
PUT  /dashboard/targets                 dashboard.targets.update
```

Owner/Admin routes use `/admin`:

```text
GET    /admin                           admin.analytics
GET    /admin/users                     admin.users
PATCH  /admin/users/{user}              admin.users.update
GET    /admin/articles                  admin.articles.index
GET    /admin/articles/create           admin.articles.create
POST   /admin/articles                  admin.articles.store
GET    /admin/articles/{article}/edit   admin.articles.edit
PUT/PATCH /admin/articles/{article}     admin.articles.update
DELETE /admin/articles/{article}        admin.articles.destroy
GET    /admin/faqs                      admin.faqs
POST   /admin/faqs                      admin.faqs.store
PUT    /admin/faqs/{faq}                admin.faqs.update
DELETE /admin/faqs/{faq}                admin.faqs.destroy
GET    /admin/testimonials              admin.testimonials
POST   /admin/testimonials              admin.testimonials.store
PATCH  /admin/testimonials/{testimonial} admin.testimonials.update
DELETE /admin/testimonials/{testimonial} admin.testimonials.destroy
GET    /admin/messages                  admin.messages
GET    /admin/messages/{message}        admin.messages.show
PATCH  /admin/messages/{message}        admin.messages.update
GET    /admin/audit                     admin.audit
GET    /admin/errors                    admin.errors
GET    /admin/sms                       admin.sms
```

---

## 2. Public Dashboard Visual System

The public-facing dashboard/site is primarily `resources/views/public/home.blade.php`, using `resources/views/layouts/site.blade.php` and `public/css/app.css`.

### Color variables

Defined in `public/css/app.css`:

```css
--green-950: #0a271e;
--green-900: #0e3326;
--green-800: #134232;
--green-700: #1a5a41;
--green-600: #1c7a50;
--green-500: #23955f;
--green-100: #dcefe3;
--green-50:  #eef7f1;
--sprout:    #c5e06e;

--stone-0:   #ffffff;
--stone-50:  #f6f5f1;
--stone-100: #efede6;
--stone-200: #e2dfd5;
--stone-300: #cdc9bc;
--stone-400: #a29d8f;

--slate-900: #172328;
--slate-700: #34444b;
--slate-600: #4b5a60;
--slate-500: #5f6d72;

--ok:        #13804f;
--ok-bg:     #dcf1e4;
--ok-ink:    #0c5434;
--ok-line:   #a9d9bb;

--warn:      #b56d00;
--warn-bg:   #fcefd3;
--warn-ink:  #6b4100;
--warn-line: #ebcd8c;

--crit:      #b3262f;
--crit-bg:   #fbe2e1;
--crit-ink:  #7a1720;
--crit-line: #eab2b0;

--water: #8cc3cf;
--soil:  #5c4b3a;
```

Role aliases:

```css
--bg:          var(--stone-50);
--surface:     var(--stone-0);
--surface-2:   var(--stone-100);
--line:        var(--stone-200);
--line-strong: var(--stone-300);
--ink:         var(--slate-900);
--mute:        var(--slate-600);
--brand:       var(--green-800);
--action:      var(--green-600);
--action-hover: var(--green-700);
```

### Typography

```css
--font-display: "Bricolage Grotesque", "Bricolage", "Segoe UI", system-ui, sans-serif;
--font-ui:      "Instrument Sans", "Segoe UI", system-ui, -apple-system, sans-serif;
--font-read:    "Newsreader", Georgia, "Times New Roman", serif;
--font-data:    "JetBrains Mono", ui-monospace, "Cascadia Mono", Consolas, monospace;
```

Usage:

- Bricolage Grotesque: headings, branding, display text
- Instrument Sans: body, navigation, and controls
- JetBrains Mono: telemetry, chart labels, and numeric data
- Newsreader: editorial/read-oriented typography

### Shape, spacing, and shadows

```css
--radius-sm:   6px;
--radius:      10px;
--radius-lg:   16px;
--radius-pill: 999px;

--shadow-1: 0 1px 2px rgba(23, 35, 40, 0.06);
--shadow-2: 0 2px 4px rgba(23, 35, 40, 0.04),
            0 8px 20px -8px rgba(14, 51, 38, 0.18);
--shadow-3: 0 18px 40px -12px rgba(14, 51, 38, 0.32);
```

Common cards use:

- White surface
- `1px solid var(--line)`
- `border-radius: var(--radius-lg)` — 16px
- `var(--shadow-1)` on standard cards
- `var(--shadow-2)` on interactive article-card hover

### Grid/layout system

```css
.container {
  width: min(100% - 2.5rem, 74rem);
  margin-inline: auto;
}

.grid {
  display: grid;
  gap: 1.25rem;
}

.grid-2 {
  grid-template-columns: repeat(auto-fit, minmax(min(100%, 20rem), 1fr));
}

.grid-3 {
  grid-template-columns: repeat(auto-fit, minmax(min(100%, 16rem), 1fr));
}

.grid-4 {
  grid-template-columns: repeat(auto-fit, minmax(min(100%, 13rem), 1fr));
}
```

Other patterns:

- `.split`: 5fr / 7fr desktop split, one column below 52rem
- `.section`: responsive vertical padding
- `.cluster`: wrapping flex row for buttons/tags
- `.stack`: vertical rhythm helper
- Sticky, translucent, blurred public header
- Mobile navigation becomes a full-width drawer below 66rem
- Maximum content width: `74rem`
- Header height: `4.25rem`

### Public navigation and dashboard links

`resources/views/layouts/site.blade.php` includes:

- Home
- Articles
- How it works
- FAQ
- Testimonials
- Contact
- Authenticated users:
  - Dashboard → `route('dashboard')`, gated by `@can('use-dashboard')`
  - Profile
  - Sign out
- Guests:
  - Sign in
  - Create account

The homepage also includes:

```blade
@can('use-dashboard')
    <a href="{{ route('dashboard') }}">Open the dashboard</a>
@endcan
```

The public layout does not directly link to `admin.analytics`; Owner/Admin links appear in the private sidebar in `resources/views/layouts/app.blade.php`.

### Homepage sections/widgets

`resources/views/public/home.blade.php` renders:

1. **Hero**
   - Tagline from `config('greenhouse.tagline')`
   - “See how it works” → `route('how')`
   - Guest “Create an account” → `route('register')`
   - Authorized “Open the dashboard” → `route('dashboard')`
   - Readings every 20 seconds
   - Commands every 15 seconds
   - Offline fail-safe after 45 seconds
   - Greenhouse artwork via `partials.greenhouse-art`

2. **Homepage sub-navigation**
   - `partials.home.subnav`

3. **Showcase carousel**
   - `partials.home.showcase-carousel`

4. **Flash messages**
   - `partials.flash`

5. **Personalized welcome panel**
   - Shown when `$personal` has recent or suggested articles
   - `$personal['recent']`
   - `$personal['suggested']`
   - Article title, reading time, and category

6. **System overview / SDG 2 mission**
   - Config values:
     - `greenhouse.full_name`
     - `greenhouse.tagline`
     - `greenhouse.system_title`
   - Five statistics:
     - 6 live readings from 5 sensors
     - 5 actuator groups
     - 20-second sensor update
     - 15-second equipment response
     - 45-second automatic safety shutoff
   - SDG 2 explanation
   - Four system layers:
     - It senses
     - It decides
     - It acts
     - It reports

7. **Interactive 3D hardware twin**
   - Sketchfab iframe
   - Orbit, pan, and zoom interaction hints

8. **Web-to-IoT integration**
   - 20-second telemetry interval
   - 15-second command polling
   - 45-second offline fail-safe
   - `partials.home.snapshot`
   - Automation stepper
   - Blueprint/diagram viewer
   - Fail-safe explanation

9. **Hardware: sensors and actuators**
   - `partials.home.hardware-cards`
   - Full rules → `route('how')#hardware`

10. **Researchers and academic collaboration**
    - Institution, college, section, and group from config
    - Course collaboration cards
    - Researcher cards

11. **FAQ preview**
    - `partials.home.faq-accordion`
    - All questions → `route('faq')`

12. **Latest articles**
    - `$articles`
    - `public.articles.card`
    - All articles → `route('articles.index')`

13. **Testimonials**
    - `$testimonials`
    - Sample testimonials are suppressed when real testimonials exist
    - More → `route('testimonials')`

14. **Call to action**
    - Guest account creation
    - Contact link → `route('contact')`

---

## 3. Private/Admin Dashboard Controls & Data

All private pages use `resources/views/layouts/app.blade.php`.

### Private sidebar

Greenhouse group:

| Control | Route |
|---|---|
| Live readings | `dashboard` |
| History | `dashboard.history` |
| Alerts | `dashboard.alerts` |
| Equipment | `dashboard.equipment` |
| Target ranges | `dashboard.targets` |

Owner/Admin group:

| Control | Route |
|---|---|
| Analytics | `admin.analytics` |
| Users | `admin.users` |
| Articles | `admin.articles.index` |
| FAQ | `admin.faqs` |
| Testimonials | `admin.testimonials` |
| Messages | `admin.messages` |
| Audit trail | `admin.audit` |
| SMS log | `admin.sms` |
| Error log | `admin.errors` |

Sidebar badge data:

- Open alerts: `Alert::open()->count()`
- New contact messages: `ContactMessage::where('status', 'new')->count()`
- Unapproved users: `User::where('is_approved', false)->count()`
- Pending testimonials: `Testimonial::where('status', 'pending')->count()`

### A. Live readings

View:

```text
resources/views/dashboard/index.blade.php
```

Routes/API:

- Page: `GET /dashboard` → `dashboard`
- Polling endpoint: `GET /dashboard/api/latest` → `dashboard.api.latest`

Blade variables:

```text
$unit
$snapshot
$snapshot['device']
$snapshot['metrics']
$snapshot['alerts']
$snapshot['equipment']
$m
$a
$e
$dev
```

Controls/widgets:

- Connection status banner
- Active alert list
- Sensor metric cards
- In-range, out-of-range, and critical status chips
- Arc gauges for `temperature_c` and `humidity_pct`
- Sparklines for `soil_raw` and `light_lux`
- Tank chart for `water_distance_cm`
- Bullet chart for `gas_raw`
- Target range labels
- Calibration notes
- Equipment state cards
- Link to Equipment page

Initial JSON:

```blade
data-initial-metrics="{{ json_encode($snapshot['metrics']) }}"
```

Metric fields read:

```text
key
label
value
unit
status
status_text
min
max
scale.min
scale.max
scale.log
calibrated
```

Device fields:

```text
exists
online
is_simulator
age_seconds
emergency_locked
```

Equipment fields:

```text
key
label
is_on
state
pending
```

Alert fields:

```text
severity
message
detail
```

`dashboard.js` polls every 5 seconds and updates metrics, equipment, alerts, connection state, and the alert badge.

### B. History

View:

```text
resources/views/dashboard/history.blade.php
```

Routes:

- Page: `dashboard.history`
- Data API: `dashboard.api.history`
- CSV export: `dashboard.export` with `days=1` or `days=7`

Blade variables:

```text
$metrics
$m
$defaultRange
$unit
$first
$labels
```

Controls:

- Sensor selector buttons from `$metrics`
- Period selector buttons:
  - 6 hours
  - 24 hours
  - 7 days
- SVG history chart
- Green target-range band
- Lowest, average, and highest stat cards
- Last 24 hours CSV export
- Last 7 days CSV export

JavaScript query parameters:

```text
metric
range
```

Expected API response:

```text
points[]
points[].t
points[].v
target.min
target.max
stats.min
stats.avg
stats.max
```

### C. Alerts

View:

```text
resources/views/dashboard/alerts.blade.php
```

Routes:

- Page: `dashboard.alerts`
- Acknowledge: `dashboard.alerts.acknowledge`

Blade variables:

```text
$open
$a
$history
$a->severity
$a->message
$a->detail
$a->opened_at
$a->acknowledged_at
$a->acknowledger
$a->resolved_at
```

Controls:

- Active alert rows
- Acknowledge button for unacknowledged alerts
- Resolved-alert table
- Pagination through `$history->links()`

Acknowledgement submission:

```http
POST /dashboard/alerts/{alert}/acknowledge
```

Payload:

```text
_csrf token
```

### D. Equipment

View:

```text
resources/views/dashboard/equipment.blade.php
```

Routes:

- Page: `dashboard.equipment`
- Toggle equipment: `dashboard.equipment.toggle`
- Emergency stop: `dashboard.equipment.stop`
- Emergency release: `dashboard.equipment.release`

Blade variables:

```text
$snapshot
$snapshot['device']
$snapshot['equipment']
$e
$dev
$canSend
$locked
$events
$ev
$commands
$c
```

#### Equipment toggle

Each equipment card displays:

- Label
- Current on/off lamp
- Current state
- Last change time
- Source of change
- Pending-controller confirmation state
- Toggle button

Form route:

```blade
route('dashboard.equipment.toggle', ['equipment' => $e['key']])
```

Submitted fields:

```text
on = 0 or 1
_csrf token
```

Equipment fields read:

```text
key
label
is_on
state
verb_on
verb_off
changed_at
source
pending
```

#### Emergency stop

Form route:

```blade
route('dashboard.equipment.stop')
```

Control:

- Stop everything

Client confirmation:

```text
Stop all greenhouse equipment now?
```

#### Emergency release

Owner/Admin-only form:

```blade
route('dashboard.equipment.release')
```

Control:

- Unlock emergency stop

Client confirmation:

```text
Only unlock after the cause is fixed. Unlock the emergency stop?
```

#### Recent changes table

Reads:

```text
$ev->created_at
$ev->equipment->label
$ev->equipment->key
$ev->is_on
$ev->user?->name
$ev->source
```

#### Recent commands table

Reads:

```text
$c->created_at
$c->equipment?->label
$c->equipment?->key
$c->action
$c->requester?->name
$c->status
```

Displayed statuses include:

```text
pending
delivered
applied → Done
rejected
expired
```

### E. Target ranges

View:

```text
resources/views/dashboard/targets.blade.php
```

Routes:

- Page: `dashboard.targets`
- Update: `dashboard.targets.update`

Blade variables:

```text
$ranges
$r
$latestReading
$reading
$totalCount
$calibratedCount
$isCalibrated
$isDhtFault
$liveVal
$formattedLive
$invertedHints
$errors
```

Owner/Admin fields for each metric:

```text
ranges[<metric>][min]
ranges[<metric>][max]
ranges[<metric>][time_on_seconds]
ranges[<metric>][max_alert_repeats]
ranges[<metric>][calibrated]
```

Controls:

- Minimum numeric input
- Maximum numeric input
- Time of ON in seconds
- Maximum SMS alerts
- Calibrated checkbox
- Save target ranges button

Form:

```http
PUT /dashboard/targets
```

Submitted hidden fields:

```text
_csrf token
_method = PUT
```

Range fields read:

```text
metric
label
unit
min_value
max_value
time_on_seconds
max_alert_repeats
is_calibrated
note
```

Special hints:

```text
soil_raw → Higher = Drier
water_distance_cm → Larger = Lower Tank
```

Latest telemetry bindings:

```text
$reading->recorded_at
$reading->temperature_c
$reading->humidity_pct
$reading->soil_raw
$reading->light_lux
$reading->water_distance_cm
$reading->gas_raw
$reading->dht_ok
```

Farm Staff users see a read-only table instead of the editable form.

---

## 4. Owner/Admin Content Controls

### Analytics

View:

```text
resources/views/admin/analytics.blade.php
```

Route:

```text
admin.analytics
```

Displays:

- Summary statistics:
  - `$summary['views_today']`
  - `$summary['views_7d']`
  - `$summary['visitors_7d']`
  - `$summary['avg_seconds']`
  - `$summary['members']`
  - `$summary['pending_users']`
  - `$summary['new_messages']`
  - `$summary['errors_7d']`
- Last 14 days chart:
  - `$series`
  - `$d['label']`
  - `$d['views']`
  - `$d['visitors']`
- Most visited pages:
  - `$topPages`
  - `$p->path`
  - `$p->views`
  - `$p->avg_seconds`
- Device chart:
  - `$devices`
  - `$d->device_type`
  - `$d->views`
- Article performance:
  - `$articles`
  - `$a->title`
  - `$a->page_views_count`
  - `$a->likes_count`
  - `$a->comments_count`
  - `$a->shares_count`

Charts are rendered by `public/js/admin-analytics.js`.

### Users

View:

```text
resources/views/admin/users.blade.php
```

Routes:

- List: `admin.users`
- Update: `admin.users.update`

Controls per user:

- Role selector
- Approved checkbox
- Save button

Variables:

```text
$users
$u->id
$u->name
$u->email
$u->role
$u->is_approved
$u->hasVerifiedEmail
$u->last_login_at
```

Submitted fields:

```text
role
is_approved
```

### Articles

Views:

```text
resources/views/admin/articles/index.blade.php
resources/views/admin/articles/form.blade.php
```

Routes:

```text
admin.articles.index
admin.articles.create
admin.articles.store
admin.articles.edit
admin.articles.update
admin.articles.destroy
```

Article fields:

```text
title
summary
body
category
reading_minutes
is_published
```

Controls:

- New article
- Edit
- Delete
- Publish checkbox
- Save article
- Public article preview link

Variables:

```text
$articles
$a->title
$a->category
$a->is_published
$a->published_at
$article
$article->title
$article->summary
$article->body
$article->category
$article->reading_minutes
$article->is_published
```

### FAQ

Views:

```text
resources/views/admin/faqs.blade.php
resources/views/admin/_faq-fields.blade.php
```

Routes:

```text
admin.faqs.store
admin.faqs.update
admin.faqs.destroy
```

Controls:

- Add question
- Question input
- Answer textarea
- Sort order
- Published checkbox
- Save
- Delete question

Fields:

```text
question
answer
sort_order
is_published
```

Variables:

```text
$faqs
$faq->id
$faq->question
$faq->answer
$faq->sort_order
$faq->is_published
```

### Testimonials

View:

```text
resources/views/admin/testimonials.blade.php
```

Routes:

```text
admin.testimonials.store
admin.testimonials.update
admin.testimonials.destroy
```

Controls:

- Approve
- Reject
- Delete
- Add real testimonial
- Publish testimonial
- Consent checkbox

Variables:

```text
$testimonials
$t->author_name
$t->author_email
$t->author_role
$t->body
$t->consent_given
$t->is_sample
$t->name
$t->role_title
$t->status
$t->user_id
```

Submitted fields include:

```text
status
body
consent_given
```

### Messages

Views:

```text
resources/views/admin/messages/index.blade.php
resources/views/admin/messages/show.blade.php
```

Routes:

```text
admin.messages
admin.messages.show
admin.messages.update
```

List fields:

```text
$m->name
$m->email
$m->subject
$m->type
$m->status
$m->created_at
```

Detail fields:

```text
$message->name
$message->email
$message->subject
$message->type
$message->message
$message->status
$message->created_at
```

Controls:

- Open message
- Mark as replied
- Mark as new

Submitted field:

```text
status
```

### Audit trail

View:

```text
resources/views/admin/audit.blade.php
```

Route:

```text
admin.audit
```

Table fields:

```text
$logs
$log->user
$log->action
$log->description
$log->created_at
```

Pagination:

```blade
$logs->links()
```

### Error log

View:

```text
resources/views/admin/errors.blade.php
```

Route:

```text
admin.errors
```

Table fields:

```text
$errorLogs
$e->created_at
$e->exception
$e->message
$e->file
$e->line
$e->method
$e->url
```

### SMS log

View:

```text
resources/views/admin/sms.blade.php
```

Route:

```text
admin.sms
```

Displays:

```text
$enabled
$recipients
$logs
$l->alert_code
$l->kind
$l->number_masked
$l->status
$l->error
$l->user
$l->created_at
```

No submission controls are present.

---

## 5. Secret Redaction

Do not include values from `.env`, API keys, passwords, tokens, credentials, or provider secrets in the Figma/design documentation. Represent them as:

```text
<REDACTED>
```

The Blade templates reference `config('greenhouse.*')` values for project/system metadata. These are not necessarily secrets, but any sensitive underlying configuration value must still be replaced with `<REDACTED>`.
