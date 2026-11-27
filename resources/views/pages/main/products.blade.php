@extends('layouts.main')
@section('title', 'Products')
@section('description', 'Products and inventory in our system.')
@section('content')
<div class="customer_user-page">
    @include('component.header', ['createUrl' => route('products.create'), 'createLabel' => 'Add product'])
    @include('component.feedback')
    <div class="record-cards mt-3 grid min-w-0 items-start gap-3 md:grid-cols-2 md:gap-2" data-record-cards>
        @forelse($products as $product)
            <div class="card min-w-0 grid-cols-[4rem_minmax(0,1fr)_auto] items-start gap-x-3 gap-y-0" data-record-card>
                @if($product->image)
                    <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($product->image) }}" alt="{{ $product->name }}" class="card-divider col-start-1 row-span-2 row-start-1 size-16 shrink-0 self-center rounded-md border object-cover">
                @else
                    <div class="card-divider col-start-1 row-span-2 row-start-1 grid size-16 shrink-0 place-items-center self-center rounded-md border bg-[#d9dce1] text-3xl text-black" role="img" aria-label="No product image"><span aria-hidden="true">?</span></div>
                @endif
                <h4 class="col-start-2 row-start-1 min-w-0 self-center break-words leading-8">{{ $product->name }}</h4>
                <div class="col-start-3 row-start-1 flex shrink-0 items-center justify-end gap-0 self-center xl:gap-1">
                    <a href="{{ route('products.edit', $product) }}" class="icon-action" title="Edit product" aria-label="Edit {{ $product->name }}"><i class="fa-solid fa-pen-to-square" aria-hidden="true"></i></a>
                    <form method="POST" action="{{ route('products.destroy', $product) }}" onsubmit="return confirm('Delete this product? Products with sales history cannot be deleted.')">
                        @csrf @method('DELETE')<button type="submit" class="icon-action icon-action-danger" title="Delete product" aria-label="Delete {{ $product->name }}"><i class="fa-solid fa-trash-can" aria-hidden="true"></i></button>
                    </form>
                </div>
                <div class="col-span-2 col-start-2 row-start-2 min-w-0 break-words">
                    <p>${{ number_format((float) $product->price, 2) }}</p>
                    <p>{{ $product->stock_quantity }} in stock</p>
                </div>
            </div>
        @empty
            <p class="card col-span-full text-center">No products yet. Add a product to start tracking inventory.</p>
        @endforelse
    </div>
    <div class="pagination">{{ $products->links() }}</div>
</div>
@endsection
