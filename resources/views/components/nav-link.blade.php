@props(['active'])

@php
$classes = ($active ?? false)
            ? 'inline-flex items-center px-1 pt-1 border-b-2 border-blue-600 dark:border-blue-400 text-[13px] whitespace-nowrap font-bold leading-5 text-gray-900 dark:text-white focus:outline-none transition duration-150 ease-in-out'
            : 'inline-flex items-center px-1 pt-1 border-b-2 border-transparent text-[13px] whitespace-nowrap font-semibold leading-5 text-gray-600 dark:text-gray-300 hover:text-blue-600 dark:hover:text-white nav-item-glow focus:outline-none transition duration-150 ease-in-out';
@endphp

<a {{ $attributes->merge(['class' => $classes]) }}>
    {{ $slot }}
</a>
