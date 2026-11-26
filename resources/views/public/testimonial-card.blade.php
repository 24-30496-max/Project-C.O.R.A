<figure class="quote @if ($t->is_sample) sample @endif">
    <blockquote>{{ $t->body }}</blockquote>
    <figcaption>
        <strong>{{ $t->name }}</strong>@if ($t->role_title), {{ $t->role_title }}@endif
        @if ($t->is_sample) <span class="chip chip-sample">Sample</span> @endif
    </figcaption>
</figure>
