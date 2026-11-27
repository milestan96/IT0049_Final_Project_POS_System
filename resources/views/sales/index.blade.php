@extends('layouts.app')

@section('title', 'Sales history')

@section('content')
    <div class="page-head">
        <div><h1>Sales history</h1><p class="muted">Transactions include products, customer, staff, quantity, totals, and date.</p></div>
        <a class="button" href="{{ route('sales.create') }}">Record sale</a>
    </div>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Transaction</th><th>Product</th><th>Customer</th><th>Staff</th><th>Qty</th><th>Total</th><th>Date</th></tr></thead>
            <tbody>
            @forelse($sales as $sale)
                <tr>
                    <td><code>{{ $sale->transaction_number }}</code></td>
                    <td>{{ $sale->product->name }}<br><span class="muted">${{ number_format((float) $sale->unit_price, 2) }} each</span></td>
                    <td>{{ $sale->customer?->full_name ?? 'Walk-in' }}</td>
                    <td>{{ $sale->user->full_name }}</td>
                    <td>{{ $sale->quantity }}</td>
                    <td><strong>${{ number_format((float) $sale->total, 2) }}</strong><br><span class="muted">{{ ucfirst($sale->payment_method) }}</span></td>
                    <td>{{ $sale->sold_at->format('M j, Y g:i A') }}</td>
                </tr>
            @empty
                <tr><td colspan="7" class="muted">No sales have been recorded yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="pagination">{{ $sales->links() }}</div>
@endsection
