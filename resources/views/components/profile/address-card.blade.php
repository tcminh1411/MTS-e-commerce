@props([
    'address',
])

<div
    {{ $attributes->class('flex justify-between gap-3 border rounded-lg p-4 mb-3', $address->is_default ? 'border-blue-400 bg-blue-50/50' : '') }}>
    <div class="text-sm">
        <div class="font-semibold">
            {{ $address->recipient_name }}
            @if ($address->label)
                <span class="text-gray-500">({{ $address->label }})</span>
            @endif
            @if ($address->is_default)
                <span class="ml-1 text-xs bg-blue-600 text-white px-2 py-0.5 rounded">Mặc định</span>
            @endif
        </div>
        <div class="text-gray-600 mt-1">{{ $address->full_address }}</div>
    </div>
    <div class="flex shrink-0 gap-2 items-start">
        @if (! $address->is_default)
            <form method="POST" action="{{ route('addresses.default', $address) }}">
                @csrf
                <button class="text-sm text-blue-600 hover:underline">Đặt mặc định</button>
            </form>
        @endif
        <form method="POST" action="{{ route('addresses.destroy', $address) }}"
            data-confirm="Bạn có chắc muốn xóa địa chỉ này?" data-confirm-tone="danger" data-confirm-ok="Xóa">
            @csrf
            @method('DELETE')
            <button class="text-sm text-red-600 hover:underline">Xóa</button>
        </form>
    </div>
</div>
