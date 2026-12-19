<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Task;
use App\Models\User;
use App\Services\CoraAssistantService;
use Illuminate\Http\JsonResponse;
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

    public function suggest(CoraAssistantService $assistant): JsonResponse
    {
        $result = $assistant->suggestMaintenanceTasks();

        return response()->json([
            'ok' => true,
            'tasks' => $result['tasks'],
            'source' => $result['source'],
            'note' => $result['note'],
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

        $task = Task::create($data + ['assigned_by' => $request->user()->id]);
        $task->load(['assignee', 'assigner']);

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'task' => [
                    'id' => $task->id,
                    'title' => $task->title,
                    'description' => $task->description,
                    'priority' => $task->priority,
                    'status' => $task->status ?? 'pending',
                    'assignee_name' => $task->assignee?->name ?? '–',
                    'delete_url' => route('admin.tasks.destroy', $task),
                ],
            ], 201);
        }

        return back()->with('status', 'Task assigned.');
    }

    public function destroy(Task $task)
    {
        $task->delete();
        return back()->with('status', 'Task removed.');
    }
}
