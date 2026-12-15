{{--
    Tabel responsif dengan baris kosong bawaan.
    Awalan judul kolom: ">" = rata kanan, "~" = sembunyikan di layar < md (ponsel). Boleh digabung: ">~Nilai".
    Sel <td> kolom sekunder wajib diberi class "d-none d-md-table-cell" agar sejajar dengan judulnya.
    <x-table :headers="['Nama', '~Kota', '>Aksi']" :empty="$rows->isEmpty()" empty-text="Belum ada data." icon="bi-people"> <tr>...</tr> </x-table>
--}}
@props(['headers' => [], 'empty' => false, 'emptyText' => 'Belum ada data.', 'icon' => 'bi-inbox'])
<div class="table-responsive">
    <table {{ $attributes->merge(['class' => 'table table-hover align-middle mb-0']) }}>
        <thead>
            <tr>
                @foreach ($headers as $header)
                    @php
                        $end = str_starts_with($header, '>');
                        $label = ltrim($header, '>');
                        $secondary = str_starts_with($label, '~');
                        $label = ltrim($label, '~');
                    @endphp
                    <th @class(['text-end' => $end, 'd-none d-md-table-cell' => $secondary])>{{ $label }}</th>
                @endforeach
            </tr>
        </thead>
        <tbody>
            @if ($empty)
                <tr><td colspan="{{ count($headers) }}"><div class="empty-state"><i class="bi {{ $icon }}"></i>{{ $emptyText }}</div></td></tr>
            @else
                {{ $slot }}
            @endif
        </tbody>
    </table>
</div>
