<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Models\Task;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TaskController extends Controller
{
    public function index(): View
    {
        return view('dashboard.tasks', [
            'tasks' => Task::where('assigned_to', auth()->id())->latest()->get(),
        ]);
    }

    public function update(Request $request, Task $task)
    {
        $request->validate(['status' => 'required|in:checked,done']);
        
        $update = ['status' => $request->status];
        if ($request->status === 'checked') $update['checked_at'] = now();
        if ($request->status === 'done') $update['completed_at'] = now();
        
        $task->update($update);
        return back()->with('status', 'Task updated.');
    }
}
