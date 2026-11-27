
@extends('layouts.app')

@section('title', 'Products')

@section('content')
    <div class="page-head">
        <div><h1>Products</h1><p class="muted">Manage the catalog and inventory.</p></div>
        <a class="button" href="{{ route('products.create') }}">Add product</a>
    </div>
    <div class="table-wrap">
        <table>
            <thead><tr><th>Image</th><th>Product</th><th>SKU / category</th><th>Price</th><th>Stock</th><th>Status</th><th>Actions</th></tr></thead>
            <tbody>
            @forelse($products as $product)
                <tr>
                    <td>@if($product->image)<img class="thumb" src="{{ \Illuminate\Support\Facades\Storage::url($product->image) }}" alt="{{ $product->name }}">@else<span class="muted">—</span>@endif</td>
                    <td><strong>{{ $product->name }}</strong><br><span class="muted">{{ $product->description }}</span></td>
                    <td>{{ $product->sku }}<br><span class="muted">{{ $product->category }}</span></td>
                    <td>${{ number_format((float) $product->price, 2) }}</td>
                    <td>{{ $product->stock }}</td>
                    <td><span class="badge {{ $product->is_active ? '' : 'off' }}">{{ $product->is_active ? 'Active' : 'Archived' }}</span></td>
                    <td><div class="actions">
                        <a class="button secondary small" href="{{ route('products.edit', $product) }}">Edit</a>
                        @if($product->is_active)
                            <form method="POST" action="{{ route('products.destroy', $product) }}" onsubmit="return confirm('Archive this product? Past sales will remain in history.')">
                                @csrf @method('DELETE')<button class="danger small" type="submit">Archive</button>
                            </form>
                        @else
                            <form method="POST" action="{{ route('products.restore', $product) }}">@csrf @method('PATCH')<button class="small" type="submit">Restore</button></form>
                        @endif
                    </div></td>
                </tr>
            @empty
                <tr><td colspan="7" class="muted">No products yet. Add one to start tracking inventory.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    <div class="pagination">{{ $products->links() }}</div>
@endsection
