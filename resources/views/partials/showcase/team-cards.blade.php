{{-- Group 7: exactly three members, from config/greenhouse.php. --}}
<div class="grid grid-3">
    @foreach (config('greenhouse.team') as $member)
        <article class="card">
            <h3>{{ $member['name'] }}</h3>
            <p class="muted mt-1">{{ $member['role'] }}</p>
        </article>
    @endforeach
</div>
