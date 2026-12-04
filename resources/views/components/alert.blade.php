@props(['type' => 'success'])

<div {{ $attributes->merge(['class' => 'alert mb-5 ' . ($type === 'error' ? 'alert-neg' : 'alert-pos'), 'role' => $type === 'error' ? 'alert' : 'status']) }}>
    <x-icon :name="$type === 'error' ? 'alert-circle' : 'check-circle'" class="mt-0.5 h-4 w-4" />
    <div class="min-w-0">{{ $slot }}</div>
</div>
