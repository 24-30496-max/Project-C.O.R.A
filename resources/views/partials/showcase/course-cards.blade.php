<div class="grid grid-2">
    @foreach (config('greenhouse.courses') as $course)
        <article class="card">
            <p><span class="chip">{{ $course['code'] }}</span></p>
            <h3 class="mt-1">{{ $course['title'] }}</h3>
            <p class="muted small">Instructor: {{ $course['instructor'] }}</p>
            <p class="mt-1">{{ $course['focus'] }}</p>
        </article>
    @endforeach
</div>
