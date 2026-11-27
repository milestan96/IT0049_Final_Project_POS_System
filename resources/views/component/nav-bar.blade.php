<nav id="main-nav" class="fixed right-0 z-30 grid h-full w-6/10 translate-x-full grid-rows-[70px_2px_minmax(0,1fr)_auto] bg-radial from-slate-800 to-slate-900 p-3 text-center text-white duration-300 md:w-4/10 lg:left-0 lg:right-auto lg:w-3/10 lg:translate-x-0 xl:w-2/10" aria-label="Main navigation" data-open="false">
    <button type="button" class="absolute left-2 top-2 lg:hidden" id="close-nav" aria-label="Close navigation"><i class="fa-solid fa-xmark" aria-hidden="true"></i></button>
    <div class="flex items-center justify-center"><h2 class="sidebar-brand">{{ config('app.name', 'CORP') }}</h2></div>
    <div class="mx-2 bg-white md:mx-5"></div>
    <div class="sidebar-links flex min-h-0 flex-col items-center gap-3 overflow-y-auto py-4">
        <a href="{{ route('home') }}" class="w-8/10 rounded-lg p-1 transition-colors duration-100 hover:bg-slate-700" @if(request()->routeIs('home')) aria-current="page" @endif>Home</a>
        <a href="{{ route('about') }}" class="w-8/10 rounded-lg p-1 transition-colors duration-100 hover:bg-slate-700" @if(request()->routeIs('about')) aria-current="page" @endif>About</a>
        <a href="{{ route('customers.index') }}" class="w-8/10 rounded-lg p-1 transition-colors duration-100 hover:bg-slate-700" @if(request()->routeIs('customers.*')) aria-current="page" @endif>Customers</a>
        <a href="{{ route('staff.index') }}" class="w-8/10 rounded-lg p-1 transition-colors duration-100 hover:bg-slate-700" @if(request()->routeIs('staff.*')) aria-current="page" @endif>Users</a>
        <a href="{{ route('products.index') }}" class="w-8/10 rounded-lg p-1 transition-colors duration-100 hover:bg-slate-700" @if(request()->routeIs('products.*')) aria-current="page" @endif>Products</a>
        <a href="{{ route('sales.index') }}" class="w-8/10 rounded-lg p-1 transition-colors duration-100 hover:bg-slate-700" @if(request()->routeIs('sales.*')) aria-current="page" @endif>Sales</a>
    </div>
    <div class="min-w-0 border-t border-white/20 pt-3">
        <div class="sidebar-account flex min-w-0 items-center">
            <a href="{{ route('staff.edit', auth()->user()) }}" class="sidebar-account-link flex min-w-0 flex-1 items-center rounded-md p-2 text-left transition-colors duration-100 hover:bg-slate-700 focus-visible:bg-slate-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white motion-reduce:transition-none" aria-label="Account information for {{ auth()->user()->full_name }}" title="Account information">
                @if(auth()->user()->profile)
                    <img src="{{ \Illuminate\Support\Facades\Storage::disk('public')->url(auth()->user()->profile) }}" class="sidebar-avatar shrink-0 rounded-md border border-slate-600 object-cover" alt="">
                @else
                    <img src="{{ asset('img/default-profile.jpg') }}" class="sidebar-avatar shrink-0 rounded-md border border-slate-600 object-cover" alt="">
                @endif
                <span class="min-w-0"><span class="sidebar-account-name block font-medium">{{ auth()->user()->full_name }}</span><span class="sidebar-account-role block text-slate-300">{{ auth()->user()->role }}</span></span>
            </a>
            <form method="POST" action="{{ route('logout') }}" class="shrink-0">
                @csrf
                <button type="submit" class="inline-flex size-8 cursor-pointer items-center justify-center rounded-md transition-colors duration-100 hover:bg-slate-700 focus-visible:bg-slate-700 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white motion-reduce:transition-none" title="Logout" aria-label="Logout"><i class="fa fa-sign-out" aria-hidden="true"></i><span class="sr-only">Logout</span></button>
            </form>
        </div>
    </div>
</nav>
