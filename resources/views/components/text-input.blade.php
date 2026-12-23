@props(['disabled' => false])

<input @disabled($disabled) {{ $attributes->merge(['class' => 'input transition hover:border-slate-400/80']) }}>
