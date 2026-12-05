@props (['type' => 'text'])

@php
    $inputClasses = in_array($type, ['checkbox', 'radio', 'hidden'], true)
        ? 'text-sm'
        : 'h-10 rounded-lg text-sm sm:rounded-xl';
@endphp

<input type="{{ $type }}" {{ $attributes->class($inputClasses) }} />
