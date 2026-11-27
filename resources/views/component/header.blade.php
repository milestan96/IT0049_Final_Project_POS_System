<div class="headers col-span-full">
    <div class="min-w-0">
        <h1 class="-mb-1">@yield('title')</h1>
        <p class="italic">@yield('description')</p>
    </div>
    <div class="flex items-center justify-center gap-0">
        @isset($createUrl)
            <a href="{{ $createUrl }}" class="icon-action size-6" title="{{ $createLabel ?? 'Add record' }}" aria-label="{{ $createLabel ?? 'Add record' }}"><i class="fa-solid fa-plus" aria-hidden="true"></i></a>
        @endisset
        @isset($backUrl)
            <a href="{{ $backUrl }}" class="icon-action size-6" title="{{ $backLabel ?? 'Back' }}" aria-label="{{ $backLabel ?? 'Back' }}"><i class="fa-solid fa-arrow-left" aria-hidden="true"></i></a>
        @endisset
        <button type="button" id="open-nav" class="inline-flex size-6 shrink-0 items-center justify-center lg:hidden" aria-label="Open navigation" aria-controls="main-nav" aria-expanded="false"><i class="fa-solid fa-bars" aria-hidden="true"></i></button>
    </div>
</div>
