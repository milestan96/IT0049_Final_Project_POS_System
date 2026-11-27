<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Product;
use App\Models\Sale;
use App\Models\User;
use Illuminate\View\View;

class HomeController extends Controller
{
    public function index(): View
    {
        return view('pages.main.home', [
            'productCount' => Product::query()->count(),
            'customerCount' => Customer::query()->count(),
            'userCount' => User::query()->count(),
            'saleCount' => Sale::query()->count(),
        ]);
    }
}
