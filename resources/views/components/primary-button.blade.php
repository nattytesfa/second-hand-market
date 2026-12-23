<button {{ $attributes->merge(['type' => 'submit', 'class' => 'btn-primary gap-2 shadow-soft hover:shadow-panel']) }}>
    {{ $slot }}
</button>
