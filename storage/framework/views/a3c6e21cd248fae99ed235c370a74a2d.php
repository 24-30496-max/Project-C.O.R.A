
<div class="stat-grid">
    <div class="stat"><div class="n">20 s</div><div class="l">Telemetry interval</div></div>
    <div class="stat"><div class="n">15 s</div><div class="l">Command polling</div></div>
    <div class="stat"><div class="n">45 s</div><div class="l">Offline fail-safe</div></div>
    <div class="stat"><div class="n">60 s</div><div class="l">Minimum relay hold</div></div>
    <div class="stat"><div class="n">1 °C / 5 %</div><div class="l">Temp / humidity hysteresis</div></div>
</div>
<div class="layers mt-3">
    <div class="layer"><h3>Time of ON</h3><p>The Owner sets how long the water pump (default 120 seconds) and the misting humidifier (default 180 seconds) stay on per cycle, on the Target ranges page.</p></div>
    <div class="layer"><h3>Hysteresis: 1 °C and 5 %</h3><p>A temperature or humidity rule only releases once the reading has moved 1 °C or 5 % back past its limit, so equipment does not flick on and off at the boundary.</p></div>
    <div class="layer"><h3>60-second minimum relay hold</h3><p>Once a relay switches, it stays in that state for at least 60 seconds, which protects the pump, fans and humidifier from rapid cycling.</p></div>
    <div class="layer"><h3>Low-water pump interlock</h3><p>If the ultrasonic sensor reports the tank is low, the pump is blocked, whether the request comes from the automatic rule, a button or the dashboard.</p></div>
    <div class="layer"><h3>45-second offline fail-safe</h3><p>If Wi-Fi or server contact is lost for 45 seconds, the ESP32-S3 turns the water pump and misting humidifier OFF, turns the exhaust fan ON to prevent heat build-up, and runs the LED grow lights on the fixed DS3231 RTC schedule. Normal control resumes when contact returns.</p></div>
    <div class="layer"><h3>Owner-only SMS alerts</h3><p>Semaphore SMS goes to Ms. Nora Babadilla only, within 1 minute of a critical breach or controller silence. Default: at most 5 messages per issue, 5 minutes apart, both adjustable by the Owner.</p></div>
</div>
<?php /**PATH C:\Users\Drey\Desktop\greenhouse-web-batch1-3\greenhouse-web\resources\views/partials/showcase/control-rules.blade.php ENDPATH**/ ?>