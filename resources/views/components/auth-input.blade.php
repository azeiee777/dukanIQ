{{-- Labeled input with a leading icon, optional show/hide for passwords, and inline error. --}}
@props(['name', 'label', 'icon' => null, 'type' => 'text', 'reveal' => false, 'error' => null])

@php $id = $attributes->get('id', $name); @endphp

<div @if ($reveal) x-data="{ show: false }" @endif>
    <div class="mb-1.5 flex items-center justify-between">
        <label for="{{ $id }}" class="label mb-0">{{ $label }}</label>
        {{ $aside ?? '' }}
    </div>
    <div class="relative">
        @if ($icon)
            <x-icon :name="$icon" class="pointer-events-none absolute left-4 top-1/2 h-[1.1rem] w-[1.1rem] -translate-y-1/2 text-ink-400" />
        @endif
        <input id="{{ $id }}" name="{{ $name }}"
            @if ($reveal) :type="show ? 'text' : 'password'" type="password" @else type="{{ $type }}" @endif
            {{ $attributes->except('id')->merge(['class' => 'input' . ($icon ? ' input-icon' : '') . ($reveal ? ' pr-12' : '')]) }}>
        @if ($reveal)
            <button type="button" @click="show = !show" class="absolute right-1.5 top-1/2 flex h-10 w-10 -translate-y-1/2 items-center justify-center rounded-xl text-ink-400 transition hover:text-ink-700 dark:hover:text-ink-200"
                :aria-label="show ? 'Hide password' : 'Show password'">
                <x-icon name="eye" class="h-[1.1rem] w-[1.1rem]" x-show="!show" />
                <x-icon name="eye-off" class="h-[1.1rem] w-[1.1rem]" x-show="show" x-cloak />
            </button>
        @endif
    </div>
    @error($error ?? $name)
        <p class="field-error"><x-icon name="alert-circle" class="h-3.5 w-3.5" /> {{ $message }}</p>
    @enderror
</div>
