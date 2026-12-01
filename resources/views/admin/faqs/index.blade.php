<x-layouts.dashboard active="faq" title="FAQ">

    <x-dashboard.page-heading title="FAQ" subtitle="Kelola pertanyaan yang sering diajukan mahasiswa." />

    <div class="grid lg:grid-cols-3 gap-6">
        <div class="rounded-2xl bg-white border border-slate-200 p-6">
            <h3 class="font-bold text-slate-900">Tambah FAQ</h3>
            <form method="POST" action="{{ route('admin.faqs.store') }}" class="mt-4 space-y-4">
                @csrf
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1.5">Pertanyaan</label>
                    <input name="question" required class="block w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-navy-500/20 focus:border-navy-500">
                    <x-input-error :messages="$errors->get('question')" class="mt-1.5" />
                </div>
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1.5">Jawaban</label>
                    <textarea name="answer" rows="3" required class="block w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-navy-500/20 focus:border-navy-500"></textarea>
                    <x-input-error :messages="$errors->get('answer')" class="mt-1.5" />
                </div>
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1.5">Kategori</label>
                    <input name="category" placeholder="mis. Pendaftaran" class="block w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-navy-500/20 focus:border-navy-500">
                </div>
                <div>
                    <label class="block text-sm font-semibold text-slate-700 mb-1.5">Status</label>
                    <select name="status" required class="block w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-navy-500/20 focus:border-navy-500">
                        <option value="dipublikasikan">Dipublikasikan</option>
                        <option value="draft">Draft</option>
                    </select>
                </div>
                <button type="submit" class="w-full rounded-lg bg-[#1E3A8A] text-white hover:bg-navy-800 px-4 py-2.5 text-sm font-bold transition">
                    Simpan
                </button>
            </form>
        </div>

        <div class="lg:col-span-2">
        <div class="flex flex-wrap items-center justify-between gap-3 mb-3">
            <p class="text-sm text-slate-500">{{ $faqs->total() }} FAQ.</p>
        </div>
        <div class="rounded-2xl bg-white border border-slate-200 overflow-hidden">
            <x-dashboard.table-search :value="$search" placeholder="Cari pertanyaan..." />
            <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-xs font-semibold uppercase tracking-wide text-slate-500 border-b border-slate-200">
                    <tr>
                        <th class="px-5 py-3.5">Pertanyaan</th>
                        <th class="px-5 py-3.5">Kategori</th>
                        <th class="px-5 py-3.5">Status</th>
                        <th class="px-5 py-3.5"></th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($faqs as $faq)
                        <tr class="hover:bg-slate-50/70 transition-colors">
                            <td class="px-5 py-4 font-medium text-slate-900 max-w-xs truncate">{{ $faq->question }}</td>
                            <td class="px-5 py-4 text-slate-500">{{ $faq->category ?? '-' }}</td>
                            <td class="px-5 py-4">
                                <span class="inline-flex items-center px-2 py-0.5 rounded-full text-xs font-semibold {{ $faq->status === 'dipublikasikan' ? 'bg-success-50 text-success-600' : 'bg-slate-100 text-slate-500' }}">
                                    {{ $faq->status }}
                                </span>
                            </td>
                            <td class="px-5 py-4 text-right">
                                <x-dashboard.row-actions
                                    :delete-action="route('admin.faqs.destroy', $faq)"
                                    delete-confirm="Pertanyaan ini akan dihapus dari halaman bantuan."
                                    delete-title="Hapus FAQ?"
                                />
                            </td>
                        </tr>
                    @empty
                        <tr class="hover:bg-slate-50/70 transition-colors">
                            <td colspan="4" class="p-0"><x-dashboard.empty-state title="Belum ada FAQ." /></td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
            </div>
        </div>
        <div class="mt-4">{{ $faqs->links() }}</div>
        </div>
    </div>

</x-layouts.dashboard>
