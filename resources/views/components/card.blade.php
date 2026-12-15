{{--
    Kartu Bootstrap. Pakai:
    <x-card title="Judul">isi</x-card>
    <x-card flush> ...tabel tanpa padding... <x-slot:footer>...</x-slot:footer></x-card>
--}}
@props(['title' => null, 'flush' => false])
<div {{ $attributes->merge(['class' => 'card']) }}>
    @if ($title)
        <div class="card-header bg-white fw-semibold">{{ $title }}</div>
    @endif
    @if ($flush)
        {{ $slot }}
    @else
        <div class="card-body">{{ $slot }}</div>
    @endif
    @isset($footer)
        <div class="card-footer bg-white d-flex flex-wrap justify-content-between align-items-center gap-2">{{ $footer }}</div>
    @endisset
</div>
