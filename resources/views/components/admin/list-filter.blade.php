@props(['label', 'name', 'kind' => 'select', 'options' => []])
<label class="block min-w-0 text-xs font-medium text-gray-600 sm:text-sm">
    <span class="mb-1 block">{{ $label }}</span>
    @if ($kind === 'select')
        <select name="{{ $name }}" class="h-10 w-full min-w-0 rounded-lg border border-gray-300 py-1.5 pl-2 pr-7 text-sm font-normal text-gray-900 focus:border-indigo-500 focus:ring-indigo-500 sm:rounded-xl">
            <option value="">Tất cả</option>
            @foreach ($options as $key => $text)
                <option value="{{ $key }}" @selected((string) request($name) === (string) $key)>{{ $text }}</option>
            @endforeach
        </select>
    @else
        <input type="{{ $kind }}" name="{{ $name }}" value="{{ is_scalar(old($name, request($name))) ? old($name, request($name)) : '' }}"
            @if ($kind === 'number') min="0" step="1" inputmode="numeric" @endif
            class="h-10 w-full min-w-0 rounded-lg border border-gray-300 px-2 py-1.5 text-sm font-normal text-gray-900 focus:border-indigo-500 focus:ring-indigo-500 sm:rounded-xl">
    @endif
    @error($name)
        <span role="alert" class="mt-1 block text-xs text-red-700">{{ $message }}</span>
    @enderror
</label>
