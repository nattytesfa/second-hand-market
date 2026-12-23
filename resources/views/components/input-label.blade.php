@props(['value'])

<label {{ $attributes->merge(['class' => 'field-label mb-2 font-semibold text-ink']) }}>
    {{ $value ?? $slot }}
</label>
