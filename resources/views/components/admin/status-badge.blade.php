@props(['tone' => 'neutral'])

@php
$tones = [
    'success' => 'bg-neutral-800 text-white',                                   // = completed
    'active'  => 'bg-orange-400 text-ink',                                      // = shipping
    'info'    => 'bg-orange-100 text-orange-800',                               // = confirmed
    'pending' => 'bg-yellow-300 text-ink',                                      // = pending
    'warning' => 'bg-yellow-50 text-ink ring-1 ring-inset ring-yellow-500',     // = refunded
    'danger'  => 'bg-red-600 text-white',                                       // = cancelled
    'neutral' => 'bg-white text-gray-600 ring-1 ring-inset ring-gray-300',      // = unpaid
];
@endphp

<span {{ $attributes->class("inline-block w-28 truncate rounded-full px-2 py-1 text-center text-xs font-semibold {$tones[$tone]}") }}>
    {{ $slot }}
</span>
