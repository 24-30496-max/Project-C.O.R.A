
<div class="layers">
    <div class="layer"><h3>1. Presentation Tier: Web Dashboard</h3><p>Responsive HTML, CSS and JavaScript served by Apache to the Farm Owner's and Farm Staff's browsers on the farm network.</p></div>
    <div class="layer"><h3>2. Application Tier: Farm Server PC (UPS protected)</h3><p>XAMPP stack running PHP 8.x and Laravel 13. Hosts the Device API, the Automation (Rules) Engine, the Dashboard API and Authentication, and the Alert and Notification Service.</p></div>
    <div class="layer"><h3>3. Data Tier: MySQL Database</h3><p>One relational database with 10 tables: <code>users</code>, <code>devices</code>, <code>sensor_readings</code>, <code>target_ranges</code>, <code>equipment</code>, <code>equipment_commands</code>, <code>equipment_events</code>, <code>alerts</code>, <code>sms_logs</code>, <code>activity_logs</code>.</p></div>
    <div class="layer"><h3>4. Field Tier: Greenhouse Hardware</h3><p>The ESP32-S3-WROOM-1 N16R8 controller runs two firmware modules (Sensor Module and Actuator Control Module), backed by a DS3231 RTC and a 4-channel 5 V relay board.</p></div>
</div>
<?php /**PATH C:\Users\Drey\Desktop\greenhouse-web-batch1-3\greenhouse-web\resources\views/partials/showcase/four-tier.blade.php ENDPATH**/ ?>