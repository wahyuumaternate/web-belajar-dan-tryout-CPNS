<x-layouts.dashboard active="mata-kuliah" :title="$course->name">

    @if ($errors->has('section'))
        <div class="mb-5 rounded-xl border border-danger-600/20 bg-danger-50 px-4 py-3 text-sm text-danger-600" role="alert">{{ $errors->first('section') }}</div>
    @endif

    <x-dashboard.breadcrumb :items="['Mata kuliah' => route('admin.courses.index'), $course->name => null]" />

    <x-dashboard.hero :title="$course->name" :subtitle="$course->description">
        <x-slot:badges>
            <span class="rounded-full bg-navy-50 px-2.5 py-0.5 text-xs font-semibold text-navy-700">{{ $course->code }}</span>
            <x-learning.status-badge :status="$course->status" />
            <span class="text-xs text-slate-500">{{ $course->lecturers->pluck('name')->join(', ') ?: 'Belum ada dosen pengampu' }}</span>
        </x-slot:badges>
        <x-slot:actions>
            @canany(['kelola-materi', 'pantau-progres'])
                <x-icon-button :href="route('admin.courses.students', $course)" icon="users" label="Peserta & progres" tone="neutral" />
            @endcanany
            @can('kelola-materi')
                <x-icon-button :href="route('admin.courses.edit', $course)" icon="edit" label="Pengaturan mata kuliah" />
                <a href="{{ route('admin.sections.create', ['course' => $course->id]) }}" class="inline-flex items-center gap-2 rounded-lg bg-[#1E3A8A] px-4 py-2.5 text-sm font-bold text-white transition hover:bg-navy-800 whitespace-nowrap">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2.5" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" d="M12 5v14M5 12h14" /></svg>
                    Tambah Section
                </a>
            @endcan
        </x-slot:actions>
        <x-slot:stats>
            <x-dashboard.hero-stat label="Kode pendaftaran">
                <span class="flex items-center gap-2"><span class="font-mono tracking-widest text-navy-800 select-all">{{ $course->enrollment_code }}</span><x-copy-button :value="$course->enrollment_code" /></span>
            </x-dashboard.hero-stat>
            <x-dashboard.hero-stat label="Section" :value="$sections->count()" />
            <x-dashboard.hero-stat label="Section dipublikasikan" :value="$sections->where('status', 'dipublikasikan')->count()" :suffix="$sections->count()" />
            <x-dashboard.hero-stat label="Mahasiswa" :value="$course->students_count" />
        </x-slot:stats>
    </x-dashboard.hero>

    <div class="overflow-hidden rounded-2xl border border-slate-200 bg-white">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-5 py-4">
            <div>
                <h2 class="font-bold text-slate-900">Section</h2>
                <p class="text-xs text-slate-500">Mahasiswa membuka section berurutan: section berikutnya terbuka setelah section sebelumnya selesai.</p>
            </div>
        </div>

        @if ($sections->isEmpty())
            <x-dashboard.empty-state icon="layers" title="Belum ada section" message="Mulai dengan menambahkan section pertama, lalu isi dengan materi, bank soal, dan kuis.">
                @can('kelola-materi')
                    <a href="{{ route('admin.sections.create', ['course' => $course->id]) }}" class="rounded-lg bg-[#1E3A8A] px-4 py-2.5 text-sm font-bold text-white transition hover:bg-navy-800">Tambah Section</a>
                @endcan
            </x-dashboard.empty-state>
        @else
            <ol class="divide-y divide-slate-100">
                @foreach ($sections as $section)
                    @php
                        $quiz = $section->quiz;
                        $quizReady = $quiz && $section->ready_questions_count >= $quiz->question_count;
                    @endphp
                    <li class="flex flex-col gap-4 px-5 py-4 transition-colors hover:bg-slate-50/70 lg:flex-row lg:items-center">
                        <a href="{{ route('admin.sections.show', $section) }}" class="group flex min-w-0 flex-1 items-center gap-4">
                            <span @class([
                                'flex h-11 w-11 shrink-0 items-center justify-center rounded-xl text-base font-extrabold transition',
                                'bg-[#1E3A8A] text-white' => $section->status === 'dipublikasikan',
                                'bg-slate-100 text-slate-500 group-hover:bg-slate-200' => $section->status !== 'dipublikasikan',
                            ])>{{ $section->sort_order }}</span>
                            <span class="min-w-0">
                                <span class="flex flex-wrap items-center gap-2">
                                    <span class="font-semibold text-slate-900 group-hover:text-navy-700">{{ $section->title }}</span>
                                    <x-learning.status-badge :status="$section->status" />
                                </span>
                                @if ($section->description)
                                    <span class="mt-0.5 block max-w-xl truncate text-xs text-slate-500">{{ $section->description }}</span>
                                @endif
                            </span>
                        </a>

                        <div class="flex flex-wrap items-center gap-2 text-xs lg:justify-end">
                            <a href="{{ route('admin.sections.show', ['section' => $section, 'tab' => 'materi']) }}" class="inline-flex items-center gap-1.5 rounded-lg bg-slate-100 px-2.5 py-1.5 font-medium text-slate-600 transition hover:bg-navy-50 hover:text-navy-700">
                                <strong class="tabular-nums text-slate-900">{{ $section->published_materials_count }}/{{ $section->materials_count }}</strong> materi terbit
                            </a>
                            <a href="{{ route('admin.sections.show', ['section' => $section, 'tab' => 'soal']) }}" class="inline-flex items-center gap-1.5 rounded-lg bg-slate-100 px-2.5 py-1.5 font-medium text-slate-600 transition hover:bg-navy-50 hover:text-navy-700">
                                <strong class="tabular-nums text-slate-900">{{ $section->ready_questions_count }}/{{ $section->questions_count }}</strong> soal siap
                            </a>
                            <a href="{{ route('admin.sections.show', ['section' => $section, 'tab' => 'kuis']) }}" @class([
                                'inline-flex items-center gap-1.5 rounded-lg px-2.5 py-1.5 font-medium transition',
                                'bg-success-50 text-success-600' => $quiz && $quiz->isPublished() && $quizReady,
                                'bg-amber-50 text-amber-700' => $quiz && (! $quiz->isPublished() || ! $quizReady),
                                'bg-slate-100 text-slate-500' => ! $quiz,
                            ])>
                                @if (! $quiz)
                                    Kuis belum diatur
                                @elseif (! $quizReady)
                                    Soal kuis kurang
                                @else
                                    Kuis {{ mb_strtolower($quiz->statusLabel()) }}
                                @endif
                            </a>
                        </div>

                        <div class="flex shrink-0 items-center justify-end gap-1.5">
                            @can('kelola-materi')
                                <x-icon-button :href="route('admin.sections.edit', $section)" icon="edit" label="Ubah section" />
                            @endcan
                            @can('kelola-kuis')
                                <x-icon-button :href="route('admin.quizzes.edit', $section)" icon="clipboard" label="Atur kuis" />
                            @endcan
                            <x-icon-button :href="route('admin.sections.show', $section)" icon="open" label="Kelola section" tone="primary" />
                        </div>
                    </li>
                @endforeach
            </ol>
        @endif
    </div>

</x-layouts.dashboard>
