@props(['editUrl' => null, 'deleteAction' => null, 'deleteConfirm' => 'Hapus item ini?', 'deleteTitle' => 'Hapus data', 'editLabel' => 'Ubah', 'deleteLabel' => 'Hapus'])

{{-- Aksi baris tabel: tombol ikon dengan tooltip. Slot untuk aksi tambahan (x-icon-button) sebelum Ubah/Hapus. --}}
<div class="flex items-center justify-end gap-1.5">
    {{ $slot }}

    @if ($editUrl)
        <x-icon-button :href="$editUrl" icon="edit" :label="$editLabel" />
    @endif

    @if ($deleteAction)
        <form method="POST" action="{{ $deleteAction }}" data-confirm="{{ $deleteConfirm }}" data-confirm-title="{{ $deleteTitle }}" data-confirm-button="Ya, hapus" class="inline-flex">
            @csrf
            @method('DELETE')
            <x-icon-button type="submit" icon="delete" :label="$deleteLabel" tone="danger" />
        </form>
    @endif
</div>
