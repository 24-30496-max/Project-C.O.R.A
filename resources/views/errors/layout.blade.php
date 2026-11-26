<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>@yield('title') | {{ config('greenhouse.name') }}</title>
    <link rel="icon" href="{{ asset('img/logo.svg') }}" type="image/svg+xml">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
<header class="site-header"><div class="container"><a class="brand" href="/">@include('partials.logo') {{ config('greenhouse.name') }}</a></div></header>
<main class="narrow section">
    <h1>@yield('heading')</h1>
    <p class="lede mt-2">@yield('message')</p>
    <div class="form-actions">
        <a class="btn btn-primary" href="/">Go to the home page</a>
        @hasSection('extra')@yield('extra')@endif
    </div>
</main>
</body>
</html>
