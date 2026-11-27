@extends('layouts.main')
@section('title', 'Home')
@section('description', 'Welcome, manage CORP.')
@section('content')
<div>
    @include('component.header')
    @include('component.feedback')
    <div class="my-3 grid grid-cols-2 grid-rows-2 gap-2 md:grid-cols-4 md:grid-rows-none">
        <div class="card min-h-20 content-between gap-2 px-2.5 py-2.5 sm:min-h-[5.6rem] sm:px-3 sm:py-3">
            <span class="text-sm font-medium sm:text-base">Products:</span>
            <strong class="text-[1.4rem] leading-none font-semibold tabular-nums sm:text-[1.7rem]">{{ $productCount }}</strong>
        </div>
        <div class="card min-h-20 content-between gap-2 px-2.5 py-2.5 sm:min-h-[5.6rem] sm:px-3 sm:py-3">
            <span class="text-sm font-medium sm:text-base">Sales:</span>
            <strong class="text-[1.4rem] leading-none font-semibold tabular-nums sm:text-[1.7rem]">{{ $saleCount }}</strong>
        </div>
        <div class="card min-h-20 content-between gap-2 px-2.5 py-2.5 sm:min-h-[5.6rem] sm:px-3 sm:py-3">
            <span class="text-sm font-medium sm:text-base">Customers:</span>
            <strong class="text-[1.4rem] leading-none font-semibold tabular-nums sm:text-[1.7rem]">{{ $customerCount }}</strong>
        </div>
        <div class="card min-h-20 content-between gap-2 px-2.5 py-2.5 sm:min-h-[5.6rem] sm:px-3 sm:py-3">
            <span class="text-sm font-medium sm:text-base">Users:</span>
            <strong class="text-[1.4rem] leading-none font-semibold tabular-nums sm:text-[1.7rem]">{{ $userCount }}</strong>
        </div>
    </div>
    <h3 class="mb-1">Quick Actions:</h3>
    <div class="home-quick-actions animation_link-btn">
        <a href="{{ route('customers.index') }}" class="card quick_action-btn min-h-[4.08rem] flex-col justify-center gap-1.25 px-2 py-2.5 text-center md:w-[6.8rem] md:flex-none">
            <i class="fa-solid fa-users text-[1.19rem] text-white" aria-hidden="true"></i>
            <span class="text-[0.68rem] leading-snug font-medium text-white">Manage Customers</span>
        </a>
        <a href="{{ route('staff.index') }}" class="card quick_action-btn min-h-[4.08rem] flex-col justify-center gap-1.25 px-2 py-2.5 text-center md:w-[6.8rem] md:flex-none">
            <i class="fa-solid fa-user-group text-[1.19rem] text-white" aria-hidden="true"></i>
            <span class="text-[0.68rem] leading-snug font-medium text-white">Handle Users</span>
        </a>
        <a href="{{ route('products.index') }}" class="card quick_action-btn min-h-[4.08rem] flex-col justify-center gap-1.25 px-2 py-2.5 text-center md:w-[6.8rem] md:flex-none">
            <i class="fa-solid fa-box text-[1.19rem] text-white" aria-hidden="true"></i>
            <span class="text-[0.68rem] leading-snug font-medium text-white">Oversee Products</span>
        </a>
        <a href="{{ route('sales.create') }}" class="card quick_action-btn min-h-[4.08rem] flex-col justify-center gap-1.25 px-2 py-2.5 text-center md:w-[6.8rem] md:flex-none">
            <i class="fa-solid fa-cash-register text-[1.19rem] text-white" aria-hidden="true"></i>
            <span class="text-[0.68rem] leading-snug font-medium text-white">Record sales</span>
        </a>
    </div>
</div>
@endsection
