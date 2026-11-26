<?php $__env->startSection('title', 'How it works'); ?>
<?php $__env->startSection('description', 'How the sensors, controller, website and database of the smart greenhouse work together.'); ?>

<?php $__env->startSection('content'); ?>
<div class="container section">
    <div class="page-head">
        <h1>How it works</h1>
        <p class="lede">The greenhouse runs its own rules on the controller. The website watches, records and lets approved people override.</p>
    </div>

    <nav class="cluster mb-2" aria-label="On this page">
        <a class="btn btn-sm" href="#parts">The parts</a>
        <a class="btn btn-sm" href="#hardware">Hardware and rules</a>
        <a class="btn btn-sm" href="#architecture">4-tier architecture</a>
        <a class="btn btn-sm" href="#integration">12-path integration</a>
        <a class="btn btn-sm" href="#database">Database (ERD)</a>
        <a class="btn btn-sm" href="#api">Device API</a>
    </nav>

    <div class="grid grid-2" id="parts">
        <div>
            <h2>The parts</h2>
            <div class="layers mt-2">
                <div class="layer"><h3>Sensor Module</h3><p>DHT22 (temperature, humidity), capacitive soil-moisture sensor, MAX44009 (light), HC-SR04P (water-tank level), MQ-135 (air quality) and a DS3231 clock.</p></div>
                <div class="layer"><h3>Actuator Control Module</h3><p>Relays for the water pump, the three ventilation fans (2 intake, 1 exhaust), the misting humidifier and the grow lights, plus a servo for the retractable mesh cover. A 20×4 LCD and seven buttons give local control.</p></div>
                <div class="layer"><h3>Automation (Rules) Engine</h3><p>Runs on the ESP32-S3, so the greenhouse keeps working when the website or Wi-Fi is down.</p></div>
                <div class="layer"><h3>Device API</h3><p>The controller sends readings to the website and collects override commands with a secret device key.</p></div>
                <div class="layer"><h3>Dashboard API and Authentication</h3><p>Serves live data and history to signed-in, approved users and checks their role.</p></div>
                <div class="layer"><h3>Alert and Notification Service</h3><p>Opens an alert when a reading leaves its range and closes it when it recovers. Alerts show on the dashboard, and the Farm Owner also gets a text message through the SMS Gateway (Semaphore), repeated at most the Owner-set limit (default 5) per problem.</p></div>
                <div class="layer"><h3>Web Dashboard</h3><p>Live readings, history charts, alerts, equipment control and target ranges.</p></div>
                <div class="layer"><h3>MySQL Database</h3><p>Stores readings, equipment history, alerts, accounts, content and logs.</p></div>
            </div>
        </div>
        <div>
            <h2>What happens each cycle</h2>
            <ol class="steps mt-2">
                <li><div><strong>The controller reads its sensors.</strong><br><span class="muted">And checks its rules against the readings.</span></div></li>
                <li><div><strong>It switches equipment.</strong><br><span class="muted">For example the pump, the fans or the lights.</span></div></li>
                <li><div><strong>It sends a report to the website.</strong><br><span class="muted">Readings and the on/off state of each device.</span></div></li>
                <li><div><strong>The website saves it and checks for alerts.</strong><br><span class="muted">Dashboards update by themselves every few seconds.</span></div></li>
                <li><div><strong>The reply carries any override.</strong><br><span class="muted">A staff member's command is picked up on the next report, then confirmed back.</span></div></li>
            </ol>

            <h2 class="mt-4">Automatic rules</h2>
            <div class="table-wrap mt-2">
                <table class="data">
                    <thead><tr><th>When</th><th>The greenhouse</th></tr></thead>
                    <tbody>
                        <tr><td>Soil stays dry for <?php echo e(config('greenhouse.rules.soil_dry_hold_seconds')); ?> seconds</td><td>Runs the pump for the Admin-set Time of ON (<?php echo e(app(\App\Services\EquipmentService::class)->timeOnSeconds('water_pump')); ?> seconds by default), then waits <?php echo e(config('greenhouse.rules.pump_auto_wait_minutes')); ?> minutes before watering again</td></tr>
                        <tr><td>Water tank is low</td><td>Shows a warning and blocks the pump</td></tr>
                        <tr><td>It is dark</td><td>Turns the grow lights on, and off again when light returns</td></tr>
                        <tr><td>Air quality spikes</td><td>Warns and starts all three fans</td></tr>
                        <tr><td>Air temperature reaches <?php echo e(config('greenhouse.rules.temp_high_c')); ?> °C</td><td>Closes the retractable mesh cover and turns the misting humidifier on (up to its Time of ON)</td></tr>
                        <tr><td>Emergency stop is pressed</td><td>Stops the pump, fans, humidifier and lights and closes the mesh cover. Hold the button about <?php echo e(config('greenhouse.rules.estop_hold_seconds')); ?> seconds to unlock</td></tr>
                    </tbody>
                </table>
            </div>
            <p class="hint mt-1">These limits are starting points. Owners can adjust the target ranges on the dashboard.</p>
        </div>
    </div>

    <section class="mt-4" id="hardware">
        <h2>Hardware, sensors and actuator rules</h2>
        <div class="mt-2"><?php echo $__env->make('partials.showcase.hardware', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?></div>
        <h3 class="mt-4">Control rules</h3>
        <div class="mt-2"><?php echo $__env->make('partials.showcase.control-rules', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?></div>
    </section>

    <section class="mt-4">
        <h2>If the power or the network goes off</h2>
        <p class="maxw-m mt-1">If only the network or the farm server is unreachable, the controller keeps running. After <strong>45 seconds</strong> without contact it applies the offline fail-safe: pump and misting humidifier OFF, exhaust fan ON, grow lights on the DS3231 RTC schedule. The dashboard also shows the controller as offline after 45 seconds, and the Owner is texted. If the greenhouse itself loses power, everything it controls stops until power returns; the clock keeps time with its backup battery, and saved history is not lost. The farm server PC sits behind a UPS.</p>
    </section>

    <section class="mt-4" id="architecture">
        <h2>Four-tier system architecture</h2>
        <div class="grid grid-2 mt-2">
            <?php echo $__env->make('partials.showcase.four-tier', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
            <?php echo $__env->make('partials.showcase.figure', ['key' => 'system-architecture'], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
        </div>
    </section>

    <section class="mt-4" id="integration">
        <h2>12-path Web-to-IoT integration</h2>
        <p class="maxw-m mt-1">How the controller, the Laravel server, the database, the dashboard, the clock and the SMS gateway talk to each other. Telemetry goes up every 20 seconds, commands come down every 15 seconds.</p>
        <div class="card mt-2"><?php echo $__env->make('partials.showcase.integration-flow', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?></div>
        <div class="mt-2"><?php echo $__env->make('partials.showcase.integration-paths', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?></div>
        <div class="grid grid-2 mt-3">
            <?php echo $__env->make('partials.showcase.figure', ['key' => 'system-integration'], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
            <?php echo $__env->make('partials.showcase.figure', ['key' => 'ipo-framework'], array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
        </div>
    </section>

    <section class="mt-4" id="database">
        <h2>Database: 10-table ERD</h2>
        <div class="mt-2"><?php echo $__env->make('partials.showcase.erd', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?></div>
    </section>

    <section class="mt-4" id="api">
        <h2>For developers: the Device API</h2>
        <p class="maxw-m mt-1">The controller authenticates with its secret key in the <code>X-API-Key</code> header (only a SHA-256 hash is stored on the server). Calls are rate limited.</p>
        <div class="table-wrap mt-2">
            <table class="data">
                <thead><tr><th>Endpoint</th><th>Interval</th><th>Purpose</th></tr></thead>
                <tbody>
                    <tr><td><code>POST /api/v1/device/telemetry</code></td><td>every 20 s</td><td>Send the sensor readings.</td></tr>
                    <tr><td><code>GET /api/v1/device/poll</code></td><td>every 15 s</td><td>Fetch target ranges, the emergency lock and pending commands.</td></tr>
                    <tr><td><code>POST /api/v1/device/ack</code></td><td>after each change</td><td>Confirm an actuator's new state and its source.</td></tr>
                </tbody>
            </table>
        </div>
        <pre class="pre mt-2">POST /api/v1/device/telemetry
X-API-Key: &lt;device key&gt;
Content-Type: application/json

{ "temperature_c": 27.4, "humidity_pct": 66.0, "soil_raw": 1650,
  "light_lux": 5200, "water_distance_cm": 8.5, "gas_raw": 910,
  "dht_ok": true, "firmware": "1.0.0" }

200 { "status": "ok", "reading_id": 4821 }

GET /api/v1/device/poll
200 { "emergency_locked": false,
      "target_ranges": { "...": { "min_value": 20, "max_value": 25, "time_on_seconds": 0 } },
      "commands": [ { "command_id": 12, "equipment_key": "water_pump", "action": "ON" } ] }

POST /api/v1/device/ack
{ "command_id": 12, "equipment_key": "water_pump", "is_on": true, "source": "manual" }
200 { "status": "acknowledged" }</pre>
        <p class="hint mt-1">The acknowledgement <code>source</code> is one of <code>auto</code>, <code>manual</code>, <code>fallback</code> or <code>emergency</code>. The older <code>/api/device/*</code> routes (with <code>X-Device-Key</code>) remain for compatibility.</p>
    </section>
</div>
<?php $__env->stopSection(); ?>

<?php echo $__env->make('layouts.site', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?><?php /**PATH C:\Users\Drey\Desktop\greenhouse-web-batch1-3\greenhouse-web\resources\views/public/docs/how-it-works.blade.php ENDPATH**/ ?>