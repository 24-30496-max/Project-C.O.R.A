@extends('layouts.app')
@section('title', 'My Tasks')

@section('content')
<div class="page-head">
    <h1>My tasks</h1>
</div>

<div class="metric-grid">
    @forelse ($tasks as $t)
        <article class="metric">
            <header><h3>{{ $t->title }}</h3><span class="chip">{{ ucfirst($t->status) }}</span></header>
            <p>{{ $t->description }}</p>
            <div class="form-actions mt-2">
                @if($t->status === 'pending')
                    <form method="post" action="{{ route('dashboard.tasks.update', $t) }}">@csrf @method('PATCH')<input type="hidden" name="status" value="checked"><button class="btn" type="submit">Mark Checked</button></form>
                @endif
                @if($t->status !== 'done')
                    <form method="post" action="{{ route('dashboard.tasks.update', $t) }}">@csrf @method('PATCH')<input type="hidden" name="status" value="done"><button class="btn btn-primary" type="submit">Mark Done</button></form>
                @endif
            </div>
        </article>
    @empty
        <p class="empty">No tasks assigned.</p>
    @endforelse
</div>
@endsection
