<?php

/*
|--------------------------------------------------------------------------
| Project C.O.R.A. - Crop Observation & Responsive Automation / Smart Greenhouse settings
|--------------------------------------------------------------------------
| Values in 'rules' come from the Project C.O.R.A. system documentation.
| The site name and tagline can be overridden in .env
| (GREENHOUSE_SITE_NAME / GREENHOUSE_TAGLINE) without touching code.
*/

return [

    'name' => env('GREENHOUSE_SITE_NAME', 'Project C.O.R.A.'),
    'full_name' => 'Project C.O.R.A. – Crop Observation & Responsive Automation',
    'tagline' => env('GREENHOUSE_TAGLINE', 'Observe. Automate. Grow.'),

    // ---- Client (SAD Chapters 1-2) ----------------------------------------------------------------------
    'client' => 'Ms. Nora Babadilla',
    'client_full' => 'Ms. Nora Babadilla and her husband',
    'farm' => "Nora's Farm",
    'farm_location' => 'Barangay Bubuyan, Mataasnakahoy, Batangas, Philippines',
    'farm_profile' => [
        'Client / Farm Owners' => 'Ms. Nora Babadilla and her husband',
        'Farm name' => "Nora's Farm",
        'Location' => 'Barangay Bubuyan, Mataasnakahoy, Batangas, Philippines',
        'Farm scale' => 'Small, family-operated, single greenhouse',
        'Crops grown' => 'Lettuce (Lactuca sativa) and basil',
        'Growing medium' => 'Individual container cups of coconut coir/peat (non-hydroponic)',
        'Power supply' => 'Grid-connected electricity (not solar)',
        'Irrigation' => 'Timer-based: water storage tank, water pump and a distribution hose loop',
        'Shade' => 'Overhead retractable shade mesh cover',
    ],

    'institution' => 'Batangas State University – The National Engineering University (Lipa Campus)',
    'college' => 'College of Informatics and Computing Sciences',

    'system_title' => 'IoT-Based Smart Greenhouse Monitoring and Control System for Lettuce Farming',

    // ---- Academic metadata: 4-subject collaboration, Section BSIT-NT-3101, Group 7 ----------------------------
    'section' => 'BSIT-NT-3101',
    'group_number' => 7,
    'courses' => [
        ['code' => 'NTT 402', 'title' => 'Internet of Things (IoT)', 'instructor' => 'Rancel Q. Dela Cruz',
            'focus' => 'Physical greenhouse scale model, ESP32-S3-N16R8 controller, 5 sensor modules (6 parameters), 4-channel relay, servo mesh shade, DS3231 RTC and the 45-second offline fail-safe firmware.'],
        ['code' => 'IT 314', 'title' => 'Web Systems and Technologies', 'instructor' => 'Bryan Emmanuel B. Paz',
            'focus' => 'Full-stack Laravel 13 + MySQL web platform, live dashboard, role-based access (Owner and Farm Staff), Device REST API and Semaphore SMS integration.'],
        ['code' => 'IT 312', 'title' => 'Systems Integration and Architecture (SIA)', 'instructor' => 'Alexis Joyce L. Aban',
            'focus' => '4-Tier System Architecture, 8 core software/hardware modules and the 12-path Web-to-IoT integration design (HTTP REST, SQL command queue, internal rule engine, NTP and SMS).'],
        ['code' => 'IT 313', 'title' => 'System Analysis and Design (SAD)', 'instructor' => 'Allainer C. Reyes',
            'focus' => 'Full 5-chapter system proposal and capstone documentation: client discovery, IPO conceptual framework, Prototyping SDLC, Context and Level 1 DFDs, and the 10-table ERD.'],
    ],
    // Kept for older views/footers: a one-line summary of the collaboration.
    'course' => 'NTT 402 · IT 314 · IT 312 · IT 313 (4-Subject Collaboration)',
    'instructor' => 'Dela Cruz · Paz · Aban · Reyes',

    // Group 7 has exactly three members. Portraits are optional files in public/images/showcase/.
    'team' => [
        [
            'name' => 'Andrei G. Gutierrez', 'display' => 'Gutierrez, Andrei G.',
            'role' => 'Project Leader, Hardware (IoT) Lead, Handles Revisions', 'badge' => 'Project Leader',
            'age' => 22, 'address' => 'PV B, Mayuro, Rosario, Batangas',
            'focus' => 'Leads team schedule and revisions; builds and integrates the greenhouse scale model, sensors, actuators and ESP32-S3 firmware.',
            'portrait' => 'researcher-gutierrez.jpg',
        ],
        [
            'name' => 'Rowland R. Dimaculangan', 'display' => 'Dimaculangan, Rowland R.',
            'role' => 'Web Lead (Laravel backend, Device API, database, Semaphore SMS)', 'badge' => 'Web Lead',
            'age' => 21, 'address' => 'Mataasnakahoy / Lipa City, Batangas',
            'focus' => 'Develops the Laravel web application, Device REST API, MySQL database, role-based access and Semaphore SMS integration.',
            'portrait' => 'researcher-dimaculangan.jpg',
        ],
        [
            'name' => 'Junh Cevastian M. Fesarit', 'display' => 'Fesarit, Junh Cevastian M.',
            'role' => 'Documentation and Information Lead', 'badge' => 'Documentation Lead',
            'age' => 22, 'address' => '522 Int. B. Morada St., Poblacion Barangay 1, City of Lipa, Batangas',
            'focus' => 'Authors system documentation, gathers client and farm requirements, and curates technical and public content.',
            'portrait' => 'researcher-fesarit.jpg',
        ],
    ],

    // ---- Public showcase image slots: drop real files into public/images/showcase/ ------------------------------
    'showcase_dir' => 'images/showcase',

    // Diagram & Blueprint carousel order (keys of 'showcase').
    'blueprints' => ['ipo-framework', 'system-architecture', 'system-integration', 'dfd-level1', 'database-erd'],

    // Project Showcase carousel (below the hero). 'image' is a key of 'showcase', or null for the text slide.
    'carousel' => [
        ['title' => 'Project C.O.R.A.', 'kicker' => 'Mission & tagline', 'image' => null,
            'text' => '"Observe. Automate. Grow." A smart greenhouse that supports UN SDG 2: Zero Hunger by helping a small farm protect its harvest.'],
        ['title' => "Nora's Farm Greenhouse", 'kicker' => 'Client site', 'image' => 'noras-farm',
            'text' => 'Coconut coir cup setup, a grid-connected irrigation loop and an overhead retractable mesh cover in Brgy. Bubuyan, Mataasnakahoy, Batangas.'],
        ['title' => 'Hardware scale model', 'kicker' => 'NTT 402', 'image' => 'iot-prototype',
            'text' => 'ESP32-S3-N16R8 controller, 5 sensor modules (6 parameters), a 4-channel relay and a servo retractable mesh shade.'],
        ['title' => 'BSIT-NT-3101 Group 7', 'kicker' => '4-subject collaboration', 'image' => 'team-group7',
            'text' => 'One system across Internet of Things, Web Systems, Systems Integration and Architecture, and System Analysis and Design.'],
    ],
    'showcase' => [
        'noras-farm' => ['file' => 'noras-farm.jpg', 'caption' => "Figure 1: Nora's Farm Greenhouse & Coconut Coir Cup Setup (Brgy. Bubuyan, Mataasnakahoy, Batangas)", 'alt' => "Nora's Farm greenhouse with lettuce growing in individual coconut coir cups"],
        'iot-prototype' => ['file' => 'iot-prototype.jpg', 'caption' => 'Figure 2: Project C.O.R.A. Scale Greenhouse Model & ESP32-S3 Controller (NTT 402)', 'alt' => 'Scale greenhouse model with the ESP32-S3 controller, sensors and relay board'],
        'ipo-framework' => ['file' => 'ipo-framework.png', 'caption' => 'Figure 3: Input-Process-Output (IPO) Conceptual Framework (IT 313 – SAD)', 'alt' => 'Input-Process-Output conceptual framework diagram'],
        'system-architecture' => ['file' => 'system-architecture.png', 'caption' => 'Figure 4: Four-Tier System Architecture Diagram (IT 312 – SIA)', 'alt' => 'Four-tier system architecture diagram'],
        'system-integration' => ['file' => 'system-integration.png', 'caption' => 'Figure 5: 12-Path Web-to-IoT System Integration & DFD Diagram (IT 312 / IT 313)', 'alt' => '12-path Web-to-IoT integration and data flow diagram'],
        'dfd-level1' => ['file' => 'dfd-level1.png', 'caption' => 'Context & Level 1 Data Flow Diagram (IT 313 – SAD)', 'alt' => 'Context diagram and Level 1 data flow diagram'],
        'database-erd' => ['file' => 'database-erd.png', 'caption' => '10-Table Entity Relationship Diagram (IT 313 – SAD)', 'alt' => 'Entity relationship diagram of the 10 core tables'],
        'client-nora' => ['file' => 'client-nora.jpg', 'popout_file' => 'client-nora-bg.png', 'caption' => "Ms. Nora Babadilla, Farm Owner, Nora's Farm", 'alt' => "Portrait of Ms. Nora Babadilla of Nora's Farm"],
        'team-group7' => ['file' => 'team-group7.jpg', 'caption' => 'Figure 6: BSIT-NT-3101 Group 7 Researchers & Developers', 'alt' => 'Group 7 researchers and developers'],
    ],

    'force_https' => (bool) env('GREENHOUSE_FORCE_HTTPS', false),

    // The controller posts readings often; if nothing arrives for this long the dashboard says "offline".
    'device_offline_after_seconds' => 45,

    // A dashboard command that the controller has not collected within this time is dropped.
    'command_ttl_seconds' => 120,

    // Automation rules that run on the ESP32-S3 (file.md section 9). The website only displays them.
    // Pump and humidifier "Time of ON" are not here: they are target_ranges.time_on_seconds (Admin-adjustable).
    'rules' => [
        'temp_high_c' => 30,
        'soil_dry_hold_seconds' => 5,
        'pump_auto_wait_minutes' => 30,
        'estop_hold_seconds' => 2,
    ],

    // Equipment the dashboard can control (keys match the Actuator Control Module).
    'equipment' => [
        'water_pump' => ['label' => 'Water pump', 'on' => 'Running', 'off' => 'Stopped', 'verb_on' => 'Start pump', 'verb_off' => 'Stop pump'],
        'ventilation_fans' => ['label' => 'Ventilation fans (3× 12 V: 2 intake, 1 exhaust)', 'on' => 'Running', 'off' => 'Stopped', 'verb_on' => 'Start fans', 'verb_off' => 'Stop fans'],
        'humidifier' => ['label' => 'Misting humidifier', 'on' => 'On', 'off' => 'Off', 'verb_on' => 'Turn misting on', 'verb_off' => 'Turn misting off'],
        'grow_lights' => ['label' => 'Grow lights (blue/white)', 'on' => 'On', 'off' => 'Off', 'verb_on' => 'Turn lights on', 'verb_off' => 'Turn lights off'],
        'mesh_cover' => ['label' => 'Retractable mesh cover', 'on' => 'Open', 'off' => 'Closed', 'verb_on' => 'Open mesh cover', 'verb_off' => 'Close mesh cover'],
    ],

    // Display scale for the range strips on the dashboard (not alert limits).
    'scales' => [
        'temperature_c' => ['min' => 0, 'max' => 45, 'log' => false],
        'humidity_pct' => ['min' => 0, 'max' => 100, 'log' => false],
        'soil_raw' => ['min' => 0, 'max' => 4095, 'log' => false],
        'light_lux' => ['min' => 0, 'max' => 50000, 'log' => true],
        'water_distance_cm' => ['min' => 0, 'max' => 40, 'log' => false],
        'gas_raw' => ['min' => 0, 'max' => 4095, 'log' => false],
    ],
];
