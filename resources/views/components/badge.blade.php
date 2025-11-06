@props(['type' => 'default', 'class' => ''])

@php
    $baseClass = 'px-2 inline-flex text-xs leading-5 font-semibold rounded-full';
    $typeClasses = match($type) {
        'vip' => 'bg-purple-100 text-purple-800',
        'premium' => 'bg-blue-100 text-blue-800',
        'standard' => 'bg-green-100 text-green-800',
        'large' => 'bg-orange-100 text-orange-800',
        'success', 'completed' => 'bg-green-100 text-green-800',
        'warning', 'pending' => 'bg-yellow-100 text-yellow-800',
        'danger', 'failed' => 'bg-red-100 text-red-800',
        default => 'bg-gray-100 text-gray-800',
    };
@endphp

<span {{ $attributes->merge(['class' => "$baseClass $typeClasses $class"]) }}>
    {{ $slot }}
</span>
