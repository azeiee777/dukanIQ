@props(['messages'])

@if ($messages)
    <ul {{ $attributes->merge(['class' => 'space-y-1']) }}>
        @foreach ((array) $messages as $message)
            <li class="field-error mt-0">
                <x-icon name="alert-circle" class="h-3.5 w-3.5" />
                {{ $message }}
            </li>
        @endforeach
    </ul>
@endif
