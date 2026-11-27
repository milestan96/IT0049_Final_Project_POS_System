<form class="card" method="POST" enctype="multipart/form-data" action="{{ isset($product) ? route('products.update', $product) : route('products.store') }}">
    @csrf
    @isset($product) @method('PUT') @endisset
    <div class="form-grid">
        <div class="field">
            <label for="name">Product name</label>
            <input id="name" name="name" maxlength="100" required value="{{ old('name', $product->name ?? '') }}">
        </div>
        <div class="field">
            <label for="sku">SKU</label>
            <input id="sku" name="sku" maxlength="255" required value="{{ old('sku', $product->sku ?? '') }}">
        </div>
        <div class="field">
            <label for="category">Category</label>
            <input id="category" name="category" required value="{{ old('category', $product->category ?? '') }}">
        </div>
        <div class="field">
            <label for="price">Price</label>
            <input id="price" type="number" name="price" step="0.01" min="0" max="99999999.99" required value="{{ old('price', $product->price ?? '') }}">
        </div>
        <div class="field">
            <label for="stock">Stock quantity</label>
            <input id="stock" type="number" name="stock" min="0" step="1" required value="{{ old('stock', $product->stock ?? 0) }}">
        </div>
        <div class="field">
            <label for="image">Product image (JPEG, PNG, or WebP; max 2 MB)</label>
            <input id="image" type="file" name="image" accept="image/jpeg,image/png,image/webp">
            @if(isset($product) && $product->image)
                <img class="thumb" src="{{ \Illuminate\Support\Facades\Storage::url($product->image) }}" alt="{{ $product->name }}">
            @endif
        </div>
        <div class="field full">
            <label for="description">Description</label>
            <textarea id="description" name="description">{{ old('description', $product->description ?? '') }}</textarea>
        </div>
    </div>
    <div class="actions" style="margin-top:20px">
        <button type="submit">{{ isset($product) ? 'Save changes' : 'Add product' }}</button>
        <a class="button secondary" href="{{ route('products.index') }}">Cancel</a>
    </div>
</form>
