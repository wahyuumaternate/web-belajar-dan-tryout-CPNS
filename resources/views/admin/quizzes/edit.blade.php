<x-layouts.dashboard active="mata-kuliah" title="Atur Kuis">

    @php
        $fieldClass = 'block w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-navy-500/20 focus:border-navy-500';
    @endphp

    <x-dashboard.breadcrumb :items="['Mata kuliah' => route('admin.courses.index'), $section->course->name => route('admin.courses.show', $section->course), 'Section '.$section->sort_order => route('admin.sections.show', ['section' => $section, 'tab' => 'kuis']), 'Atur kuis' => null]" />
    <x-dashboard.page-heading :title="'Kuis: '.$section->title" :subtitle="'Section '.$section->sort_order.' · '.$readyQuestions.' soal berstatus Siap di bank soal section ini.'">
        @can('kelola-bank-soal')
            <a href="{{ route('admin.sections.show', ['section' => $section, 'tab' => 'soal']) }}" class="rounded-lg border border-slate-300 bg-white px-4 py-2.5 text-sm font-semibold text-slate-700 hover:bg-slate-50 transition whitespace-nowrap">Bank soal section</a>
        @endcan
    </x-dashboard.page-heading>

    <x-dashboard.form-card :action="route('admin.quizzes.update', $section)" method="PUT" submit-label="Simpan Kuis" :cancel-url="route('admin.sections.show', ['section' => $section, 'tab' => 'kuis'])">

            <div class="mb-5">
                <label for="title" class="block text-sm font-semibold text-slate-700 mb-1.5">Judul kuis <span class="text-danger-600">*</span></label>
                <input id="title" name="title" value="{{ old('title', $quiz->title) }}" required maxlength="200" class="{{ $fieldClass }}">
                <x-input-error :messages="$errors->get('title')" class="mt-1.5" />
            </div>

            <div class="mb-5">
                <label for="description" class="block text-sm font-semibold text-slate-700 mb-1.5">Petunjuk / deskripsi</label>
                <textarea id="description" name="description" rows="2" maxlength="2000" class="{{ $fieldClass }}">{{ old('description', $quiz->description) }}</textarea>
                <x-input-error :messages="$errors->get('description')" class="mt-1.5" />
            </div>

            <div class="grid sm:grid-cols-2 gap-4 mb-5">
                <div>
                    <label for="question_count" class="block text-sm font-semibold text-slate-700 mb-1.5">Jumlah soal <span class="text-danger-600">*</span></label>
                    <input id="question_count" type="number" min="1" max="200" name="question_count" value="{{ old('question_count', $quiz->question_count) }}" required class="{{ $fieldClass }}">
                    <p class="mt-1.5 text-xs text-slate-400">Diambil acak dari {{ $readyQuestions }} soal siap.</p>
                    <x-input-error :messages="$errors->get('question_count')" class="mt-1.5" />
                </div>
                <div>
                    <label for="duration_minutes" class="block text-sm font-semibold text-slate-700 mb-1.5">Durasi (menit) <span class="text-danger-600">*</span></label>
                    <input id="duration_minutes" type="number" min="1" max="600" name="duration_minutes" value="{{ old('duration_minutes', $quiz->duration_minutes) }}" required class="{{ $fieldClass }}">
                    <x-input-error :messages="$errors->get('duration_minutes')" class="mt-1.5" />
                </div>
                <div>
                    <label for="passing_score" class="block text-sm font-semibold text-slate-700 mb-1.5">Nilai lulus (0–100) <span class="text-danger-600">*</span></label>
                    <input id="passing_score" type="number" min="0" max="100" name="passing_score" value="{{ old('passing_score', $quiz->passing_score) }}" required class="{{ $fieldClass }}">
                    <x-input-error :messages="$errors->get('passing_score')" class="mt-1.5" />
                </div>
                <div>
                    <label for="max_attempts" class="block text-sm font-semibold text-slate-700 mb-1.5">Batas percobaan</label>
                    <input id="max_attempts" type="number" min="1" max="100" name="max_attempts" value="{{ old('max_attempts', $quiz->max_attempts) }}" placeholder="Kosong = tanpa batas" class="{{ $fieldClass }}">
                    <x-input-error :messages="$errors->get('max_attempts')" class="mt-1.5" />
                </div>
            </div>

            <label class="mb-5 flex items-start gap-3">
                <input type="hidden" name="show_discussion" value="0">
                <input type="checkbox" name="show_discussion" value="1" @checked(old('show_discussion', $quiz->show_discussion)) class="mt-0.5 rounded border-slate-300 text-navy-700 focus:ring-navy-500/30">
                <span class="text-sm text-slate-700">
                    <span class="font-semibold">Tampilkan kunci & pembahasan</span>
                    <span class="block text-xs text-slate-500">Ditampilkan ke mahasiswa setelah percobaan selesai. Jika tidak dicentang, mahasiswa hanya melihat nilai dan jumlah jawaban benar, tanpa tinjauan per soal.</span>
                </span>
            </label>

            <div class="max-w-xs">
                <label for="status" class="block text-sm font-semibold text-slate-700 mb-1.5">Status</label>
                <select id="status" name="status" required class="{{ $fieldClass }}">
                    @foreach (\App\Models\Quiz::STATUSES as $value => $label)
                        <option value="{{ $value }}" @selected(old('status', $quiz->status) === $value)>{{ $label }}</option>
                    @endforeach
                </select>
                <p class="mt-1.5 text-xs text-slate-400">Kuis hanya dapat dipublikasikan bila soal siap mencukupi jumlah soal.</p>
                <x-input-error :messages="$errors->get('status')" class="mt-1.5" />
            </div>

    </x-dashboard.form-card>

</x-layouts.dashboard>
