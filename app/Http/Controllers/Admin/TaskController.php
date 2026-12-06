<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Task;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TaskController extends Controller
{
    public function index(): View
    {
        return view('admin.tasks', [
            'tasks' => Task::with(['assignee', 'assigner'])->latest()->get(),
            'staff' => User::where('role', User::ROLE_STAFF)->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'title' => 'required|string|max:255',
            'description' => 'nullable|string',
            'priority' => 'required|in:low,normal,high',
            'assigned_to' => 'required|exists:users,id',
        ]);

        Task::create($data + ['assigned_by' => $request->user()->id]);
        return back()->with('status', 'Task assigned.');
    }

    public function destroy(Task $task)
    {
        $task->delete();
        return back()->with('status', 'Task removed.');
    }
}
