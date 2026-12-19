@extends('layouts.app')
@section('title', 'Tasks')

@section('content')
@php
    $activeTasks = $tasks->where('status', '!=', 'done');
    $completedTasks = $tasks->where('status', '===', 'done');
@endphp

<div class="page-head">
    <div>
        <h1>Tasks</h1>
        <p>Manage and assign tasks to farm staff.</p>
    </div>
    <div class="cluster">
        <button type="button"
                class="btn btn-primary"
                data-task-suggest-btn
                data-suggest-url="{{ route('dashboard.tasks.suggest') }}"
                data-store-url="{{ route('admin.tasks.store') }}">
            Suggest Maintenance Tasks
        </button>
    </div>
</div>

<section class="ai-assist-panel mt-2" data-task-suggestions hidden aria-live="polite">
    <div class="ai-assist-head">
        <div>
            <h2>AI-Suggested Maintenance Tasks</h2>
            <p class="small muted" data-task-suggest-status>Analyzing live sensor readings, alerts, and equipment logs...</p>
        </div>
        <button type="button" class="btn btn-sm" data-task-suggest-close aria-label="Close suggestions">Dismiss</button>
    </div>
    <div class="ai-suggest-grid" data-task-suggest-list></div>
</section>

<div class="form-card mt-2">
    <h2>Assign new task</h2>
    <div class="tasks-quickfill" role="group" aria-label="Quick task templates">
        <span class="tasks-quickfill-label">Quick fill:</span>
        <button type="button" class="quickfill-pill" data-task-preset
            data-title="Check Soil Moisture Sensor"
            data-description="Inspect soil moisture probe wiring and calibration in the lettuce beds; verify reading stability."
            data-priority="high">Check Soil Moisture Sensor</button>
        <button type="button" class="quickfill-pill" data-task-preset
            data-title="Inspect Water Reservoir &amp; Pump"
            data-description="Check water tank level, clean intake filter, and verify irrigation pump flow."
            data-priority="high">Inspect Water Reservoir &amp; Pump</button>
        <button type="button" class="quickfill-pill" data-task-preset
            data-title="Clean Misting Nozzles"
            data-description="Flush and check overhead misting nozzles for clogs and even spray coverage."
            data-priority="normal">Clean Misting Nozzles</button>
        <button type="button" class="quickfill-pill" data-task-preset
            data-title="Check Exhaust Fan &amp; Airflow"
            data-description="Verify exhaust fan relay response, clear dust/debris from vents, and confirm airflow."
            data-priority="normal">Check Exhaust Fan &amp; Airflow</button>
        <button type="button" class="quickfill-pill" data-task-preset
            data-title="Calibrate DHT Temp/Humidity"
            data-description="Compare live temperature and humidity readings against reference meter and update calibration status."
            data-priority="normal">Calibrate DHT Temp/Humidity</button>
    </div>
    <form method="post" action="{{ route('admin.tasks.store') }}" class="tasks-assign-grid">
        @csrf
        <div class="tasks-assign-left">
            <div class="field">
                <label for="title">Title</label>
                <input id="title" type="text" name="title" value="{{ old('title') }}" placeholder="e.g., Check misting nozzles in Bay 2" required>
            </div>
            <div class="field">
                <label for="description">Description</label>
                <textarea id="description" name="description" rows="3" placeholder="Optional instructions or location details...">{{ old('description') }}</textarea>
            </div>
        </div>
        <div class="tasks-assign-right">
            <div class="field">
                <label for="priority">Priority</label>
                <select id="priority" name="priority">
                    <option value="low" @selected(old('priority') === 'low')>Low</option>
                    <option value="normal" @selected(old('priority', 'normal') === 'normal')>Normal</option>
                    <option value="high" @selected(old('priority') === 'high')>High</option>
                </select>
            </div>
            <div class="field">
                <label for="assigned_to">Assignee</label>
                <select id="assigned_to" name="assigned_to">
                    @foreach($staff as $s)
                        <option value="{{ $s->id }}" @selected((string) old('assigned_to') === (string) $s->id)>{{ $s->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="tasks-assign-actions">
                <button type="submit" class="btn btn-primary">Assign task</button>
            </div>
        </div>
    </form>
</div>

<div class="tabs mt-3" role="tablist" aria-label="Task filter">
    <button type="button" class="btn btn-sm btn-primary" role="tab" aria-selected="true" data-task-filter="all">All ({{ $tasks->count() }})</button>
    <button type="button" class="btn btn-sm" role="tab" aria-selected="false" data-task-filter="active">Active / Pending ({{ $activeTasks->count() }})</button>
    <button type="button" class="btn btn-sm" role="tab" aria-selected="false" data-task-filter="completed">Completed ({{ $completedTasks->count() }})</button>
</div>

<section class="tasks-section" data-task-section="active">
    <div class="tasks-section-head">
        <h2>Active Tasks (<span data-active-tasks-count>{{ $activeTasks->count() }}</span>)</h2>
    </div>
    <p class="empty" data-active-tasks-empty @if($activeTasks->isNotEmpty()) hidden @endif>No active or pending tasks right now.</p>
    <div class="table-wrap" data-active-tasks-wrap @if($activeTasks->isEmpty()) hidden @endif><table class="data">
        <thead><tr><th>Task</th><th>Priority</th><th>Assignee</th><th>Status</th><th></th></tr></thead>
        <tbody data-active-tasks-tbody>
        @foreach ($activeTasks as $t)
            <tr>
                <td>
                    <strong>{{ $t->title }}</strong>
                    @if ($t->description)<div class="small muted">{{ $t->description }}</div>@endif
                </td>
                <td>
                    <span class="chip @if ($t->priority === 'urgent') chip-bad @elseif ($t->priority === 'high') chip-warn @else chip-mute @endif">
                        {{ ucfirst($t->priority) }}
                    </span>
                </td>
                <td>{{ $t->assignee?->name ?? '–' }}</td>
                <td>
                    <span class="chip {{ $t->status === 'checked' ? 'chip' : 'chip-warn' }}">
                        {{ ucfirst($t->status) }}
                    </span>
                </td>
                <td class="text-right">
                    <form method="post" action="{{ route('admin.tasks.destroy', $t) }}">@csrf @method('DELETE')<button class="btn btn-sm btn-danger" type="submit">Delete</button></form>
                </td>
            </tr>
        @endforeach
        </tbody>
    </table></div>
</section>

<section class="tasks-section tasks-completed-muted" data-task-section="completed">
    <div class="tasks-section-head">
        <h2>Completed Tasks ({{ $completedTasks->count() }})</h2>
    </div>
    @if ($completedTasks->isEmpty())
        <p class="empty">No completed tasks yet.</p>
    @else
        <div class="table-wrap"><table class="data">
            <thead><tr><th>Task</th><th>Priority</th><th>Assignee</th><th>Status</th><th>Completed</th><th></th></tr></thead>
            <tbody>
            @foreach ($completedTasks as $t)
                <tr>
                    <td>
                        <strong>{{ $t->title }}</strong>
                        @if ($t->description)<div class="small muted">{{ $t->description }}</div>@endif
                    </td>
                    <td>
                        <span class="chip @if ($t->priority === 'urgent') chip-bad @elseif ($t->priority === 'high') chip-warn @else chip-mute @endif">
                            {{ ucfirst($t->priority) }}
                        </span>
                    </td>
                    <td>{{ $t->assignee?->name ?? '–' }}</td>
                    <td><span class="chip chip-ok">Done</span></td>
                    <td class="nowrap">{{ ($t->completed_at ?? $t->updated_at)?->format('M j, g:i a') ?? '–' }}</td>
                    <td class="text-right">
                        <form method="post" action="{{ route('admin.tasks.destroy', $t) }}">@csrf @method('DELETE')<button class="btn btn-sm btn-danger" type="submit">Delete</button></form>
                    </td>
                </tr>
            @endforeach
            </tbody>
        </table></div>
    @endif
</section>
@endsection
