<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(): View
    {
        return view('admin.users', [
            'users' => User::orderBy('is_approved')
                ->orderBy('name')
                ->simplePaginate(20),
        ]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $data = $request->validate([
            'role' => ['required', Rule::in([User::ROLE_OWNER, User::ROLE_STAFF])],
            'is_approved' => ['required', 'boolean'],
        ]);

        if ($user->is($request->user()) && ($data['role'] !== User::ROLE_OWNER || ! $request->boolean('is_approved'))) {
            return back()->with('error', 'You cannot remove your own Owner/Admin access.');
        }

        $user->role = $data['role'];
        $user->is_approved = $request->boolean('is_approved');
        $user->save();

        ActivityLog::record('user.update', "Set {$user->email} to {$user->roleLabel()}, ".($user->is_approved ? 'approved' : 'not approved'), ['user' => $user->id]);

        return back()->with('status', "Saved changes for {$user->name}.");
    }
}
