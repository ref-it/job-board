{{--
    The trail of the current page (routes/breadcrumbs.php), like StuMV. On
    small screens only the current page is shown next to the house icon.
    $breadcrumbs: list of {title, url}, the last one is the current page
--}}
@php $breadcrumbs = collect($breadcrumbs)->values(); @endphp
<nav aria-label="{{ __('messages.breadcrumbs') }}" class="min-w-0">
    <flux:breadcrumbs class="min-w-0">
        <flux:breadcrumbs.item icon="house" wire:navigate href="{{ route('start') }}" :aria-label="__('messages.start')" />
        @foreach ($breadcrumbs as $breadcrumb)
            @if ($loop->last)
                <flux:breadcrumbs.item class="min-w-0 [&>div]:min-w-0" aria-current="page">
                    <span class="block truncate text-zinc-600 dark:text-zinc-300">{{ $breadcrumb->title }}</span>
                </flux:breadcrumbs.item>
            @else
                <flux:breadcrumbs.item class="max-sm:hidden shrink-0" wire:navigate href="{{ $breadcrumb->url }}">{{ $breadcrumb->title }}</flux:breadcrumbs.item>
            @endif
        @endforeach
    </flux:breadcrumbs>
</nav>
