@php
    $fieldClass = 'block w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-navy-500/20 focus:border-navy-500 disabled:bg-slate-50 disabled:text-slate-500';
    $structureLocked = $hasAttempts ?? false;
    $miniCategory = collect($quiz->composition())->keys()->first() ?? \App\Support\Skd::TWK;
@endphp

<div x-data="{ type: @js(old('type', $quiz->type)) }">
    <div class="mb-5">
        <label for="title" class="block text-sm font-semibold text-slate-700 mb-1.5">Judul tryout <span class="text-danger-600">*</span></label>
        <input id="title" name="title" value="{{ old('title', $quiz->title) }}" required maxlength="200" placeholder="mis. Tryout SKD #1" class="{{ $fieldClass }}">
        <x-input-error :messages="$errors->get('title')" class="mt-1.5" />
    </div>

    <div class="mb-5">
        <label for="description" class="block text-sm font-semibold text-slate-700 mb-1.5">Deskripsi</label>
        <textarea id="description" name="description" rows="2" maxlength="2000" class="{{ $fieldClass }}">{{ old('description', $quiz->description) }}</textarea>
        <x-input-error :messages="$errors->get('description')" class="mt-1.5" />
    </div>

    @if ($structureLocked)
        <div class="mb-5 rounded-xl border border-amber-500/30 bg-amber-50 px-4 py-3 text-sm text-amber-700">
            Tryout ini sudah dikerjakan peserta. Jenis, komposisi, dan mode soal terkunci agar peringkat tetap sebanding.
        </div>
    @endif

    <fieldset class="mb-5" @disabled($structureLocked)>
        <legend class="block text-sm font-semibold text-slate-700 mb-2">Jenis tryout</legend>
        <div class="grid gap-3 sm:grid-cols-2">
            @foreach (\App\Models\Quiz::TYPES as $value => $label)
                <label class="flex items-start gap-3 rounded-xl border border-slate-200 p-4 cursor-pointer" :class="type === '{{ $value }}' && 'border-navy-700 ring-1 ring-navy-700'">
                    <input type="radio" name="type" value="{{ $value }}" x-model="type" class="mt-0.5 text-navy-700">
                    <span class="text-sm">
                        <span class="font-semibold text-slate-900">{{ $label }}</span>
                        <span class="block text-xs text-slate-500">{{ $value === 'skd' ? 'TWK, TIU, TKP dalam satu tryout; dinilai lolos/tidak ambang batas.' : 'Satu subtes saja untuk latihan terfokus.' }}</span>
                    </span>
                </label>
            @endforeach
        </div>

        <div class="mt-4 grid gap-4 sm:grid-cols-3" x-show="type === 'skd'">
            @foreach (\App\Support\Skd::CATEGORIES as $category => $label)
                <div>
                    <label for="{{ $category }}_count" class="block text-sm font-semibold text-slate-700 mb-1.5">Jumlah soal {{ $label }}</label>
                    <input id="{{ $category }}_count" type="number" min="0" max="100" name="{{ $category }}_count" value="{{ old("{$category}_count", $quiz->{"{$category}_count"}) }}" :disabled="type !== 'skd'" class="{{ $fieldClass }}">
                    <p class="mt-1 text-xs text-slate-400">Baku: {{ \App\Support\Skd::STANDARD_COMPOSITION[$category] }} · siap di bank: {{ $readyCounts[$category] ?? 0 }}</p>
                </div>
            @endforeach
        </div>

        <div class="mt-4 grid gap-4 sm:grid-cols-2" x-show="type === 'mini'" x-cloak>
            <div>
                <label for="mini_category" class="block text-sm font-semibold text-slate-700 mb-1.5">Subtes</label>
                <select id="mini_category" name="mini_category" :disabled="type !== 'mini'" class="{{ $fieldClass }}">
                    @foreach (\App\Support\Skd::CATEGORIES as $category => $label)
                        <option value="{{ $category }}" @selected(old('mini_category', $miniCategory) === $category)>{{ $label }} (siap: {{ $readyCounts[$category] ?? 0 }})</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="mini_count" class="block text-sm font-semibold text-slate-700 mb-1.5">Jumlah soal</label>
                <input id="mini_count" type="number" min="1" max="100" name="mini_count" value="{{ old('mini_count', $quiz->questionCount() ?: 10) }}" :disabled="type !== 'mini'" class="{{ $fieldClass }}">
            </div>
        </div>
        @foreach (['type', 'twk_count', 'tiu_count', 'tkp_count', 'mini_category', 'mini_count'] as $field)
            <x-input-error :messages="$errors->get($field)" class="mt-1.5" />
        @endforeach

        <div class="mt-4">
            <label for="question_mode" class="block text-sm font-semibold text-slate-700 mb-1.5">Pengambilan soal</label>
            <select id="question_mode" name="question_mode" class="{{ $fieldClass }}">
                @foreach (\App\Models\Quiz::QUESTION_MODES as $value => $label)
                    <option value="{{ $value }}" @selected(old('question_mode', $quiz->question_mode) === $value)>{{ $label }}</option>
                @endforeach
            </select>
            <p class="mt-1 text-xs text-slate-400">Acak: tiap peserta mendapat soal berbeda dengan komposisi kesulitan seimbang. Tetap: semua peserta mendapat soal yang sama (pilih setelah disimpan).</p>
        </div>
    </fieldset>

    @if ($structureLocked)
        {{-- Fieldset nonaktif tidak terkirim; nilai lama dipertahankan server. --}}
        <input type="hidden" name="type" value="{{ $quiz->type }}">
        <input type="hidden" name="question_mode" value="{{ $quiz->question_mode }}">
        @foreach (\App\Support\Skd::CATEGORIES as $category => $label)
            <input type="hidden" name="{{ $category }}_count" value="{{ $quiz->{"{$category}_count"} }}">
        @endforeach
        <input type="hidden" name="mini_category" value="{{ $miniCategory }}">
        <input type="hidden" name="mini_count" value="{{ max(1, $quiz->questionCount()) }}">
    @endif

    <div class="grid gap-4 sm:grid-cols-2 mb-5">
        <div>
            <label for="duration_minutes" class="block text-sm font-semibold text-slate-700 mb-1.5">Durasi (menit) <span class="text-danger-600">*</span></label>
            <input id="duration_minutes" type="number" min="1" max="300" name="duration_minutes" value="{{ old('duration_minutes', $quiz->duration_minutes) }}" required class="{{ $fieldClass }}">
            <p class="mt-1 text-xs text-slate-400">Format baku SKD: {{ \App\Support\Skd::STANDARD_DURATION_MINUTES }} menit.</p>
            <x-input-error :messages="$errors->get('duration_minutes')" class="mt-1.5" />
        </div>
        <div>
            <label for="status" class="block text-sm font-semibold text-slate-700 mb-1.5">Status</label>
            <select id="status" name="status" required class="{{ $fieldClass }}">
                @foreach (\App\Models\Quiz::STATUSES as $value => $label)
                    <option value="{{ $value }}" @selected(old('status', $quiz->status) === $value)>{{ $label }}</option>
                @endforeach
            </select>
            <p class="mt-1 text-xs text-slate-400">Hanya bisa dipublikasikan bila soal tiap subtes mencukupi.</p>
            <x-input-error :messages="$errors->get('status')" class="mt-1.5" />
        </div>
    </div>

    <label class="flex items-start gap-3">
        <input type="hidden" name="show_discussion" value="0">
        <input type="checkbox" name="show_discussion" value="1" @checked(old('show_discussion', $quiz->show_discussion)) class="mt-0.5 rounded border-slate-300 text-navy-700 focus:ring-navy-500/30">
        <span class="text-sm text-slate-700">
            <span class="font-semibold">Tampilkan kunci & pembahasan</span>
            <span class="block text-xs text-slate-500">Ditampilkan ke peserta setelah tryout dikirim.</span>
        </span>
    </label>
</div>
