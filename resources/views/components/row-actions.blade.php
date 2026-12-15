{{-- Tombol Lihat / Ubah / Hapus pada baris tabel. --}}
@props(['show', 'edit', 'destroy', 'confirm' => 'Hapus data ini?', 'model' => null])
<td {{ $attributes->merge(['class' => 'text-end text-nowrap']) }}>
    <a href="{{ $show }}" class="btn btn-sm btn-outline-secondary" title="Lihat"><i class="bi bi-eye"></i></a>
    @if (! $model || auth()->user()->can('update', $model))
        <a href="{{ $edit }}" class="btn btn-sm btn-outline-primary" title="Ubah"><i class="bi bi-pencil"></i></a>
    @endif
    @if (! $model || auth()->user()->can('delete', $model))
        <form action="{{ $destroy }}" method="POST" class="d-inline" data-confirm="{{ $confirm }}">
            @csrf @method('DELETE')
            <button class="btn btn-sm btn-outline-danger" title="Hapus"><i class="bi bi-trash"></i></button>
        </form>
    @endif
</td>
