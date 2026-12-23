@props(['status'])

@if ($status)
    <div {{ $attributes->merge(['class' => 'rounded-xl border border-forest/15 bg-forest/5 px-4 py-3 text-sm font-medium text-forest-deep shadow-sm']) }}>
        {{ $status }}
    </div>
@endif
