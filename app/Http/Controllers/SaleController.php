<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Product;
use App\Models\Sale;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SaleController extends Controller
{
    public function create(): View
    {
        $products = Product::query()->where('is_active', true)->where('stock', '>', 0)->orderBy('name')->get();
        $customers = Customer::query()->orderBy('full_name')->get();

        return view('sales.create', compact('products', 'customers'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'product_id' => ['required', 'integer', 'exists:products,id'],
            'customer_id' => ['nullable', 'integer', 'exists:customers,id'],
            'quantity' => ['required', 'integer', 'min:1'],
            'payment_method' => ['required', 'string', 'in:cash,card,other'],
            'amount_paid' => ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:99999999.99'],
        ]);

        $sale = DB::transaction(function () use ($validated) {
            $product = Product::query()->lockForUpdate()->findOrFail($validated['product_id']);

            if (! $product->is_active) {
                throw ValidationException::withMessages([
                    'product_id' => 'This product is archived and cannot be sold.',
                ]);
            }

            if ($validated['quantity'] > $product->stock) {
                throw ValidationException::withMessages([
                    'quantity' => "Only {$product->stock} unit(s) are in stock.",
                ]);
            }

            $unitPriceCents = (int) round((float) $product->price * 100);
            $totalCents = $unitPriceCents * $validated['quantity'];
            $amountPaidCents = (int) round((float) $validated['amount_paid'] * 100);

            if ($amountPaidCents < $totalCents) {
                throw ValidationException::withMessages([
                    'amount_paid' => 'Amount paid must cover the total price.',
                ]);
            }

            $product->decrement('stock', $validated['quantity']);

            return Sale::create([
                'transaction_number' => (string) Str::uuid(),
                'product_id' => $product->id,
                'customer_id' => $validated['customer_id'] ?? null,
                'user_id' => auth()->id(),
                'quantity' => $validated['quantity'],
                'unit_price' => number_format($unitPriceCents / 100, 2, '.', ''),
                'subtotal' => number_format($totalCents / 100, 2, '.', ''),
                'discount' => '0.00',
                'total' => number_format($totalCents / 100, 2, '.', ''),
                'payment_method' => $validated['payment_method'],
                'amount_paid' => number_format($amountPaidCents / 100, 2, '.', ''),
                'change_amount' => number_format(($amountPaidCents - $totalCents) / 100, 2, '.', ''),
                'sold_at' => now(),
            ]);
        });

        return redirect()->route('sales.index')->with(
            'success',
            "Sale {$sale->transaction_number} recorded successfully."
        );
    }

    public function index(): View
    {
        $sales = Sale::query()
            ->with(['product', 'customer', 'user'])
            ->latest('sold_at')
            ->paginate(15);

        return view('sales.index', compact('sales'));
    }
}
