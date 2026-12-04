@extends('layouts.app')
@section('title', 'Users')

@section('content')
<div class="page-head">
    <h1>Users</h1>
    <p>New accounts start as Farm Staff and cannot open the dashboard until you approve them. Owner/Admins can also manage content and see analytics.</p>
</div>

<div class="table-wrap"><table class="data">
    <thead><tr><th>Person</th><th>Email</th><th>Last sign-in</th><th>Role</th><th>Dashboard access</th><th></th></tr></thead>
    <tbody>
    @foreach ($users as $u)
        @php($fid = 'user-'.$u->id)
        <tr>
            <td><strong>{{ $u->name }}</strong>@if ($u->is(auth()->user())) <span class="chip">You</span>@endif @unless ($u->is_approved)<span class="chip chip-warn">Pending</span>@endunless</td>
            <td>{{ $u->email }} @unless ($u->hasVerifiedEmail())<span class="chip chip-warn">Unverified</span>@endunless</td>
            <td class="nowrap">{{ $u->last_login_at?->diffForHumans() ?? 'Never' }}</td>
            <td>
                <label class="visually-hidden" for="role-{{ $u->id }}">Role for {{ $u->name }}</label>
                <select id="role-{{ $u->id }}" name="role" form="{{ $fid }}">
                    <option value="staff" @selected($u->role === 'staff')>Farm Staff</option>
                    <option value="owner" @selected($u->role === 'owner')>Owner/Admin</option>
                </select>
            </td>
            <td>
                <input type="hidden" name="is_approved" value="0" form="{{ $fid }}">
                <label for="ap-{{ $u->id }}" class="inline-flex min-h-9 items-center gap-2.5 cursor-pointer select-none whitespace-nowrap">
                    <input id="ap-{{ $u->id }}" type="checkbox" name="is_approved" value="1" form="{{ $fid }}" @checked($u->is_approved) class="peer sr-only">
                    <span aria-hidden="true" class="relative inline-flex h-6 w-11 shrink-0 items-center rounded-full bg-gray-300 transition-colors peer-checked:bg-emerald-700 peer-focus-visible:outline peer-focus-visible:outline-2 peer-focus-visible:outline-offset-2 peer-focus-visible:outline-emerald-700 after:content-[''] after:absolute after:top-0.5 after:left-0.5 after:h-5 after:w-5 after:rounded-full after:bg-white after:shadow-sm after:transition-transform peer-checked:after:translate-x-5"></span>
                    <span class="hidden peer-checked:inline text-sm font-semibold text-emerald-800">Approved</span>
                    <span class="inline peer-checked:hidden text-sm font-medium text-gray-600">No access</span>
                </label>
            </td>
            <td>
                <form id="{{ $fid }}" method="post" action="{{ route('admin.users.update', $u) }}" data-approval-form data-user-name="{{ $u->name }}" data-current-approved="{{ $u->is_approved ? '1' : '0' }}">@csrf @method('PATCH')<button class="btn btn-sm" type="submit">Save</button></form>
            </td>
        </tr>
    @endforeach
    </tbody>
</table></div>
<dialog id="approval-dialog" class="form-card" aria-labelledby="approval-dialog-title">
    <h2 id="approval-dialog-title">Confirm dashboard approval</h2>
    <p id="approval-dialog-message" class="mt-1"></p>
    <div class="form-actions">
        <button class="btn" type="button" data-approval-cancel>Cancel</button>
        <button class="btn btn-primary" type="button" data-approval-confirm>Approve access</button>
    </div>
</dialog>
{{ $users->links() }}
@endsection
