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
            <td><strong>{{ $u->name }}</strong>@if ($u->is(auth()->user())) <span class="chip">You</span>@endif</td>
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
                <div class="check"><input id="ap-{{ $u->id }}" type="checkbox" name="is_approved" value="1" form="{{ $fid }}" @checked($u->is_approved)><label for="ap-{{ $u->id }}">Approved</label></div>
            </td>
            <td>
                <form id="{{ $fid }}" method="post" action="{{ route('admin.users.update', $u) }}">@csrf @method('PATCH')<button class="btn btn-sm" type="submit">Save</button></form>
            </td>
        </tr>
    @endforeach
    </tbody>
</table></div>
{{ $users->links() }}
@endsection
