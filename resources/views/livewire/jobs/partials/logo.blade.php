{{-- the square logo of an organisation, or a neutral placeholder so lists stay aligned --}}
@if ($url = $organization?->logoUrl())
    <img src="{{ $url }}" alt="{{ $alt }}" loading="lazy" class="{{ $size }} shrink-0 rounded-md border border-zinc-200 dark:border-zinc-700 bg-white object-contain">
@else
    <div class="{{ $size }} shrink-0 rounded-md border border-zinc-200 dark:border-zinc-700 bg-zinc-100 dark:bg-zinc-700 flex items-center justify-center text-zinc-400 dark:text-zinc-500" aria-hidden="true">
        <flux:icon.building-2 class="size-1/2" />
    </div>
@endif
