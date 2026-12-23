@props(['active'])

@php
$classes = ($active ?? false)
            ? 'inline-flex items-center border-b-2 border-forest px-1 pt-1 text-sm font-semibold leading-5 text-ink transition duration-150 ease-in-out focus:outline-none focus-visible:ring-2 focus-visible:ring-forest/15'
            : 'inline-flex items-center border-b-2 border-transparent px-1 pt-1 text-sm font-medium leading-5 text-stone transition duration-150 ease-in-out hover:border-slate-300 hover:text-ink focus:outline-none focus-visible:border-slate-300 focus-visible:text-ink';
@endphp

<a {{ $attributes->merge(['class' => $classes]) }}>
    {{ $slot }}
</a>
