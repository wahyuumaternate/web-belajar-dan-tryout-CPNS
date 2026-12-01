<x-layouts.dashboard active="belajar" title="Mata Kuliah">

    @php $isMahasiswa = auth()->user()->isMahasiswa(); @endphp

    <x-dashboard.page-heading
        title="Mata Kuliah"
        :subtitle="$isMahasiswa ? 'Mata kuliah yang kamu ikuti. Gabung mata kuliah baru dengan kode pendaftaran dari dosen pengampu.' : 'Pratinjau mata kuliah seperti yang dilihat mahasiswa.'"
    />

    @if ($isMahasiswa)
        <form method="POST" action="{{ route('belajar.join') }}" class="mb-6 rounded-2xl bg-white border border-slate-200 p-5 sm:p-6">
            @csrf
            <label for="enrollment_code" class="block text-sm font-semibold text-slate-900">Gabung mata kuliah</label>
            <p class="mt-1 text-xs text-slate-500">Masukkan kode pendaftaran {{ \App\Models\Course::ENROLLMENT_CODE_LENGTH }} karakter yang dibagikan dosen pengampu.</p>
            <div class="mt-3 flex flex-col sm:flex-row gap-3">
                <input
                    id="enrollment_code"
                    name="enrollment_code"
                    value="{{ old('enrollment_code') }}"
                    required
                    maxlength="20"
                    autocomplete="off"
                    autocapitalize="characters"
                    spellcheck="false"
                    placeholder="mis. K7QM2XPA"
                    class="block w-full sm:max-w-xs rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm font-mono uppercase tracking-widest focus:outline-none focus:ring-2 focus:ring-navy-500/20 focus:border-navy-500"
                >
                <button type="submit" class="rounded-lg bg-[#1E3A8A] text-white hover:bg-navy-800 px-5 py-2.5 text-sm font-bold transition whitespace-nowrap">Gabung</button>
            </div>
            <x-input-error :messages="$errors->get('enrollment_code')" class="mt-2" />
        </form>
    @else
        <div class="mb-6 rounded-lg bg-sky-50 px-4 py-3 text-sm text-sky-700">
            Mode pratinjau: semua section terlihat terbuka. Mahasiswa hanya melihat mata kuliah yang mereka ikuti dan membuka section secara berurutan.
        </div>
    @endif

    <ul class="grid gap-4 md:grid-cols-2">
        @forelse ($courses as $course)
            @php $summary = $summaries[$course->id]; @endphp
            <li>
                <a href="{{ route('belajar.course', $course) }}" class="group flex h-full flex-col rounded-2xl bg-white border border-slate-200 p-5 sm:p-6 transition hover:border-navy-200 hover:shadow-sm">
                    <div class="flex items-start justify-between gap-3">
                        <div class="min-w-0">
                            <p class="text-xs font-semibold uppercase tracking-wide text-navy-700">{{ $course->code }}</p>
                            <h2 class="mt-1 text-lg font-extrabold tracking-tight text-slate-900 group-hover:text-navy-700">{{ $course->name }}</h2>
                        </div>
                        @unless ($course->isPublished())
                            <x-learning.status-badge :status="$course->status" />
                        @endunless
                    </div>
                    @if ($course->description)
                        <p class="mt-2 text-sm text-slate-500 line-clamp-2">{{ $course->description }}</p>
                    @endif

                    <div class="mt-auto pt-5">
                        <div class="flex items-center justify-between text-xs text-slate-500">
                            <span>{{ $summary['completed_sections'] }}/{{ $summary['total_sections'] }} section selesai</span>
                            @if ($isMahasiswa)
                                <span class="font-semibold tabular-nums text-slate-700">{{ $summary['percent'] }}%</span>
                            @endif
                        </div>
                        @if ($isMahasiswa)
                            <x-learning.progress-bar :percent="$summary['percent']" class="mt-2" />
                        @endif
                    </div>
                </a>
            </li>
        @empty
            <li class="md:col-span-2 rounded-2xl bg-white border border-dashed border-slate-200 px-5 py-14 text-center text-sm text-slate-500">
                @if ($isMahasiswa)
                    Kamu belum mengikuti mata kuliah apa pun. Masukkan kode pendaftaran dari dosen pengampu di atas.
                @else
                    Belum ada mata kuliah.
                @endif
            </li>
        @endforelse
    </ul>

</x-layouts.dashboard>
