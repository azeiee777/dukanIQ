@props(['type' => 'success'])

<div {{ $attributes->merge(['class' => 'alert mb-6 ' . ($type === 'error' ? 'alert-error' : 'alert-success'), 'role' => $type === 'error' ? 'alert' : 'status']) }}>
    <x-icon :name="$type === 'error' ? 'alert-circle' : 'check-circle'" class="mt-0.5 h-4 w-4" />
    <div>{{ $slot }}</div>
</div>
