@extends('layouts.app')

@section('title', 'Staff')

@section('content')
    <div class="page-head">
        <div><h1>Staff</h1><p class="muted">Manage login accounts and staff profiles.</p></div>
        <a class="button" href="{{ route('staff.create') }}">Add staff member</a>
    </div>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Staff member</th><th>Username</th><th>Email</th><th>Role</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
            @forelse($staff as $member)
                <tr>
                    <td><div class="profile">
                        @if($member->avatar)<img src="{{ \Illuminate\Support\Facades\Storage::url($member->avatar) }}" alt="{{ $member->full_name }}">
                        @else<span class="profile-placeholder" aria-hidden="true">{{ strtoupper(substr($member->full_name, 0, 1)) }}</span>@endif
                        <strong>{{ $member->full_name }}</strong>
                    </div></td>
                    <td>{{ $member->username }}</td><td>{{ $member->email }}</td><td>{{ ucfirst($member->role) }}</td>
                    <td><span class="badge {{ $member->is_active ? '' : 'off' }}">{{ $member->is_active ? 'Active' : 'Archived' }}</span></td>
                    <td><div class="actions">
                        <a class="button secondary small" href="{{ route('staff.edit', $member) }}">Edit</a>
                        @if($member->is_active && $member->id !== auth()->id())
                            <form method="POST" action="{{ route('staff.destroy', $member) }}" onsubmit="return confirm('Archive this staff account?')">
                                @csrf @method('DELETE')<button class="danger small" type="submit">Archive</button>
                            </form>
                        @elseif(!$member->is_active)
                            <form method="POST" action="{{ route('staff.restore', $member) }}">@csrf @method('PATCH')<button class="small" type="submit">Restore</button></form>
                        @endif
                    </div></td>
                </tr>
            @empty
                <tr><td colspan="6" class="muted">No staff accounts found.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="pagination">{{ $staff->links() }}</div>
@endsection
