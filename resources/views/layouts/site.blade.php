<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', config('greenhouse.name')) | {{ config('greenhouse.name') }}</title>
    <meta name="description" content="@yield('description', config('greenhouse.tagline').' A smart greenhouse that watches lettuce around the clock, supporting SDG 2 Zero Hunger.')">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @if (request()->attributes->get('view_token'))<meta name="view-token" content="{{ request()->attributes->get('view_token') }}">@endif
    <link rel="icon" href="{{ asset('img/logo.svg') }}" type="image/svg+xml">
    <link rel="preload" href="{{ asset('fonts/bricolage.woff2') }}" as="font" type="font/woff2" crossorigin>
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
    <script src="{{ asset('js/app.js') }}" defer></script>
    @stack('head')
</head>
<body>
<a class="skip" href="#main">Skip to content</a>
<header class="site-header">
    <div class="container">
        <a class="brand" href="{{ route('home') }}">@include('partials.logo') {{ config('greenhouse.name') }}</a>
        <button class="btn btn-sm nav-toggle" type="button" data-nav-toggle aria-expanded="false" aria-controls="site-nav">Menu</button>
        <nav class="site-nav" id="site-nav" aria-label="Main">
            <a href="{{ route('home') }}" @if (request()->routeIs('home')) aria-current="page" @endif>Home</a>
            <a href="{{ route('articles.index') }}" @if (request()->routeIs('articles.*')) aria-current="page" @endif>Articles</a>
            <a href="{{ route('how') }}" @if (request()->routeIs('how', 'about', 'features', 'versions', 'screenshots')) aria-current="page" @endif>How it works</a>
            <a href="{{ route('faq') }}" @if (request()->routeIs('faq')) aria-current="page" @endif>FAQ</a>
            <a href="{{ route('testimonials') }}" @if (request()->routeIs('testimonials')) aria-current="page" @endif>Testimonials</a>
            <a href="{{ route('contact') }}" @if (request()->routeIs('contact')) aria-current="page" @endif>Contact</a>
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
                <p class="brand brand-light">@include('partials.logo') {{ config('greenhouse.name') }}</p>
                <p class="mt-2 maxw-s">{{ config('greenhouse.system_title') }}.</p>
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
