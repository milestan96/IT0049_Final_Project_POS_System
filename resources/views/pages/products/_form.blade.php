<form class="card form-card" method="POST" enctype="multipart/form-data" action="{{ isset($product) ? route('products.update', $product) : route('products.store') }}" novalidate>
    @csrf
    @isset($product) @method('PUT') @endisset
    <div class="form-grid">
        <div class="field">
            <label for="name">Product name</label>
            <input id="name" name="name" minlength="2" maxlength="100" required value="{{ old('name', $product->name ?? '') }}" aria-invalid="{{ $errors->has('name') ? 'true' : 'false' }}" @error('name') aria-describedby="name-error" @enderror>
            @error('name')<p id="name-error" class="field-error">{{ $message }}</p>@enderror
        </div>
        <div class="field">
            <label for="price">Price</label>
            <input id="price" type="number" name="price" step="0.01" min="0" max="99999999.99" required value="{{ old('price', $product->price ?? '') }}" aria-invalid="{{ $errors->has('price') ? 'true' : 'false' }}" @error('price') aria-describedby="price-error" @enderror>
            @error('price')<p id="price-error" class="field-error">{{ $message }}</p>@enderror
        </div>
        <div class="field">
            <label for="stock_quantity">Stock quantity</label>
            <input id="stock_quantity" type="number" name="stock_quantity" min="0" max="2147483647" step="1" required value="{{ old('stock_quantity', $product->stock_quantity ?? 0) }}" aria-invalid="{{ $errors->has('stock_quantity') ? 'true' : 'false' }}" @error('stock_quantity') aria-describedby="stock-quantity-error" @enderror>
            @error('stock_quantity')<p id="stock-quantity-error" class="field-error">{{ $message }}</p>@enderror
        </div>
        <div class="field">
            <label for="image">Product image <span class="font-normal text-slate-500">(optional)</span></label>
            <input id="image" type="file" name="image" accept=".jpg,.jpeg,.png,.webp,image/jpeg,image/png,image/webp" data-image-input data-image-target="product-image-preview" aria-invalid="{{ $errors->has('image') ? 'true' : 'false' }}" aria-describedby="image-help @error('image') image-error @enderror">
            <p id="image-help" class="muted text-xs">JPEG, PNG, or WebP. Maximum size: 2 MB.</p>
            @error('image')<p id="image-error" class="field-error">{{ $message }}</p>@enderror
            <img id="product-image-preview" class="mt-2 size-24 rounded-lg border border-slate-300 object-cover" @if(isset($product) && $product->image) src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url($product->image) }}" @else hidden @endif alt="Product image preview">
        </div>
    </div>
    <div class="actions mt-7 border-t border-slate-200 pt-5">
        <button class="button" type="submit">{{ isset($product) ? 'Save changes' : 'Add product' }}</button>
        <a class="button secondary" href="{{ route('products.index') }}">Cancel</a>
    </div>
</form>
