@props (['href'])

<a href="{{ $href }}" {{ $attributes->merge(['class' => 'text-indigo-600 hover:underline']) }}>
    Sửa
</a>
