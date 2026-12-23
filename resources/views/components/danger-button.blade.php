<button {{ $attributes->merge(['type' => 'submit', 'class' => 'btn-danger gap-2']) }}>
    {{ $slot }}
</button>
