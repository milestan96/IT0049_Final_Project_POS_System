@extends('layouts.main')

@section('title', 'Record sale')
@section('description', 'Choose a product and quantity to record a sale.')

@section('content')
    @include('component.header', ['backUrl' => route('sales.index'), 'backLabel' => 'Back to sales'])
    @include('component.feedback')
    @if($products->isEmpty())
        <div class="card grid justify-items-start gap-4 py-10"><h2>Nothing to sell yet</h2><p class="muted">No products with stock are available to sell.</p><a class="button" href="{{ route('products.create') }}">Add a product</a></div>
    @else
        <form class="card form-card p-5 sm:p-6" method="POST" action="{{ route('sales.store') }}" novalidate>
            @csrf
            <div class="mb-6 border-b border-slate-200 pb-4"><h2 class="text-xl">Sale details</h2><p class="muted mt-1">Customer details are optional for walk-in purchases.</p></div>
            <div class="form-grid">
                <div class="field full">
                    <label for="product_id">Product</label>
                    <select id="product_id" name="product_id" required aria-invalid="{{ $errors->has('product_id') ? 'true' : 'false' }}" @error('product_id') aria-describedby="product_id-error" @enderror>
                        <option value="">Select a product</option>
                        @foreach($products as $product)
                            <option value="{{ $product->id }}" data-price="{{ $product->price }}" data-stock="{{ $product->stock_quantity }}" @selected((string) old('product_id') === (string) $product->id)>
                                {{ $product->name }} — ${{ number_format((float) $product->price, 2) }} ({{ $product->stock_quantity }} in stock)
                            </option>
                        @endforeach
                    </select>
                    @error('product_id')<p id="product_id-error" class="field-error">{{ $message }}</p>@enderror
                </div>
                <div class="field">
                    <label for="customer_id">Customer (optional)</label>
                    <select id="customer_id" name="customer_id" aria-invalid="{{ $errors->has('customer_id') ? 'true' : 'false' }}" @error('customer_id') aria-describedby="customer_id-error" @enderror>
                        <option value="">Walk-in customer</option>
                        @foreach($customers as $customer)
                            <option value="{{ $customer->id }}" @selected((string) old('customer_id') === (string) $customer->id)>{{ $customer->full_name }}</option>
                        @endforeach
                    </select>
                    @error('customer_id')<p id="customer_id-error" class="field-error">{{ $message }}</p>@enderror
                </div>
                <div class="field">
                    <label for="quantity">Quantity</label>
                    <input id="quantity" type="number" name="quantity" min="1" step="1" required value="{{ old('quantity', 1) }}" aria-invalid="{{ $errors->has('quantity') ? 'true' : 'false' }}" aria-describedby="stock-hint @error('quantity') quantity-error @enderror">
                    <span id="stock-hint" class="muted">Select a product to check stock.</span>
                    @error('quantity')<p id="quantity-error" class="field-error">{{ $message }}</p>@enderror
                </div>
                <div class="field full mt-1 rounded-lg border border-slate-200 bg-slate-50 p-4">
                    <span class="text-xs font-semibold tracking-wider text-slate-500 uppercase">Sale total</span>
                    <span id="sale-total" class="text-3xl font-bold text-slate-800" aria-live="polite">$0.00</span>
                </div>
            </div>
            <div class="actions border-t border-slate-200 pt-5">
                <button class="button" type="submit">Complete sale</button>
                <a class="button secondary" href="{{ route('sales.index') }}">Cancel</a>
            </div>
        </form>
    @endif
@endsection
