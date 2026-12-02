<x-layouts.dashboard active="materi-admin" title="Materi Belajar">

    <x-dashboard.page-heading title="Materi Belajar" subtitle="Materi per subkategori SKD yang tampil di menu Materi peserta.">
        <a href="{{ route('admin.materi-belajar.create', ['category' => $category]) }}" class="inline-flex items-center gap-2 rounded-lg bg-[#1E3A8A] px-4 py-2.5 text-sm font-bold text-white transition hover:bg-navy-800 whitespace-nowrap">
            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" d="M12 5v14M5 12h14" /></svg>
            Tambah Materi
        </a>
    </x-dashboard.page-heading>

    <div class="mb-4 flex flex-wrap gap-2">
        <a href="{{ route('admin.materi-belajar.index') }}" class="rounded-full px-4 py-2 text-sm font-bold {{ $category === null ? 'bg-[#1E3A8A] text-white' : 'bg-white text-slate-600 ring-1 ring-slate-200' }}">Semua</a>
        @foreach (\App\Support\Skd::CATEGORIES as $key => $label)
            <a href="{{ route('admin.materi-belajar.index', ['category' => $key]) }}" class="rounded-full px-4 py-2 text-sm font-bold {{ $category === $key ? 'bg-[#1E3A8A] text-white' : 'bg-white text-slate-600 ring-1 ring-slate-200' }}">{{ $label }}</a>
        @endforeach
    </div>

    <div class="rounded-2xl bg-white border border-slate-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500 border-b border-slate-200">
                    <tr>
                        <th class="px-5 py-3.5">Judul</th>
                        <th class="px-5 py-3.5">Subkategori</th>
                        <th class="px-5 py-3.5">Tipe</th>
                        <th class="px-5 py-3.5">Status</th>
                        <th class="px-5 py-3.5 text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($materials as $material)
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-5 py-3.5 font-semibold text-slate-900">{{ $material->title }}</td>
                            <td class="px-5 py-3.5 text-slate-600">{{ $material->categoryLabel() }} · {{ $material->subcategoryLabel() }}</td>
                            <td class="px-5 py-3.5 text-slate-600">{{ $material->typeLabel() }}</td>
                            <td class="px-5 py-3.5">
                                <span class="rounded-full px-2.5 py-0.5 text-xs font-semibold {{ $material->isPublished() ? 'bg-success-50 text-success-600' : 'bg-slate-100 text-slate-600' }}">{{ $material->statusLabel() }}</span>
                            </td>
                            <td class="px-5 py-3.5">
                                <x-dashboard.row-actions :edit-url="route('admin.materi-belajar.edit', $material)" :delete-action="route('admin.materi-belajar.destroy', $material)" delete-confirm="Materi ini akan dihapus beserta berkasnya." delete-title="Hapus materi?">
                                    <x-icon-button :href="route('materi.show', $material)" icon="eye" label="Pratinjau" />
                                </x-dashboard.row-actions>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="p-0"><x-dashboard.empty-state title="Belum ada materi." icon="book" /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($materials->hasPages())
            <div class="px-5 py-4 border-t border-slate-200">{{ $materials->links() }}</div>
        @endif
    </div>

</x-layouts.dashboard>
