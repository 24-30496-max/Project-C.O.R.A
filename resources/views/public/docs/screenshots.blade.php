@extends('layouts.site')
@section('title', 'Screenshots')
@section('description', 'Screenshots of the Project C.O.R.A. dashboard and public site.')

@section('content')
<div class="container section">
    <div class="page-head">
        <h1>Screenshots</h1>
        <p class="lede">The dashboard and site as they look in use.</p>
    </div>

    @if (count($shots))
        <div class="grid grid-2">
            @foreach ($shots as $shot)
                <figure class="article-figure">
                    <img src="{{ $shot['src'] }}" alt="{{ $shot['alt'] }}" loading="lazy">
                    <figcaption class="mt-1 muted">{{ $shot['caption'] }}</figcaption>
                </figure>
            @endforeach
        </div>
    @else
        <div class="empty maxw-m">
            <h2>No screenshots added yet</h2>
            <p class="mt-1">Take screenshots of the running site, then save them in <code>public/img/screenshots</code> and describe each one in a <code>manifest.json</code> file in the same folder:</p>
            <pre class="pre mt-2">[
  { "file": "dashboard.png",
    "caption": "Live readings with target ranges",
    "alt": "Dashboard showing six sensor cards and the equipment list" }
]</pre>
            <p class="mt-1">They appear here automatically.</p>
        </div>
    @endif
</div>
@endsection
