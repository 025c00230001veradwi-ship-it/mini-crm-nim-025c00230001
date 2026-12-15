{{--
    Kartu statistik responsif (dipakai di Dashboard dan Lead). Pakai:
    <x-stat-card label="New" :value="3" sub="Rp 3.000.000" icon="bi-star" tone="tone-sky" :href="route('leads.index')" :active="false" />
    Letakkan di dalam <div class="stat-grid">; jumlah kolom diatur otomatis oleh CSS grid.
--}}
@props(['label', 'value', 'sub' => null, 'icon' => 'bi-circle', 'tone' => 'tone-slate', 'href' => null, 'active' => false])
@php $tag = $href ? 'a' : 'div'; @endphp
<{{ $tag }} @if ($href) href="{{ $href }}" @endif {{ $attributes->class(['stat-card', 'is-active' => $active]) }}>
    <span class="stat-label">{{ $label }}</span>
    <span class="stat-icon {{ $tone }}" aria-hidden="true"><i class="bi {{ $icon }}"></i></span>
    <span class="stat-value">{{ $value }}</span>
    @if ($sub !== null)<span class="stat-sub">{{ $sub }}</span>@endif
</{{ $tag }}>
