<aside class="mb-3 flex flex-wrap items-center gap-2 rounded-md bg-slate-200/70 px-3 py-2" aria-label="Card border preview" data-card-preview>
    <span class="mr-1 text-sm font-medium">Card border preview</span>
    <a class="button secondary small" href="{{ request()->fullUrlWithQuery(['preview' => 'cards', 'card_borders' => 'subtle']) }}" @if(request()->query('card_borders') !== 'none') aria-current="page" @endif>Subtle border</a>
    <a class="button secondary small" href="{{ request()->fullUrlWithQuery(['preview' => 'cards', 'card_borders' => 'none']) }}" @if(request()->query('card_borders') === 'none') aria-current="page" @endif>No border</a>
    <a class="button secondary small" href="{{ request()->fullUrlWithoutQuery(['preview', 'card_borders']) }}">Exit preview</a>
</aside>
