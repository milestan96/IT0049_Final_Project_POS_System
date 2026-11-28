<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @fonts('montserrat')
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.7.2/css/all.min.css">
    <title>{{ config('app.name', 'CORP') }} - @yield('title', 'Home')</title>
</head>
<body class="overflow-x-hidden bg-gray-100" data-card-borders="{{ request()->query('preview') === 'cards' && request()->query('card_borders') === 'none' ? 'none' : 'subtle' }}">
    <a href="#main-content" class="sr-only focus:not-sr-only focus:fixed focus:left-3 focus:top-3 focus:z-50 focus:bg-white focus:p-3">Skip to content</a>
    @auth
        @include('component.nav-bar')
        <button type="button" id="ui-backdrop-nav" class="fixed inset-0 z-20 h-full w-full bg-black/10 opacity-0 backdrop-blur-md transition-opacity pointer-events-none lg:hidden" aria-label="Close navigation" hidden></button>
    @endauth
    <section class="@auth grid min-h-screen grid-rows-[1fr_180px] duration-300 lg:absolute lg:right-0 lg:w-7/10 xl:w-8/10 @else mx-auto flex min-h-screen w-full max-w-lg items-center @endauth">
        <main id="main-content" class="w-full min-w-0 bg-gray-100 p-3 @guest py-10 @endguest">
            @auth
                @if(request()->query('preview') === 'cards')
                    @include('component.card-preview')
                @endif
            @endauth
            @yield('content')
        </main>
        @auth
            @include('component.footer')
        @endauth
    </section>
</body>
</html>
