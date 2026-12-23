@props([
    'user' => null,
    'size' => 'md',
    'ring' => 'ring-2 ring-slate-100',
    'tone' => 'forest',
])

@php
    $sizes = [
        'xs' => 'h-7 w-7 text-[10px]',
        'sm' => 'h-8 w-8 text-xs',
        'md' => 'h-9 w-9 text-xs',
        'lg' => 'h-11 w-11 text-sm',
        'xl' => 'h-12 w-12 text-base',
        '2xl' => 'h-16 w-16 text-xl',
        '3xl' => 'h-24 w-24 text-3xl',
    ];

    $tones = [
        'forest' => 'bg-forest text-white',
        'ink' => 'bg-slate-900 text-white',
        'soft' => 'bg-forest/10 text-forest',
    ];

    $sizeClasses = $sizes[$size] ?? $sizes['md'];
    $toneClasses = $tones[$tone] ?? $tones['forest'];
    $initial = strtoupper(substr($user?->name ?? '?', 0, 1));
@endphp

@if ($user?->avatar_url)
    <img
        src="{{ $user->avatar_url }}"
        alt=""
        {{ $attributes->merge(['class' => trim("shrink-0 rounded-full object-cover $sizeClasses $ring")]) }}
    >
@else
    <span
        aria-hidden="true"
        {{ $attributes->merge(['class' => trim("inline-flex shrink-0 items-center justify-center rounded-full font-bold $sizeClasses $toneClasses $ring")]) }}
    >
        {{ $initial }}
    </span>
@endif
