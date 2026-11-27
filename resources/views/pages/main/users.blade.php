@extends('layouts.main')
@section('title', 'Users')
@section('description', 'Registered users in our system.')
@section('content')
<div class="customer_user-page">
    @include('component.header', ['createUrl' => route('staff.create'), 'createLabel' => 'Add user'])
    @include('component.feedback')
    <div class="record-cards mt-3 grid min-w-0 items-start gap-3 md:grid-cols-2 md:gap-2" data-record-cards>
        @forelse($staff as $member)
            <div class="card min-w-0 grid-cols-[4rem_minmax(0,1fr)_auto] items-start gap-x-3 gap-y-0" data-record-card>
                @if($member->profile)
                    <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($member->profile) }}" alt="{{ $member->full_name }} profile" class="card-divider col-start-1 row-span-2 row-start-1 size-16 shrink-0 self-center rounded-md border object-cover">
                @else
                    <img src="{{ asset('img/default-profile.jpg') }}" alt="{{ $member->full_name }} profile" class="card-divider col-start-1 row-span-2 row-start-1 size-16 shrink-0 self-center rounded-md border object-cover">
                @endif
                <h4 class="col-start-2 row-start-1 min-w-0 self-center break-words leading-8">{{ $member->full_name }}</h4>
                <div class="col-start-3 row-start-1 flex shrink-0 items-center justify-end gap-0 self-center xl:gap-1">
                    <a href="{{ route('staff.edit', $member) }}" class="icon-action" title="Edit user" aria-label="Edit {{ $member->full_name }}"><i class="fa-solid fa-pen-to-square" aria-hidden="true"></i></a>
                    @if($member->id !== auth()->id())
                        <form method="POST" action="{{ route('staff.destroy', $member) }}" onsubmit="return confirm('Delete this user account? Users with sales history cannot be deleted.')">
                            @csrf @method('DELETE')<button type="submit" class="icon-action icon-action-danger" title="Delete user" aria-label="Delete {{ $member->full_name }}"><i class="fa-solid fa-trash-can" aria-hidden="true"></i></button>
                        </form>
                    @endif
                </div>
                <div class="col-span-2 col-start-2 row-start-2 min-w-0 break-words">
                    <p>{{ $member->username }}</p>
                    <p>{{ $member->role }}</p>
                </div>
            </div>
        @empty
            <p class="card col-span-full text-center">No user accounts found.</p>
        @endforelse
    </div>
    <div class="pagination">{{ $staff->links() }}</div>
</div>
@endsection
