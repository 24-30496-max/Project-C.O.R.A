# Leaf Loop: Smart Greenhouse Website

**IoT-Based Smart Greenhouse Monitoring and Control System for Lettuce Farming**
IT 314 Web Systems and Technologies · Group 9 · BSIT - NT - 3101 · Instructor: Paz, Bryan Emmanuel B.
Team: Andrei G. Gutierrez (leader), Rowland R. Dimaculangan, Christian Alvin S. Espuerta, Junh Cevastian M. Fesarit.

A Laravel website that is two things in one project:

1. A **public SDG 2 (Zero Hunger) site**: articles, FAQ, contact form, testimonials, system documentation, accounts.
2. A **private greenhouse dashboard** for approved staff: live readings, history charts, alerts (with SMS), equipment override, target ranges, plus an Owner/Admin area with analytics, audit trail, error log and content management.

The greenhouse's automation runs on the ESP32-S3 itself. The website displays, records, alerts and lets staff override.

---

## 1. Requirements (your laptop)

- **PHP 8.3 or newer** (Laravel 13 needs it). Check with `php -v`. If your XAMPP has an older PHP, install a newer XAMPP.
- **Composer 2** and **MySQL** (XAMPP's MySQL is fine).
- PHP extensions: `mbstring`, `openssl`, `pdo_mysql`, `fileinfo`, `curl`, `zip`, `xml`, `ctype`, `tokenizer` (all on by default in XAMPP).

## 2. First-time setup

```bash
composer install
copy .env.example .env            # macOS/Linux: cp .env.example .env
php artisan key:generate
```

In phpMyAdmin create an empty database named `smart_greenhouse` (utf8mb4). If your MySQL root has a password, put it in `.env` as `DB_PASSWORD`.

```bash
php artisan migrate --seed
php artisan greenhouse:make-owner you@example.com "Your Name"   # asks for a password in the terminal
php artisan serve
```

Open <http://127.0.0.1:8000>. Sign in with the owner account.

In another terminal keep the scheduler running while the system is live (it raises a **"no data from controller"** alert and SMS if the ESP32 goes silent for over 60 seconds):

```bash
php artisan schedule:work
```

Email (verification, password reset) is written to `storage/logs/laravel.log` while `MAIL_MAILER=log`. Open the log and copy the link to verify an account.

### New members
Anyone can register. They start as **Farm Staff, not approved**. Sign in as the owner, open **Owner/Admin > Users**, and tick *Approved* to give dashboard access.

## 3. Demo without hardware

In a second terminal:

```bash
php artisan greenhouse:simulate                      # normal day
php artisan greenhouse:simulate --scenario=hot       # triggers TEMP HIGH, shade closes, humidifier on
php artisan greenhouse:simulate --scenario=dry       # soil dry for 5 s, pump runs 8 s, then 30 min wait
php artisan greenhouse:simulate --scenario=gas       # gas spike, fans start
php artisan greenhouse:simulate --scenario=lowtank   # tank low alert, pump blocked
php artisan greenhouse:simulate --hour=2             # night: grow lights come on
```

The simulator uses the same code path as the real Device API, follows the rules in the system specification, and obeys dashboard overrides and the emergency stop. The dashboard labels its data **Demo data**. It never sends SMS.

Suggested live demo: open **Live readings**, run `--scenario=hot`, watch the alert appear, press **Stop everything** on **Equipment**, then unlock as the owner.

## 4. Connecting the real ESP32-S3

Register the controller (prints its secret key once; only a hash is stored):

```bash
php artisan greenhouse:device-key
```

Put the key in the firmware (never commit it). The controller `POST`s a JSON report to `http://<laptop-ip>:8000/api/device/readings` (or your XAMPP address) with the header `X-Device-Key`. Plain HTTP on the farm Wi-Fi is deliberate (design decision D-009); only the browser-facing site uses HTTPS. If you use `php artisan serve` for the device, start it with `php artisan serve --host=0.0.0.0` so the ESP32 can reach it.

```cpp
// Arduino sketch outline (ESP32-S3). Fill in your own values in a private file.
#include <WiFi.h>
#include <HTTPClient.h>
#include <ArduinoJson.h>

const char* SERVER  = "http://192.168.0.10:8000";    // your laptop's address
const char* DEV_KEY = "PASTE_DEVICE_KEY_HERE";        // from greenhouse:device-key

void sendReport() {
  JsonDocument doc;
  doc["temperature_c"] = temperatureC;  doc["humidity_pct"] = humidity;
  doc["soil_raw"] = soilRaw;            doc["light_lux"] = lux;
  doc["water_distance_cm"] = tankCm;    doc["gas_raw"] = gasRaw;
  doc["dht_ok"] = dhtOk;                doc["emergency_stop"] = estopLocked;
  JsonObject out = doc["outputs"].to<JsonObject>();
  out["pump"] = pumpOn; out["fans"] = fansOn; out["humidifier"] = humOn;
  out["grow_lights"] = lightsOn; out["vent_open"] = ventOpen;

  String body; serializeJson(doc, body);
  HTTPClient http;
  http.begin(String(SERVER) + "/api/device/readings");
  http.addHeader("Content-Type", "application/json");
  http.addHeader("X-Device-Key", DEV_KEY);
  if (http.POST(body) == 201) {
    JsonDocument reply; deserializeJson(reply, http.getString());
    for (JsonObject cmd : reply["commands"].as<JsonArray>()) {
      bool applied = applyCommand(cmd["equipment"], cmd["action"]);   // your code; respects the tank-low block
      HTTPClient ack;
      ack.begin(String(SERVER) + "/api/device/commands/" + String((int)cmd["id"]) + "/ack");
      ack.addHeader("Content-Type", "application/json");
      ack.addHeader("X-Device-Key", DEV_KEY);
      ack.POST(applied ? "{\"applied\":true}" : "{\"applied\":false}");
      ack.end();
    }
  }
  http.end();
}
```

Report every 20 seconds. The dashboard shows the controller as offline after 45 seconds of silence. Command actions are `on`, `off`, `emergency_stop` and `emergency_release`; equipment names are `pump`, `fans`, `humidifier`, `grow_lights`, `vent`.

**Endpoints**

| Method and path | Purpose |
|---|---|
| `GET /api/device/ping` | Connectivity and key check |
| `POST /api/device/readings` | Send readings and output states; reply lists pending commands |
| `POST /api/device/commands/{id}/ack` | Confirm a command was applied (`applied: true/false`) |

Limits: 30 requests per minute per key. Value ranges are validated (for example `soil_raw` 0 to 4095).

## 5. SMS alerts (Semaphore)

SMS alerts use the Philippine gateway **Semaphore** (decision D-020). Nothing is sent until you set it up, and **keys never go into project files**:

1. Create a Semaphore account and apply for a **Sender Name** (alphanumeric, up to 11 characters, approval takes up to 5 business days). It cannot be numeric or contain "SMS", "TEST" or a network name.
2. Add to your **private `.env`** only:
   ```
   SMS_ALERTS_ENABLED=true
   SEMAPHORE_API_KEY=your-key-here
   SEMAPHORE_SENDER=YourSenderName
   ```
3. Each person opens **Profile > SMS alerts**, saves their mobile number and ticks *Send me SMS alerts*, then presses *Send a test message*. Numbers are stored in the database, never in files.
4. The owner checks **SMS log** in the admin menu.

Rules built in: one SMS per new alert, up to `max_alert_repeats` (default 5) per alert, at least `SMS_REPEAT_MINUTES` apart, only to the approved, opted-in Owner, never from the simulator, and full numbers are never logged. Semaphore silently drops messages that start with "TEST", so the site never sends those.

## 6. HTTPS for the website

The rubric asks for HTTPS. For the demo use XAMPP's Apache with its self-signed certificate:

1. Point an Apache virtual host (port 443, `SSLEngine on`) at this project's **`public`** folder.
2. In `.env` set `APP_URL=https://localhost` and `GREENHOUSE_FORCE_HTTPS=true`. The browser shows a certificate warning for a self-signed certificate; accept it for this site.
3. HTTP requests to the website then redirect to HTTPS. The device API (`/api/...`) is not redirected.

## 7. Tests

```bash
php artisan test
```

The suite uses an in-memory SQLite database and covers public pages, access control and roles, accounts, the contact form, the Device API, alerts (including a silent controller), emergency stop, the history endpoint, and SMS (with the gateway faked, so no messages are sent).

## 8. Where things are

| Path | What |
|---|---|
| `routes/web.php`, `routes/api.php` | Website routes and Device API |
| `app/Http/Controllers` | Public, `Auth`, `Dashboard`, `Admin`, `Api` controllers |
| `app/Services` | Business logic: `AlertService`, `EquipmentService`, `DeviceGateway`, `ReadingIngestor`, `SmsService`, `DashboardData` |
| `app/Http/Middleware` | Device key, HTTPS redirect, security headers, page-view tracking |
| `app/Console/Commands` | `greenhouse:make-owner`, `greenhouse:device-key`, `greenhouse:simulate` |
| `config/greenhouse.php` | Site name, team, rule values from the specification |
| `resources/views` | Blade templates (`layouts`, `public`, `auth`, `dashboard`, `admin`, `errors`) |
| `public/css`, `public/js`, `public/fonts`, `public/img` | Stylesheet, scripts, self-hosted fonts, SVG images |
| `database/migrations`, `database/seeders` | Schema and starting content |

**Screenshots page:** save PNGs into `public/img/screenshots/` and describe them in `manifest.json` there (see the page for the format).

## 9. Security notes

Passwords are hashed (bcrypt). CSRF protection is on for every form. Validation runs server-side on every input. Queries use Eloquent or bound parameters, and the only dynamic SQL value (the history metric) is checked against a fixed list first. A strict Content-Security-Policy is sent, so views contain **no inline scripts or styles**; keep it that way when editing. Login and API requests are rate limited. IP addresses are stored only as keyed hashes. Device keys are stored only as SHA-256 hashes. The emergency stop on the website is a software stop; use a latching physical switch for a real power cut-off.

## 10. Known limits

- Thresholds are starting points. Calibrate the soil, light, water and air-quality limits for your greenhouse and tick *Calibrated* on **Target ranges**. Change the matching values in the firmware too, because the controller runs its own rules.
- The MQ-135 shows general air-quality change, not CO₂.
- Optional multi-factor sign-in is not built.
- Account verification uses email (written to the log in the demo). Moving verification to SMS is an open decision.
