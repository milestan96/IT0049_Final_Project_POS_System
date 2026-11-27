@extends('layouts.app')

@section('title', 'Customers')

@section('content')
    <div class="page-head">
        <div><h1>Customers</h1><p class="muted">Customer details are optional when recording a sale.</p></div>
        <a class="button" href="{{ route('customers.create') }}">Add customer</a>
    </div>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Name</th><th>Email</th><th>Phone</th><th>Actions</th></tr></thead>
            <tbody>
            @forelse($customers as $customer)
                <tr>
                    <td>{{ $customer->full_name }}</td><td>{{ $customer->email }}</td><td>{{ $customer->phone ?: '—' }}</td>
                    <td><div class="actions">
                        <a class="button secondary small" href="{{ route('customers.edit', $customer) }}">Edit</a>
                        <form method="POST" action="{{ route('customers.destroy', $customer) }}" onsubmit="return confirm('Delete this customer?')">
                            @csrf @method('DELETE')<button class="danger small" type="submit">Delete</button>
                        </form>
                    </div></td>
                </tr>
            @empty
                <tr><td colspan="4" class="muted">No customers have been added.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="pagination">{{ $customers->links() }}</div>
@endsection
