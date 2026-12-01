<x-layouts.dashboard active="bantuan" title="Bantuan">

    <x-dashboard.page-heading title="Bantuan" subtitle="Temukan jawaban atas pertanyaan umum atau hubungi tim bantuan." />

    <div class="grid lg:grid-cols-3 gap-6">
        <div class="lg:col-span-2 space-y-6">
            <form method="GET" action="{{ route('help.bantuan') }}">
                <input
                    type="text"
                    name="q"
                    value="{{ $search }}"
                    placeholder="Cari pertanyaan..."
                    class="block w-full rounded-lg border border-slate-300 px-4 py-3 text-sm focus:outline-none focus:ring-2 focus:ring-navy-500/20 focus:border-navy-500"
                >
            </form>

            @forelse ($faqs as $category => $items)
                <div class="rounded-2xl bg-white border border-slate-200 p-6">
                    <h3 class="font-bold text-slate-900 mb-4">{{ $category }}</h3>
                    <div x-data="{ open: null }" class="space-y-2">
                        @foreach ($items as $i => $faq)
                            <div class="border border-slate-200 rounded-xl overflow-hidden">
                                <button
                                    type="button"
                                    @click="open = open === {{ $faq->id }} ? null : {{ $faq->id }}"
                                    class="w-full flex items-center justify-between gap-3 px-4 py-3 text-left text-sm font-semibold text-slate-800 hover:bg-slate-50"
                                >
                                    {{ $faq->question }}
                                    <svg class="w-4 h-4 shrink-0 transition" :class="open === {{ $faq->id }} ? 'rotate-180' : ''" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="m19.5 8.25-7.5 7.5-7.5-7.5" />
                                    </svg>
                                </button>
                                <div
                                    x-show="open === {{ $faq->id }}"
                                    x-cloak
                                    x-transition:enter="transition ease-out duration-150"
                                    x-transition:enter-start="opacity-0"
                                    x-transition:enter-end="opacity-100"
                                    class="px-4 pb-3 text-sm text-slate-600"
                                >
                                    {{ $faq->answer }}
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>
            @empty
                <div class="rounded-2xl bg-white border border-dashed border-slate-200 px-5 py-12 text-center">
                    <p class="text-sm font-medium text-slate-500">
                        @if ($search)
                            Tidak ada FAQ yang cocok dengan "{{ $search }}".
                        @else
                            Belum ada FAQ yang dipublikasikan.
                        @endif
                    </p>
                </div>
            @endforelse
        </div>

        <div>
            <div class="rounded-2xl bg-white border border-slate-200 p-6 sticky top-28">
                <h3 class="font-bold text-slate-900">Hubungi Kami</h3>
                <p class="mt-1 text-sm text-slate-500">Tidak menemukan jawabannya? Hubungi tim bantuan kami.</p>

                <div class="mt-4 space-y-2">
                    @forelse ($contacts as $contact)
                        <a href="{{ $contact->waLink() }}" target="_blank" rel="noopener" class="flex items-center gap-3 rounded-lg border border-slate-200 px-4 py-3 hover:bg-slate-50 transition bg-white">
                            <span class="flex items-center justify-center w-8 h-8 rounded-full bg-success-50 text-success-600 border border-slate-200">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M2.25 4.5H19.5v15H2.25v-15Zm0 0L12 12l9.75-7.5" />
                                </svg>
                            </span>
                            <span>
                                <span class="block text-sm font-semibold text-slate-800">{{ $contact->label }}</span>
                                <span class="block text-xs text-slate-400">{{ $contact->phone_number }}</span>
                            </span>
                        </a>
                    @empty
                        <p class="text-sm text-slate-400">Belum ada kontak admin prodi.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>

</x-layouts.dashboard>
