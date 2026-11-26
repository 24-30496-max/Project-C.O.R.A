<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Project C.O.R.A.') | Project C.O.R.A.</title>
    <meta name="description" content="@yield('description', 'Project C.O.R.A. (Crop Observation & Responsive Automation) watches a lettuce greenhouse around the clock and reacts when conditions drift, supporting SDG 2 Zero Hunger.')">
    <meta name="theme-color" content="#f6f5f1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @if (request()->attributes->get('view_token'))<meta name="view-token" content="{{ request()->attributes->get('view_token') }}">@endif
    <link rel="icon" href="{{ asset('img/logo.svg') }}" type="image/svg+xml">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,500..800&family=Instrument+Sans:wght@400..700&family=JetBrains+Mono:wght@500;600&display=swap">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
    <script src="{{ asset('js/app.js') }}" defer></script>
    @stack('head')
</head>
<body>
<a class="skip" href="#main">Skip to content</a>
<header class="site-header">
    <div class="container">
        <a class="brand" href="{{ route('home') }}" aria-label="Project C.O.R.A. home">
            @include('partials.logo')
            <span class="brand-text">Project C.O.R.A.<span class="brand-sub">Crop Observation &amp; Responsive Automation</span></span>
        </a>
        <button class="btn btn-sm nav-toggle" type="button" data-nav-toggle aria-expanded="false" aria-controls="site-nav">
            <svg class="nav-toggle-icon" viewBox="0 0 20 20" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M3 6h14M3 10h14M3 14h14"/></svg>
            Menu
        </button>
        <nav class="site-nav" id="site-nav" aria-label="Main">
            <a href="{{ route('home') }}" @if (request()->routeIs('home')) aria-current="page" @endif>Home</a>
            <a href="{{ route('articles.index') }}" @if (request()->routeIs('articles.*')) aria-current="page" @endif>Articles</a>
            <a href="{{ route('how') }}" @if (request()->routeIs('how', 'about', 'features', 'versions', 'screenshots')) aria-current="page" @endif>How it works</a>
            <a href="{{ route('faq') }}" @if (request()->routeIs('faq')) aria-current="page" @endif>FAQ</a>
            <a href="{{ route('testimonials') }}" @if (request()->routeIs('testimonials')) aria-current="page" @endif>Testimonials</a>
            <a href="{{ route('contact') }}" @if (request()->routeIs('contact')) aria-current="page" @endif>Contact</a>
            <span class="nav-sep" aria-hidden="true"></span>
            @auth
                @can('use-dashboard')
                    <a href="{{ route('dashboard') }}">Dashboard</a>
                @endcan
                <a href="{{ route('profile') }}" @if (request()->routeIs('profile')) aria-current="page" @endif>{{ \Illuminate\Support\Str::limit(auth()->user()->name, 16) }}</a>
                <form method="post" action="{{ route('logout') }}">@csrf <button class="link" type="submit">Sign out</button></form>
            @else
                <a href="{{ route('login') }}" @if (request()->routeIs('login')) aria-current="page" @endif>Sign in</a>
                <a class="btn btn-primary btn-sm" href="{{ route('register') }}">Create account</a>
            @endauth
        </nav>
    </div>
</header>

<main id="main">
    @hasSection('bare')
        @yield('bare')
    @else
        <div class="container">@include('partials.flash')</div>
        @yield('content')
    @endif
</main>

<footer class="site-footer">
    <div class="container">
        <div class="footer-grid">
            <div>
                <p class="brand brand-light">@include('partials.logo') Project C.O.R.A.</p>
                <p class="mt-2 maxw-s">Crop Observation &amp; Responsive Automation: {{ config('greenhouse.system_title') }}.</p>
                <p class="mt-1 maxw-s">{{ config('greenhouse.tagline') }} Built for SDG 2, Zero Hunger.</p>
                <p class="mt-1 maxw-s">Client: {{ config('greenhouse.client') }}, {{ config('greenhouse.farm') }}, {{ config('greenhouse.farm_location') }}.</p>
            </div>
            <div>
                <h2>Learn</h2>
                <ul>
                    <li><a href="{{ route('articles.index') }}">Articles</a></li>
                    <li><a href="{{ route('faq') }}">FAQ</a></li>
                    <li><a href="{{ route('testimonials') }}">Testimonials</a></li>
                </ul>
            </div>
            <div>
                <h2>The system</h2>
                <ul>
                    <li><a href="{{ route('about') }}">About</a></li>
                    <li><a href="{{ route('how') }}">How it works</a></li>
                    <li><a href="{{ route('features') }}">Features</a></li>
                    <li><a href="{{ route('versions') }}">Version notes</a></li>
                    <li><a href="{{ route('screenshots') }}">Screenshots</a></li>
                </ul>
            </div>
            <div>
                <h2>Get in touch</h2>
                <ul>
                    <li><a href="{{ route('contact') }}">Contact form</a></li>
                    <li><a href="{{ route('register') }}">Create account</a></li>
                    <li><a href="{{ route('login') }}">Sign in</a></li>
                </ul>
            </div>
        </div>
        <p class="footer-note">{{ collect(config('greenhouse.courses'))->pluck('code')->implode(' · ') }} · {{ config('greenhouse.institution') }} · {{ config('greenhouse.section') }} · Group {{ config('greenhouse.group_number') }}</p>
    </div>
</footer>
</body>
</html>
