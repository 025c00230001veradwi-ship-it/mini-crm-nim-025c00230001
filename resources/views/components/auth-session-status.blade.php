@props(['status'])

@if ($status)
    <div {{ $attributes->merge(['class' => 'login-status', 'role' => 'status']) }}>
        {{ $status }}
    </div>
@endif
