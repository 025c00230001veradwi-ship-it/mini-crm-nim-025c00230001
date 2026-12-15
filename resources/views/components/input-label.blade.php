@props(['value'])

<label {{ $attributes->merge(['class' => 'login-label']) }}>
    {{ $value ?? $slot }}
</label>
