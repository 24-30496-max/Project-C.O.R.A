<div class="cx-grid-2x2">
    @foreach (config('greenhouse.courses') as $i => $c)
        <article class="cx-course cx-accent-{{ $i + 1 }}">
            <p><span class="chip">{{ $c['code'] }}</span></p>
            <h3>{{ $c['title'] }}</h3>
            <p class="cx-course-who">Instructor: {{ $c['instructor'] }}</p>
            <p class="mt-1">{{ $c['focus'] }}</p>
        </article>
    @endforeach
</div>
