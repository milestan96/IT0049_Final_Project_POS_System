@extends('layouts.main')

@section('title', 'Sales')
@section('description', 'Recorded transactions in our system.')

@section('content')
    @include('component.header', ['createUrl' => route('sales.create'), 'createLabel' => 'Record sale'])
    @include('component.feedback')
    <div class="sales-cards mt-3 grid min-w-0 items-start gap-3 md:grid-cols-2 md:gap-2 xl:hidden" data-sales-cards>
        @forelse($sales as $sale)
            <article class="card sales-card min-w-0 grid-cols-[auto_minmax(0,1fr)] overflow-hidden p-0" data-sale-id="{{ $sale->id }}" aria-label="Transaction #{{ $sale->id }}">
                <div class="flex min-w-0 items-center justify-center py-2 pl-3 pr-2">
                    <span class="text-center text-sm font-semibold whitespace-nowrap">#{{ $sale->id }}</span>
                </div>
                <div class="flex min-w-0 flex-col px-2 py-2">
                    <dl class="sales-card-fields">
                        <div>
                            <dt>Product:</dt>
                            <dd class="sale-product-name break-words font-medium">{{ $sale->product->name }}</dd>
                        </div>
                        <div>
                            <dt>Customer:</dt>
                            <dd class="break-words">{{ $sale->customer?->full_name ?? 'Walk-in' }}</dd>
                        </div>
                        <div>
                            <dt>Staff:</dt>
                            <dd class="break-words">{{ $sale->user->full_name }}</dd>
                        </div>
                    </dl>
                    <details class="relative mt-2 pb-9" data-sale-details>
                        <summary class="card-divider cursor-pointer rounded-sm border-t pt-2 font-medium focus-visible:outline-2 focus-visible:outline-offset-4 focus-visible:outline-slate-700"><i class="sales-details-icon fa-solid fa-chevron-down text-xs transition-transform duration-200 motion-reduce:transition-none" aria-hidden="true"></i><span>Details</span><span class="sr-only"> for transaction #{{ $sale->id }}</span></summary>
                        <dl class="sales-card-fields mb-2">
                            <div>
                                <dt>Quantity:</dt>
                                <dd class="break-words">{{ $sale->quantity }}</dd>
                            </div>
                            <div>
                                <dt>Total:</dt>
                                <dd class="break-words font-semibold">${{ number_format((float) $sale->total_price, 2) }}</dd>
                            </div>
                            <div>
                                <dt>Date:</dt>
                                <dd class="break-words">{{ $sale->created_at->format('M j, Y g:i A') }}</dd>
                            </div>
                        </dl>
                    </details>
                </div>
            </article>
        @empty
            <div class="card min-w-0"><p class="muted">No sales have been recorded yet.</p></div>
        @endforelse
    </div>
    <div class="table-wrap hidden xl:block">
        <table>
            <thead><tr><th>Transaction</th><th>Product</th><th>Customer</th><th>Staff</th><th>Qty</th><th>Total</th><th>Date</th></tr></thead>
            <tbody>
            @forelse($sales as $sale)
                <tr>
                    <td class="font-semibold">#{{ $sale->id }}</td>
                    <td>{{ $sale->product->name }}</td>
                    <td>{{ $sale->customer?->full_name ?? 'Walk-in' }}</td>
                    <td>{{ $sale->user->full_name }}</td>
                    <td>{{ $sale->quantity }}</td>
                    <td><strong>${{ number_format((float) $sale->total_price, 2) }}</strong></td>
                    <td>{{ $sale->created_at->format('M j, Y g:i A') }}</td>
                </tr>
            @empty
                <tr><td colspan="7" class="muted">No sales have been recorded yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="pagination">{{ $sales->links() }}</div>
@endsection
