<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Product;
use App\Models\Sale;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SaleController extends Controller
{
    public function create(): View
    {
        $products = Product::query()->where('stock_quantity', '>', 0)->orderBy('name')->get();
        $customers = Customer::query()->orderBy('full_name')->get();

        return view('pages.sales.create', compact('products', 'customers'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'customer_id' => ['nullable', 'integer', 'exists:customers,id'],
            'quantity' => ['required', 'integer', 'min:1'],
        ]);

        $sale = DB::transaction(function () use ($validated): Sale {
            $product = Product::query()->lockForUpdate()->findOrFail($validated['product_id']);

            if ($validated['quantity'] > $product->stock_quantity) {
                throw ValidationException::withMessages([
                    'quantity' => "Only {$product->stock_quantity} unit(s) are in stock.",
                ]);
            }

            $unitPriceCents = (int) round((float) $product->price * 100);
            $totalCents = $unitPriceCents * $validated['quantity'];

            if ($totalCents > 9999999999) {
                throw ValidationException::withMessages([
                    'quantity' => 'The sale total cannot exceed 99,999,999.99.',
                ]);
            }

            $product->decrement('stock_quantity', $validated['quantity']);

            return Sale::create([
                'product_id' => $product->id,
                'customer_id' => $validated['customer_id'] ?? null,
                'sold_by' => auth()->id(),
                'quantity' => $validated['quantity'],
                'total_price' => number_format($totalCents / 100, 2, '.', ''),
            ]);
        });

        return redirect()->route('sales.index')->with(
            'success',
            "Sale #{$sale->id} recorded successfully."
        );
    }

    public function index(): View
    {
        $sales = Sale::query()
            ->with(['product', 'customer', 'user'])
            ->orderBy('id')
            ->paginate(15);

        return view('pages.main.sales', compact('sales'));
    }
}
