@extends('layouts.app')
@section('title', 'Tasks')

@section('content')
<div class="page-head">
    <h1>Tasks</h1>
    <p>Manage and assign tasks to farm staff.</p>
</div>

<div class="form-card mt-2">
    <h2>Assign new task</h2>
    <form method="post" action="{{ route('admin.tasks.store') }}" class="grid grid-3 gap-2 mt-2">
        @csrf
        <div class="field"><label for="title">Title</label><input id="title" name="title" required></div>
        <div class="field"><label for="priority">Priority</label><select id="priority" name="priority"><option value="low">Low</option><option value="normal" selected>Normal</option><option value="high">High</option></select></div>
        <div class="field"><label for="assigned_to">Assignee</label><select id="assigned_to" name="assigned_to">@foreach($staff as $s)<option value="{{ $s->id }}">{{ $s->name }}</option>@endforeach</select></div>
        <div class="field col-span-3"><label for="description">Description</label><textarea id="description" name="description"></textarea></div>
        <button type="submit" class="btn btn-primary col-span-3">Assign task</button>
    </form>
</div>

<div class="table-wrap mt-3"><table class="data">
    <thead><tr><th>Task</th><th>Priority</th><th>Assignee</th><th>Status</th><th></th></tr></thead>
    <tbody>
    @foreach ($tasks as $t)
        <tr>
            <td><strong>{{ $t->title }}</strong><div class="small">{{ $t->description }}</div></td>
            <td><span class="chip {{ $t->priority === 'high' ? 'chip-bad' : 'chip-mute' }}">{{ ucfirst($t->priority) }}</span></td>
            <td>{{ $t->assignee->name }}</td>
            <td><span class="chip">{{ ucfirst($t->status) }}</span></td>
            <td class="text-right">
                <form method="post" action="{{ route('admin.tasks.destroy', $t) }}">@csrf @method('DELETE')<button class="btn btn-sm btn-warn" type="submit">Delete</button></form>
            </td>
        </tr>
    @endforeach
    </tbody>
</table></div>
@endsection
