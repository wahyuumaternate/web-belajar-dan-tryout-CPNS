<x-layouts.dashboard active="berita-admin" title="Berita & Banner">

    <x-dashboard.page-heading title="Berita & Banner" subtitle="Berita tampil di menu Berita peserta; yang ditandai banner juga tampil di beranda.">
        <a href="{{ route('admin.announcements.create') }}" class="inline-flex items-center gap-2 rounded-lg bg-[#1E3A8A] px-4 py-2.5 text-sm font-bold text-white transition hover:bg-navy-800 whitespace-nowrap">
            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" d="M12 5v14M5 12h14" /></svg>
            Tulis Berita
        </a>
    </x-dashboard.page-heading>

    <div class="rounded-2xl bg-white border border-slate-200 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500 border-b border-slate-200">
                    <tr><th class="px-5 py-3.5">Judul</th><th class="px-5 py-3.5">Terbit</th><th class="px-5 py-3.5">Banner</th><th class="px-5 py-3.5 text-right">Aksi</th></tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($announcements as $announcement)
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-5 py-3.5 font-semibold text-slate-900">{{ $announcement->title }}</td>
                            <td class="px-5 py-3.5 text-slate-600">
                                @if ($announcement->published_at)
                                    {{ $announcement->published_at->locale('id')->translatedFormat('j M Y H:i') }}
                                    @unless ($announcement->isPublished())<span class="text-xs text-amber-700">(terjadwal)</span>@endunless
                                @else
                                    <span class="text-slate-400">Draf</span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5">{{ $announcement->is_banner ? 'Ya' : '—' }}</td>
                            <td class="px-5 py-3.5">
                                <x-dashboard.row-actions :edit-url="route('admin.announcements.edit', $announcement)" :delete-action="route('admin.announcements.destroy', $announcement)" delete-confirm="Berita ini akan dihapus." delete-title="Hapus berita?" />
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="p-0"><x-dashboard.empty-state title="Belum ada berita." /></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if ($announcements->hasPages())
            <div class="px-5 py-4 border-t border-slate-200">{{ $announcements->links() }}</div>
        @endif
    </div>

</x-layouts.dashboard>
