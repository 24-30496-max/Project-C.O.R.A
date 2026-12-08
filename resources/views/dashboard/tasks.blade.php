@extends('layouts.app')
@section('title', 'My Tasks')

@section('content')
@php
    $activeTasks = $tasks->where('status', '!=', 'done');
    $completedTasks = $tasks->where('status', '===', 'done');
    $pendingCount = $tasks->where('status', 'pending')->count();
    $checkedCount = $tasks->where('status', 'checked')->count();
    $doneCount = $completedTasks->count();
@endphp

<div class="page-head">
    <div>
        <h1>My tasks</h1>
        <p>Review assigned greenhouse duties and update their progress.</p>
    </div>
    <div class="cluster">
        <span class="chip chip-warn">{{ $pendingCount }} Pending</span>
        @if ($checkedCount > 0)
            <span class="chip">{{ $checkedCount }} Checked</span>
        @endif
        <span class="chip chip-ok">{{ $doneCount }} Done</span>
    </div>
</div>

<section class="tasks-section">
    <div class="tasks-section-head">
        <h2>Active Tasks ({{ $activeTasks->count() }})</h2>
    </div>
    @if ($activeTasks->isEmpty())
        <p class="empty">All caught up! No pending tasks assigned to you.</p>
    @else
        <div class="tasks-card-grid">
            @foreach ($activeTasks as $t)
                <article class="task-card">
                    <div class="task-card-badges">
                        <span class="chip @if ($t->priority === 'urgent') chip-bad @elseif ($t->priority === 'high') chip-warn @else chip-mute @endif">
                            {{ ucfirst($t->priority) }}
                        </span>
                        <span class="chip {{ $t->status === 'checked' ? 'chip' : 'chip-warn' }}">
                            {{ ucfirst($t->status) }}
                        </span>
                    </div>
                    <h3>{{ $t->title }}</h3>
                    @if ($t->description)
                        <p class="task-card-desc">{{ $t->description }}</p>
                    @endif
                    <div class="task-card-actions">
                        @if ($t->status === 'pending')
                            <form method="post" action="{{ route('dashboard.tasks.update', $t) }}">
                                @csrf @method('PATCH')
                                <input type="hidden" name="status" value="checked">
                                <button class="btn btn-sm" type="submit">Mark Checked</button>
                            </form>
                        @endif
                        <form method="post" action="{{ route('dashboard.tasks.update', $t) }}">
                            @csrf @method('PATCH')
                            <input type="hidden" name="status" value="done">
                            <button class="btn btn-sm btn-primary" type="submit">Mark Done</button>
                        </form>
                    </div>
                </article>
            @endforeach
        </div>
    @endif
</section>

<hr class="tasks-divider">

<section class="tasks-section tasks-completed-muted">
    <div class="tasks-section-head">
        <h2>Completed Tasks ({{ $completedTasks->count() }})</h2>
    </div>
    @if ($completedTasks->isEmpty())
        <p class="empty">No completed tasks yet.</p>
    @else
        <div class="table-wrap"><table class="data">
            <thead><tr><th>Status</th><th>Task</th><th>Description</th><th>Completed</th></tr></thead>
            <tbody>
            @foreach ($completedTasks as $t)
                <tr>
                    <td><span class="chip chip-ok">Done</span></td>
                    <td><strong>{{ $t->title }}</strong></td>
                    <td class="muted">{{ $t->description ?: '–' }}</td>
                    <td class="nowrap">{{ ($t->completed_at ?? $t->updated_at)?->format('M j, Y, g:i a') ?? '–' }}</td>
                </tr>
            @endforeach
            </tbody>
        </table></div>
    @endif
</section>
@endsection
