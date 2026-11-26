{{-- Group 7: exactly three members. Edit details in config/greenhouse.php. --}}
<div class="cx-researchers">
    @foreach (config('greenhouse.team') as $member)
        <article class="cx-res">
            <div class="cx-res-photo">
                @include('partials.home.slot', ['file' => $member['portrait'], 'alt' => 'Portrait of '.$member['name'], 'label' => 'Portrait slot'])
            </div>
            <div class="cx-res-body">
                <h3>{{ $member['display'] }}</h3>
                <p><span class="chip">{{ $member['badge'] }}</span></p>
                <p class="muted small mt-1">{{ $member['role'] }}</p>
                <dl class="kv mt-2">
                    <dt>Age</dt><dd>{{ $member['age'] }} years old</dd>
                    <dt>Address</dt><dd>{{ $member['address'] }}</dd>
                </dl>
                <p class="mt-2"><strong>Focus:</strong> {{ $member['focus'] }}</p>
            </div>
        </article>
    @endforeach
</div>
