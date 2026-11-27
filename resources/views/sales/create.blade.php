@extends('layouts.app')

@section('title', 'Record sale')

@section('content')
    <div class="page-head">
        <div><h1>Record a sale</h1><p class="muted">Stock is checked and deducted when the sale is saved.</p></div>
        <a class="button secondary" href="{{ route('sales.index') }}">Sales history</a>
    </div>
    @if($products->isEmpty())
        <div class="card"><p>No active products with stock are available to sell.</p><a class="button" href="{{ route('products.create') }}">Add a product</a></div>
    @else
        <form class="card" method="POST" action="{{ route('sales.store') }}">
            @csrf
            <div class="form-grid">
                <div class="field full">
                    <label for="product_id">Product</label>
                    <select id="product_id" name="product_id" required>
                        <option value="">Select a product</option>
                        @foreach($products as $product)
                            <option value="{{ $product->id }}" data-price="{{ $product->price }}" data-stock="{{ $product->stock }}" @selected((string) old('product_id') === (string) $product->id)>
                                {{ $product->name }} — ${{ number_format((float) $product->price, 2) }} ({{ $product->stock }} in stock)
                            </option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label for="customer_id">Customer (optional)</label>
                    <select id="customer_id" name="customer_id">
                        <option value="">Walk-in customer</option>
                        @foreach($customers as $customer)
                            <option value="{{ $customer->id }}" @selected((string) old('customer_id') === (string) $customer->id)>{{ $customer->full_name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="field">
                    <label for="quantity">Quantity</label>
                    <input id="quantity" type="number" name="quantity" min="1" step="1" required value="{{ old('quantity', 1) }}">
                    <span id="stock-hint" class="muted"></span>
                </div>
                <div class="field">
                    <label for="payment_method">Payment method</label>
                    <select id="payment_method" name="payment_method" required>
                        <option value="cash" @selected(old('payment_method', 'cash') === 'cash')>Cash</option>
                        <option value="card" @selected(old('payment_method') === 'card')>Card</option>
                        <option value="other" @selected(old('payment_method') === 'other')>Other</option>
                    </select>
                </div>
                <div class="field">
                    <label for="amount_paid">Amount paid</label>
                    <input id="amount_paid" type="number" name="amount_paid" min="0" max="99999999.99" step="0.01" required value="{{ old('amount_paid', '0.00') }}" @if(old('amount_paid') !== null) data-edited="true" @endif>
                    <span id="sale-total" class="muted">Sale total: $0.00</span>
                </div>
            </div>
            <div class="actions" style="margin-top:20px">
                <button type="submit">Complete sale</button>
                <a class="button secondary" href="{{ route('sales.index') }}">Cancel</a>
            </div>
        </form>
        <script>
            (() => {
                const product = document.getElementById('product_id');
                const quantity = document.getElementById('quantity');
                const paid = document.getElementById('amount_paid');
                const totalLabel = document.getElementById('sale-total');
                const stockHint = document.getElementById('stock-hint');
                const update = () => {
                    const option = product.options[product.selectedIndex];
                    const total = Number(option.dataset.price || 0) * Number(quantity.value || 0);
                    totalLabel.textContent = `Sale total: $${total.toFixed(2)}`;
                    stockHint.textContent = option.dataset.stock ? `${option.dataset.stock} available` : '';
                    if (!paid.dataset.edited) paid.value = total.toFixed(2);
                };
                paid.addEventListener('input', () => { paid.dataset.edited = 'true'; });
                product.addEventListener('change', update);
                quantity.addEventListener('input', update);
                update();
            })();
        </script>
    @endif
@endsection
