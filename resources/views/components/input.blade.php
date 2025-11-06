@props(['label', 'name', 'type' => 'text', 'required' => false, 'error' => null])

<div class="mb-6">
    @if($label)
    <label for="{{ $name }}" class="block text-sm font-medium text-gray-700 mb-2">
        {{ $label }} @if($required)<span class="text-red-500">*</span>@endif
    </label>
    @endif

    <input
        type="{{ $type }}"
        name="{{ $name }}"
        id="{{ $name }}"
        @if($required) required @endif
        {{ $attributes->merge([
            'class' => 'block w-full rounded-lg border px-4 py-3 text-gray-900 focus:border-blue-500 focus:ring-2 focus:ring-blue-500 ' .
                      ($error ? 'border-red-500' : 'border-gray-300')
        ]) }}
    >

    @if($error)
        <p class="mt-1 text-sm text-red-600">{{ $error }}</p>
    @endif
</div>
