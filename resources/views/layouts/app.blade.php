<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>@yield('title') | Project C.O.R.A.</title>
    <meta name="theme-color" content="#0a271e">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="reverb-key" content="{{ config('broadcasting.connections.reverb.key') }}">
    <meta name="reverb-host" content="{{ config('broadcasting.connections.reverb.options.host') }}">
    <meta name="reverb-port" content="{{ config('broadcasting.connections.reverb.options.port') }}">
    <meta name="reverb-scheme" content="{{ config('broadcasting.connections.reverb.options.scheme') }}">
    @if (request()->attributes->get('view_token'))<meta name="view-token" content="{{ request()->attributes->get('view_token') }}">@endif
    <link rel="icon" type="image/svg+xml" href="data:image/svg+xml,%3Csvg xmlns='http://www.w3.org/2000/svg' viewBox='0 0 32 32'%3E%3Crect width='32' height='32' rx='8' fill='%23166534'/%3E%3Cpath d='M9 21c0-6.5 4.5-11 12-12-1 7.5-5.5 12-12 12z' fill='%23ffffff'/%3E%3Cpath d='M9 21c3.5-3.5 6.5-5.5 10-7.5' stroke='%23166534' stroke-width='1.5' stroke-linecap='round' fill='none'/%3E%3Ccircle cx='23' cy='9' r='2.5' fill='%2386efac'/%3E%3C/svg%3E">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,500..800&family=Instrument+Sans:wght@400..700&family=JetBrains+Mono:wght@500;600&display=swap">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
    <script src="{{ asset('js/vendor/pusher.min.js') }}" defer></script>
    <script src="{{ asset('js/vendor/echo.iife.js') }}" defer></script>
    <script src="{{ asset('js/vendor/echo-init.js') }}" defer></script>
    <script src="{{ asset('js/app.js') }}" defer></script>
    @stack('head')
</head>
<body>
<a class="skip" href="#main">Skip to content</a>
@php
    $openAlerts = \App\Models\Alert::open()->count();
    $unreadMessages = auth()->user()->isOwner() ? \App\Models\ContactMessage::where('status', 'new')->count() : 0;
    $pendingUsers = auth()->user()->isOwner() ? \App\Models\User::where('is_approved', false)->count() : 0;
    $pendingTestimonials = auth()->user()->isOwner() ? \App\Models\Testimonial::where('status', 'pending')->count() : 0;
    $myTasksCount = !auth()->user()->isOwner() ? \App\Models\Task::where('assigned_to', auth()->id())->where('status', '!=', 'done')->count() : 0;
@endphp
<div class="app">
    <aside class="sidebar">
        <div class="sidebar-head">
            <a class="brand" href="{{ route('home') }}" aria-label="Project C.O.R.A. home">
                @include('partials.logo')
                <span class="brand-text">C.O.R.A.<span class="brand-sub">Greenhouse console</span></span>
            </a>
            <button class="btn btn-sm nav-toggle" type="button" data-nav-toggle aria-expanded="false" aria-controls="site-nav">
                <svg class="nav-toggle-icon" viewBox="0 0 20 20" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"><path d="M3 6h14M3 10h14M3 14h14"/></svg>
                Menu
            </button>
        </div>
        <nav class="sidebar-nav" id="site-nav" aria-label="Dashboard">
            <div class="side-group">
                <h2>Greenhouse Operations</h2>
                <ul class="side-nav">
                    <li>
                        <a href="{{ route('dashboard') }}" @if (request()->routeIs('dashboard') || request()->is('dashboard')) aria-current="page" @endif>
                            <span class="side-link-label">
                                <svg class="side-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="3" width="7" height="7" rx="1.5"/><rect x="14" y="3" width="7" height="7" rx="1.5"/><rect x="3" y="14" width="7" height="7" rx="1.5"/><rect x="14" y="14" width="7" height="7" rx="1.5"/></svg>
                                <span>Live readings</span>
                            </span>
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('dashboard.history') }}" @if (request()->routeIs('dashboard.history*') || request()->is('dashboard/history*')) aria-current="page" @endif>
                            <span class="side-link-label">
                                <svg class="side-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 12a9 9 0 1 0 3-6.7L3 8"/><path d="M3 3v5h5"/><path d="M12 7v5l3 2"/></svg>
                                <span>History</span>
                            </span>
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('dashboard.alerts') }}" @if (request()->routeIs('dashboard.alerts*') || request()->is('dashboard/alerts*')) aria-current="page" @endif>
                            <span class="side-link-label">
                                <svg class="side-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M15 17h5l-1.4-1.4A2 2 0 0 1 18 14.2V11a6 6 0 1 0-12 0v3.2a2 2 0 0 1-.6 1.4L4 17h5"/><path d="M9 17v1a3 3 0 0 0 6 0v-1"/></svg>
                                <span>Alerts</span>
                            </span>
                            <span class="badge" id="alert-count" @if (! $openAlerts) hidden @endif>{{ $openAlerts }}</span>
                        </a>
                    </li>
                    <li>
                        <a href="{{ route('dashboard.equipment') }}" @if (request()->routeIs('dashboard.equipment*') || request()->is('dashboard/equipment*')) aria-current="page" @endif>
                            <span class="side-link-label">
                                <svg class="side-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><line x1="4" y1="6" x2="20" y2="6"/><line x1="4" y1="12" x2="20" y2="12"/><line x1="4" y1="18" x2="20" y2="18"/><circle cx="9" cy="6" r="2"/><circle cx="15" cy="12" r="2"/><circle cx="8" cy="18" r="2"/></svg>
                                <span>Equipment</span>
                            </span>
                        </a>
                    </li>
                    @cannot('administer')
                        <li>
                            <a href="{{ route('dashboard.tasks.index') }}" @if (request()->routeIs('dashboard.tasks.*') || request()->is('dashboard/tasks*')) aria-current="page" @endif>
                                <span class="side-link-label">
                                    <svg class="side-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2"/><rect x="9" y="3" width="6" height="4" rx="1"/><path d="m9 14 2 2 4-4"/></svg>
                                    <span>My tasks</span>
                                </span>
                                @if ($myTasksCount)<span class="badge">{{ $myTasksCount }}</span>@endif
                            </a>
                        </li>
                    @endcannot
                    <li>
                        <a href="{{ route('dashboard.targets') }}" @if (request()->routeIs('dashboard.targets*') || request()->is('dashboard/targets*')) aria-current="page" @endif>
                            <span class="side-link-label">
                                <svg class="side-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="12" cy="12" r="9"/><circle cx="12" cy="12" r="5"/><circle cx="12" cy="12" r="1.5"/></svg>
                                <span>Target ranges</span>
                            </span>
                            @cannot('administer')<span class="badge badge-view">View Only</span>@endcannot
                        </a>
                    </li>
                </ul>
            </div>
            @can('administer')
                <div class="side-group">
                    <h2>Owner/Admin</h2>
                    <ul class="side-nav">
                        <li>
                            <a href="{{ route('admin.ai-intelligence') }}" @if (request()->routeIs('admin.ai-intelligence') || request()->is('admin/ai-intelligence*')) aria-current="page" @endif>
                                <span class="side-link-label">
                                    <svg class="side-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 3l1.9 4.6L18.5 9.5l-4.6 1.9L12 16l-1.9-4.6L5.5 9.5l4.6-1.9L12 3z"/><path d="M5 17l.9 2.1L8 20l-2.1.9L5 23l-.9-2.1L2 20l2.1-.9L5 17z"/><path d="M19 15l.7 1.6L21.3 17.3l-1.6.7-.7 1.6-.7-1.6-1.6-.7 1.6-.7.7-1.6z"/></svg>
                                    <span>AI Intelligence</span>
                                </span>
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('admin.analytics') }}" @if (request()->routeIs('admin.analytics') || request()->is('admin')) aria-current="page" @endif>
                                <span class="side-link-label">
                                    <svg class="side-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M4 20h16"/><rect x="6" y="12" width="3" height="5" rx="0.5"/><rect x="10.5" y="8" width="3" height="9" rx="0.5"/><rect x="15" y="4" width="3" height="13" rx="0.5"/></svg>
                                    <span>Analytics</span>
                                </span>
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('admin.users') }}" @if (request()->routeIs('admin.users*') || request()->is('admin/users*')) aria-current="page" @endif>
                                <span class="side-link-label">
                                    <svg class="side-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87"/><path d="M16 3.13a4 4 0 0 1 0 7.75"/></svg>
                                    <span>Users</span>
                                </span>
                                @if ($pendingUsers)<span class="badge">{{ $pendingUsers }}</span>@endif
                            </a>
                        </li>
                        <li>
                            <a href="{{ route('admin.tasks.index') }}" @if (request()->routeIs('admin.tasks.*') || request()->is('admin/tasks*')) aria-current="page" @endif>
                                <span class="side-link-label">
                                    <svg class="side-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2"/><rect x="9" y="3" width="6" height="4" rx="1"/><path d="m9 14 2 2 4-4"/></svg>
                                    <span>Tasks</span>
                                </span>
                                @if ($openTasks = \App\Models\Task::where('status', '!=', 'done')->count())<span class="badge">{{ $openTasks }}</span>@endif
                            </a>
                        </li>
                        <li>
                            <details @if (request()->routeIs('admin.articles.*', 'admin.faqs*', 'admin.testimonials*', 'admin.messages*', 'admin.audit*', 'admin.sms*', 'admin.errors*') || request()->is('admin/articles*', 'admin/faqs*', 'admin/testimonials*', 'admin/messages*', 'admin/audit*', 'admin/sms*', 'admin/errors*')) open @endif>
                                <summary class="side-nav-toggle">
                                    <span class="side-link-label">
                                        <svg class="side-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><circle cx="5" cy="12" r="1.2"/><circle cx="12" cy="12" r="1.2"/><circle cx="19" cy="12" r="1.2"/></svg>
                                        <span>More...</span>
                                    </span>
                                </summary>
                                <ul>
                                    <li><a href="{{ route('admin.articles.index') }}" @if (request()->routeIs('admin.articles.*') || request()->is('admin/articles*')) aria-current="page" @endif>Articles</a></li>
                                    <li><a href="{{ route('admin.faqs') }}#faq-manager" data-nav-section="faq-manager" @if (request()->routeIs('admin.faqs*') || request()->is('admin/faqs*')) aria-current="page" @endif>FAQ</a></li>
                                    <li><a href="{{ route('admin.testimonials') }}#testimonials-moderation" data-nav-section="testimonials-moderation" @if (request()->routeIs('admin.testimonials*') || request()->is('admin/testimonials*')) aria-current="page" @endif>Testimonials @if ($pendingTestimonials)<span class="badge">{{ $pendingTestimonials }}</span>@endif</a></li>
                                    <li><a href="{{ route('admin.messages') }}" @if (request()->routeIs('admin.messages*') || request()->is('admin/messages*')) aria-current="page" @endif>Messages @if ($unreadMessages)<span class="badge">{{ $unreadMessages }}</span>@endif</a></li>
                                    <li><a href="{{ route('admin.audit') }}" @if (request()->routeIs('admin.audit*') || request()->is('admin/audit*')) aria-current="page" @endif>Audit trail</a></li>
                                    <li><a href="{{ route('admin.sms') }}" @if (request()->routeIs('admin.sms*') || request()->is('admin/sms*')) aria-current="page" @endif>SMS log</a></li>
                                    @if (auth()->user()?->role === 'super_admin')
                                        <li><a href="{{ route('admin.errors') }}" @if (request()->routeIs('admin.errors*') || request()->is('admin/errors*')) aria-current="page" @endif>Error log</a></li>
                                    @endif
                                </ul>
                            </details>
                        </li>
                    </ul>
                </div>
            @endcan
        </nav>
        <span class="sidebar-role">{{ auth()->user()->isOwner() ? 'Owner / Admin' : 'Farm Staff' }}</span>
    </aside>
    <div class="app-main" id="main">
        <div class="topbar">
            <a href="{{ route('home') }}">Back to public site</a>
            <div class="who">
                <span><strong>{{ auth()->user()->name }}</strong></span>
                <a href="{{ route('profile') }}">Profile</a>
                <form method="post" action="{{ route('logout') }}">@csrf <button class="btn btn-sm" type="submit">Sign out</button></form>
            </div>
        </div>
        @include('partials.flash')
        @yield('content')
    </div>
</div>
</body>
</html>
