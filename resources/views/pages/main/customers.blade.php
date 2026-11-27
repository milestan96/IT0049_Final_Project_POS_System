@extends('layouts.main')
@section('title', 'Customers')
@section('description', 'Registered customers in our system.')
@section('content')
<div class="customer_user-page">
    @include('component.header', ['createUrl' => route('customers.create'), 'createLabel' => 'Add customer'])
    @include('component.feedback')
    <div class="record-cards mt-3 grid min-w-0 items-start gap-3 md:grid-cols-2 md:gap-2" data-record-cards>
        @forelse($customers as $customer)
            <div class="card min-w-0 grid-cols-[minmax(0,1fr)_auto] gap-x-3 gap-y-0" data-record-card>
                <h4 class="min-w-0 self-center break-words leading-8">{{ $customer->full_name }}</h4>
                <div class="flex shrink-0 items-center justify-end gap-0 self-center xl:gap-1">
                    <a href="{{ route('customers.edit', $customer) }}" class="icon-action" title="Edit customer" aria-label="Edit {{ $customer->full_name }}"><i class="fa-solid fa-pen-to-square" aria-hidden="true"></i></a>
                    <form method="POST" action="{{ route('customers.destroy', $customer) }}" onsubmit="return confirm('Delete this customer?')">
                        @csrf @method('DELETE')<button type="submit" class="icon-action icon-action-danger" title="Delete customer" aria-label="Delete {{ $customer->full_name }}"><i class="fa-solid fa-trash-can" aria-hidden="true"></i></button>
                    </form>
                </div>
                <div class="col-span-full min-w-0 break-words">
                    <p>{{ $customer->email }}</p>
                    <p>{{ $customer->phone ?: '—' }}</p>
                </div>
            </div>
        @empty
            <p class="card col-span-full text-center">No customers have been added.</p>
        @endforelse
    </div>
    <div class="pagination">{{ $customers->links() }}</div>
</div>
@endsection
