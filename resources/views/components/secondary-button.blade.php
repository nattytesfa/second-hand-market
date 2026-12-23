<button {{ $attributes->merge(['type' => 'button', 'class' => 'btn-secondary gap-2']) }}>
    {{ $slot }}
</button>
