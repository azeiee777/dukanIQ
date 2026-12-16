{{-- The coloured room a page opens with. tone: iris | mint | marigold | coral. who: a character from x-buddy. --}}
@props(['title', 'description' => null, 'breadcrumbs' => [], 'tone' => 'iris', 'who' => null])

<header class="page-head room-{{ $tone }}">
    <div class="min-w-0 flex-1 self-center">
        @if (count($breadcrumbs))
            <nav aria-label="Breadcrumb" class="mb-2">
                <ol class="flex items-center gap-1.5 text-sm text-fg/75">
                    @foreach ($breadcrumbs as $crumb)
                        <li class="flex min-w-0 items-center gap-1.5">
                            @if (! $loop->first)<x-icon name="chevron-right" class="h-3.5 w-3.5 opacity-60" />@endif
                            @if (! empty($crumb['url']) && ! $loop->last)
                                <a href="{{ $crumb['url'] }}" class="font-medium underline-offset-4 hover:underline">{{ $crumb['label'] }}</a>
                            @else
                                <span class="truncate" aria-current="page">{{ $crumb['label'] }}</span>
                            @endif
                        </li>
                    @endforeach
                </ol>
            </nav>
        @endif
        <h1 class="page-title">{{ $title }}</h1>
        @if ($description)
            <p class="mt-2 max-w-[60ch] text-[0.9375rem] leading-snug text-fg/75">{{ $description }}</p>
        @endif
        @isset($actions)
            <div class="mt-4 flex flex-wrap items-center gap-2">{{ $actions }}</div>
        @endisset
    </div>
    @if ($who)<x-buddy :who="$who" />@endif
</header>
