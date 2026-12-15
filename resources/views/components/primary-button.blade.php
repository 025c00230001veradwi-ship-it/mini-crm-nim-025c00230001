<button {{ $attributes->merge(['type' => 'submit', 'class' => 'login-submit']) }}>
    {{ $slot }}
</button>
