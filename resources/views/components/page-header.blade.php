{{--
    Page header: optional breadcrumbs, title, description, and actions.
    breadcrumbs: [['label' => 'Udhari', 'url' => '...'], ['label' => 'Ramesh']]   (last item is the current page)
    Slots: actions (desktop + tablet), mobileActions (phones; defaults to nothing).
--}}
@props(['title', 'description' => null, 'breadcrumbs' => []])

<header {{ $attributes->merge(['class' => 'mb-6 sm:mb-8']) }}>
    @if (count($breadcrumbs))
        <nav aria-label="Breadcrumb" class="mb-2">
            <ol class="flex items-center gap-1.5 text-[0.8125rem] text-fg-3">
                @foreach ($breadcrumbs as $crumb)
                    <li class="flex min-w-0 items-center gap-1.5">
                        @if (! $loop->first)
                            <x-icon name="chevron-right" class="h-3.5 w-3.5 text-fg-3/70" />
                        @endif
                        @if (! empty($crumb['url']) && ! $loop->last)
                            <a href="{{ $crumb['url'] }}" class="truncate transition-colors hover:text-fg">{{ $crumb['label'] }}</a>
                        @else
                            <span class="truncate text-fg-2" @if ($loop->last) aria-current="page" @endif>{{ $crumb['label'] }}</span>
                        @endif
                    </li>
                @endforeach
            </ol>
        </nav>
    @endif

    <div class="flex flex-col gap-4 sm:flex-row sm:items-end sm:justify-between">
        <div class="min-w-0">
            <h1 class="page-title truncate">{{ $title }}</h1>
            @if ($description)
                <p class="mt-1 text-sm text-fg-2">{{ $description }}</p>
            @endif
        </div>

        @isset($actions)
            <div class="flex flex-shrink-0 flex-wrap items-center gap-2">
                {{ $actions }}
            </div>
        @endisset
    </div>
</header>
