@extends('layouts.site')
@section('title', 'About')
@section('description', 'About Project C.O.R.A. – Crop Observation & Responsive Automation, the IoT-based smart greenhouse for lettuce farming at Nora\'s Farm, and the student team that built it.')

@section('content')
<div class="container section">
    <div class="page-head">
        <h1>About {{ config('greenhouse.name') }}</h1>
        <p class="lede">{{ config('greenhouse.full_name') }}. {{ config('greenhouse.system_title') }}. <em>{{ config('greenhouse.tagline') }}</em></p>
    </div>

    <div class="grid grid-2">
        <div class="stack prose">
            <h2>What it is</h2>
            <p>Project C.O.R.A. (Crop Observation &amp; Responsive Automation) is a small greenhouse monitoring and control system for lettuce that watches itself. An ESP32-S3 controller reads sensors for air temperature, humidity, soil moisture in coconut coir/peat cups, light, water-tank level and air quality. It switches a water pump, three ventilation fans (2 intake, 1 exhaust), a misting humidifier, grow lights and a retractable mesh cover by simple rules, and it reports everything to this website.</p>
            <h2>Who it is for</h2>
            <p>{{ config('greenhouse.client') }} runs {{ config('greenhouse.farm') }}, a small family-operated greenhouse farm in {{ config('greenhouse.farm_location') }}. It grows lettuce and basil in individual cups of coconut coir/peat, on grid power, with a timer-based irrigation setup. Long rainy spells and heat stress have cost the farm whole production cycles, and a fixed timer cannot react to them. C.O.R.A. adds responsive automation on top of that setup.</p>
            <h2>Why it exists</h2>
            <p>The project supports <strong>SDG 2: Zero Hunger</strong>. Small growers lose crops to problems that are easy to prevent when you can see them early: dry soil, heat, an empty tank. A system that measures and responds helps a small farm produce food more reliably with less water and less guesswork.</p>
            <p>Read the goal in the United Nations' own words at <a href="https://sdgs.un.org/goals/goal2" rel="noopener">sdgs.un.org/goals/goal2</a>.</p>
            <h2>What it is not</h2>
            <p>This is a student prototype, not a commercial product. Sensor thresholds are starting points that must be calibrated for your site, the air-quality sensor is not a CO₂ meter, and the emergency stop is a software stop, not a hardware power cut-off.</p>
        </div>
        <div class="stack">
            <div class="card">
                <h2>At a glance</h2>
                <dl class="kv mt-2">
                    <dt>School</dt><dd>{{ config('greenhouse.institution') }}</dd>
                    <dt>College</dt><dd>{{ config('greenhouse.college') }}</dd>
                    <dt>Section</dt><dd>{{ config('greenhouse.section') }}</dd>
                    <dt>Group</dt><dd>{{ config('greenhouse.group_number') }}</dd>
                    <dt>Subjects</dt><dd>{{ collect(config('greenhouse.courses'))->pluck('code')->implode(', ') }}</dd>
                </dl>
            </div>
            @include('partials.showcase.figure', ['key' => 'noras-farm'])
        </div>
    </div>

    <section class="mt-4" id="client">
        <h2>Client organizational profile</h2>
        <div class="mt-2">@include('partials.showcase.farm-profile')</div>
    </section>

    <section class="mt-4" id="collaboration">
        <h2>4-subject collaboration matrix</h2>
        <p class="maxw-m mt-1">One system, delivered across four subjects. Each course owns a different part of the same project.</p>
        <div class="mt-2">@include('partials.showcase.courses')</div>
        <div class="grid grid-2 mt-3">
            @include('partials.showcase.figure', ['key' => 'ipo-framework'])
            @include('partials.showcase.figure', ['key' => 'iot-prototype'])
        </div>
    </section>

    <section class="mt-4" id="team">
        <h2>Group {{ config('greenhouse.group_number') }} researchers and developers</h2>
        <div class="table-wrap mt-2">
            <table class="data">
                <thead><tr><th>#</th><th>Name</th><th>Role</th></tr></thead>
                <tbody>
                    @foreach (config('greenhouse.team') as $i => $member)
                        <tr><td>{{ $i + 1 }}</td><td><strong>{{ $member['name'] }}</strong></td><td>{{ $member['role'] }}</td></tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="mt-3">@include('partials.showcase.figure', ['key' => 'team-group7'])</div>
    </section>
</div>
@endsection
