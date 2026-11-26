{{-- Visual summary of the Web-to-IoT paths. Presentation attributes only (strict CSP: no inline styles). --}}
<svg viewBox="0 0 800 390" role="img" aria-labelledby="flow-title flow-desc" font-family="Instrument Sans, Segoe UI, system-ui, sans-serif">
    <title id="flow-title">How the ESP32-S3, Device API, MySQL, dashboard and SMS gateway communicate</title>
    <desc id="flow-desc">The ESP32-S3 controller posts telemetry to the Laravel Device API every 20 seconds and polls for commands every 15 seconds. The Device API stores readings in MySQL and triggers the Automation Engine, which queues commands. The Alert Service reads MySQL and sends throttled SMS to the Farm Owner through Semaphore. The web dashboard reads and writes through the Dashboard API. An NTP server synchronises the controller clock. If contact is lost for 45 seconds the controller runs its offline fail-safe.</desc>
    <defs>
        <marker id="flow-arrow" viewBox="0 0 10 10" refX="9" refY="5" markerWidth="7" markerHeight="7" orient="auto-start-reverse">
            <path d="M0 0L10 5L0 10z" fill="#1b4d3b"/>
        </marker>
    </defs>

    {{-- Field tier --}}
    <rect x="10" y="40" width="160" height="230" rx="12" fill="#dcebdd" stroke="#1b4d3b" stroke-width="1.5"/>
    <text x="90" y="64" text-anchor="middle" font-size="13" font-weight="700" fill="#10382b">FIELD TIER</text>
    <text x="90" y="90" text-anchor="middle" font-size="14" font-weight="700" fill="#13211a">ESP32-S3</text>
    <text x="90" y="108" text-anchor="middle" font-size="11" fill="#4f6358">N16R8 controller</text>
    <text x="90" y="138" text-anchor="middle" font-size="11" fill="#13211a">Sensor Module</text>
    <text x="90" y="156" text-anchor="middle" font-size="11" fill="#13211a">Actuator Control Module</text>
    <text x="90" y="174" text-anchor="middle" font-size="11" fill="#13211a">DS3231 RTC · 4-ch relay</text>
    <rect x="22" y="196" width="136" height="62" rx="8" fill="#f7ecd2" stroke="#c98a1b" stroke-dasharray="4 3"/>
    <text x="90" y="216" text-anchor="middle" font-size="11" font-weight="700" fill="#6b4500">45 s offline fail-safe</text>
    <text x="90" y="232" text-anchor="middle" font-size="10" fill="#6b4500">pump + mist OFF, exhaust ON,</text>
    <text x="90" y="246" text-anchor="middle" font-size="10" fill="#6b4500">grow lights on RTC schedule</text>

    {{-- Application tier --}}
    <rect x="300" y="30" width="180" height="110" rx="12" fill="#f8faf7" stroke="#1b4d3b" stroke-width="1.5"/>
    <text x="390" y="54" text-anchor="middle" font-size="13" font-weight="700" fill="#10382b">Device API</text>
    <text x="390" y="72" text-anchor="middle" font-size="11" fill="#4f6358">Laravel 13 · X-API-Key</text>
    <text x="390" y="96" text-anchor="middle" font-size="10" fill="#13211a">POST /telemetry</text>
    <text x="390" y="112" text-anchor="middle" font-size="10" fill="#13211a">GET /poll · POST /ack</text>
    <rect x="300" y="168" width="180" height="56" rx="12" fill="#f8faf7" stroke="#1b4d3b" stroke-width="1.5"/>
    <text x="390" y="192" text-anchor="middle" font-size="13" font-weight="700" fill="#10382b">Automation Engine</text>
    <text x="390" y="210" text-anchor="middle" font-size="10" fill="#4f6358">rules on every reading</text>
    <rect x="300" y="250" width="180" height="56" rx="12" fill="#f8faf7" stroke="#1b4d3b" stroke-width="1.5"/>
    <text x="390" y="274" text-anchor="middle" font-size="13" font-weight="700" fill="#10382b">Alert Service</text>
    <text x="390" y="292" text-anchor="middle" font-size="10" fill="#4f6358">breaches + 45 s silence</text>
    <rect x="300" y="334" width="180" height="46" rx="12" fill="#f8faf7" stroke="#1b4d3b" stroke-width="1.5"/>
    <text x="390" y="354" text-anchor="middle" font-size="13" font-weight="700" fill="#10382b">Semaphore SMS</text>
    <text x="390" y="370" text-anchor="middle" font-size="10" fill="#4f6358">Owner only · max 5 · every 5 min</text>

    {{-- Data + presentation tiers --}}
    <rect x="620" y="150" width="170" height="110" rx="12" fill="#f8faf7" stroke="#1b4d3b" stroke-width="1.5"/>
    <text x="705" y="176" text-anchor="middle" font-size="13" font-weight="700" fill="#10382b">MySQL</text>
    <text x="705" y="194" text-anchor="middle" font-size="11" fill="#4f6358">DATA TIER · 10 tables</text>
    <text x="705" y="220" text-anchor="middle" font-size="10" fill="#13211a">sensor_readings · target_ranges</text>
    <text x="705" y="236" text-anchor="middle" font-size="10" fill="#13211a">equipment_commands · alerts</text>
    <rect x="620" y="20" width="170" height="80" rx="12" fill="#f8faf7" stroke="#1b4d3b" stroke-width="1.5"/>
    <text x="705" y="46" text-anchor="middle" font-size="13" font-weight="700" fill="#10382b">Web Dashboard</text>
    <text x="705" y="64" text-anchor="middle" font-size="11" fill="#4f6358">Owner + Farm Staff</text>
    <text x="705" y="82" text-anchor="middle" font-size="10" fill="#13211a">via Dashboard API &amp; Auth</text>
    <rect x="10" y="310" width="160" height="56" rx="12" fill="#f8faf7" stroke="#1b4d3b" stroke-width="1.5"/>
    <text x="90" y="334" text-anchor="middle" font-size="13" font-weight="700" fill="#10382b">NTP server</text>
    <text x="90" y="352" text-anchor="middle" font-size="10" fill="#4f6358">RTC is the fallback</text>

    {{-- Arrows --}}
    <line x1="170" y1="76" x2="298" y2="76" stroke="#1b4d3b" stroke-width="2" marker-end="url(#flow-arrow)"/>
    <text x="234" y="68" text-anchor="middle" font-size="11" font-weight="700" fill="#10382b">telemetry</text>
    <text x="234" y="92" text-anchor="middle" font-size="11" fill="#4f6358">every 20 s</text>
    <line x1="170" y1="120" x2="298" y2="120" stroke="#1b4d3b" stroke-width="2" marker-start="url(#flow-arrow)" marker-end="url(#flow-arrow)"/>
    <text x="234" y="112" text-anchor="middle" font-size="11" font-weight="700" fill="#10382b">poll + ack</text>
    <text x="234" y="136" text-anchor="middle" font-size="11" fill="#4f6358">every 15 s</text>
    <line x1="390" y1="140" x2="390" y2="166" stroke="#1b4d3b" stroke-width="2" marker-end="url(#flow-arrow)"/>
    <line x1="480" y1="196" x2="618" y2="196" stroke="#1b4d3b" stroke-width="2" marker-start="url(#flow-arrow)" marker-end="url(#flow-arrow)"/>
    <line x1="480" y1="60" x2="618" y2="160" stroke="#1b4d3b" stroke-width="2" marker-start="url(#flow-arrow)" marker-end="url(#flow-arrow)"/>
    <line x1="480" y1="278" x2="618" y2="236" stroke="#1b4d3b" stroke-width="2" marker-start="url(#flow-arrow)" marker-end="url(#flow-arrow)"/>
    <line x1="390" y1="306" x2="390" y2="332" stroke="#1b4d3b" stroke-width="2" marker-end="url(#flow-arrow)"/>
    <line x1="705" y1="100" x2="705" y2="148" stroke="#1b4d3b" stroke-width="2" marker-start="url(#flow-arrow)" marker-end="url(#flow-arrow)"/>
    <line x1="90" y1="308" x2="90" y2="272" stroke="#1b4d3b" stroke-width="2" marker-end="url(#flow-arrow)"/>
</svg>
