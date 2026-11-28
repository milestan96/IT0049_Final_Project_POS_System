<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @fonts('montserrat')
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <title>{{ config('app.name', 'CORP') }} - @yield('title', 'Log In')</title>
</head>
<body class="bg-white text-black">
    <a href="#main-content" class="sr-only focus:not-sr-only focus:fixed focus:left-3 focus:top-3 focus:z-50 focus:bg-white focus:p-3">Skip to sign in</a>
    <div class="flex min-h-svh w-full px-4 lg:px-0">
        <aside class="hidden min-w-0 items-center justify-center bg-radial-[at_bottom] from-slate-800 to-slate-900 lg:flex lg:w-7/10" aria-label="{{ config('app.name', 'CORP') }}">
            <div class="grid min-w-0 gap-2 px-6 text-center">
                <span class="break-words text-[clamp(2.5rem,5vw,4rem)] font-semibold text-white">{{ config('app.name', 'CORP') }}</span>
                <span class="text-xs tracking-[0.2em] text-slate-300 uppercase">Point of sale manager</span>
            </div>
        </aside>
        <main id="main-content" class="mx-auto flex min-h-svh min-w-0 w-full max-w-lg flex-col lg:mx-0 lg:w-3/10 lg:max-w-none lg:justify-start lg:border-l lg:border-slate-300 lg:px-6">
            <div class="flex shrink-0 items-center justify-start gap-3 pt-[clamp(2rem,6svh,4rem)] pb-4 lg:min-h-[20svh] lg:justify-center lg:py-6">
                <div class="flex size-[70px] shrink-0 items-center justify-center rounded-xl bg-radial-[at_center] from-slate-700 to-slate-900 text-4xl font-semibold text-white uppercase shadow-sm" role="img" aria-label="{{ config('app.name', 'CORP') }} logo"><span aria-hidden="true">{{ mb_substr(config('app.name', 'CORP'), 0, 1) }}</span></div>
                <div class="min-w-0 lg:text-center lg:hidden">
                    <span class="block break-words text-2xl font-semibold text-slate-800">{{ config('app.name', 'CORP') }}</span>
                    <span class="block text-[0.625rem] tracking-[0.15em] text-slate-500 uppercase sm:text-xs">Point of sale manager</span>
                </div>
            </div>
            @yield('content')
        </main>
    </div>
</body>
</html>
