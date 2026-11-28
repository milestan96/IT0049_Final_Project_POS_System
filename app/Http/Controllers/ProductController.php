<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class ProductController extends Controller
{
    public function index(): View
    {
        $products = Product::query()->orderBy('name')->paginate(10);

        return view('pages.main.products', compact('products'));
    }

    public function create(): View
    {
        return view('pages.products.create');
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $this->validationForInsertAndUpdate($request->all());

        if ($request->hasFile('image')) {
            $validated['image'] = $request->file('image')->store('products', 'public');
        }

        Product::create($validated);

        return redirect()->route('products.index')
            ->with('success', 'Product added successfully!');
    }

    public function edit(Product $product): View
    {
        return view('pages.products.edit', compact('product'));
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        $validated = $this->validationForInsertAndUpdate($request->all(), $product->id);

        if ($request->hasFile('image')) {
            if ($product->image) {
                Storage::disk('public')->delete($product->image);
            }

            $validated['image'] = $request->file('image')->store('products', 'public');
        }

        $product->update($validated);

        return redirect()->route('products.index')
            ->with('success', 'Product updated successfully!');
    }

    public function destroy(Product $product): RedirectResponse
    {
        if ($product->sales()->exists()) {
            return back()->with('error', 'This product has sales history and cannot be deleted.');
        }

        $product->delete();

        if ($product->image) {
            Storage::disk('public')->delete($product->image);
        }

        return redirect()->route('products.index')->with('success', 'Product deleted.');
    }
}
