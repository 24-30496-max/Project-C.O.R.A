<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>@yield('title') | Project C.O.R.A.</title>
    <link rel="icon" href="{{ asset('images/logo.svg') }}" type="image/svg+xml">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,500..800&family=Instrument+Sans:wght@400..700&family=JetBrains+Mono:wght@500;600&display=swap">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
</head>
<body>
<header class="site-header">
    <div class="container">
        <a class="brand" href="{{ url('/') }}" aria-label="Project C.O.R.A. home">
            @include('partials.logo')
            <span class="brand-text">Project C.O.R.A.<span class="brand-sub">Crop Observation &amp; Responsive Automation</span></span>
        </a>
    </div>
</header>
<main class="narrow error-page" id="main">
    <h1>@yield('heading')</h1>
    <p class="lede mt-2">@yield('message')</p>
    <div class="form-actions">
        <a class="btn btn-primary" href="{{ url('/') }}">Go to the home page</a>
        @yield('extra')
    </div>
</main>
</body>
</html>
