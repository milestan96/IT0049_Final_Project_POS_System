<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class CustomerController extends Controller
{
    public function index(): View
    {
        $customers = Customer::query()->orderBy('full_name')->paginate(10);

        return view('pages.main.customers', compact('customers'));
    }

    public function create(): View
    {
        return view('pages.customers.create');
    }

    public function store(Request $request): RedirectResponse
    {
        Customer::create($request->validate($this->rules()));

        return redirect()->route('customers.index')->with('success', 'Customer added.');
    }

    public function edit(Customer $customer): View
    {
        return view('pages.customers.edit', compact('customer'));
    }

    public function update(Request $request, Customer $customer): RedirectResponse
    {
        $customer->update($request->validate($this->rules($customer)));

        return redirect()->route('customers.index')->with('success', 'Customer updated.');
    }

    public function destroy(Customer $customer): RedirectResponse
    {
        if ($customer->sales()->exists()) {
            return back()->with('error', 'This customer has sales history and cannot be deleted.');
        }

        $customer->delete();

        return redirect()->route('customers.index')->with('success', 'Customer deleted.');
    }

    private function rules(?Customer $customer = null): array
    {
        return [
            'full_name' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'max:100', Rule::unique('customers')->ignore($customer)],
            'phone' => ['nullable', 'string', 'max:20'],
        ];
    }
}
