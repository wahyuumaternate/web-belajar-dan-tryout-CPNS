@php
    $fieldClass = 'block w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-navy-500/20 focus:border-navy-500 disabled:bg-slate-50 disabled:text-slate-500';
    $isLocked = $locked ?? false;
    $existingOptions = isset($question) ? $question->options : collect();

    $initialOptions = old('options')
        ? collect(old('options'))->map(fn ($option) => ['text' => $option['text'] ?? ''])->values()
        : ($existingOptions->isNotEmpty()
            ? $existingOptions->map(fn ($option) => ['text' => $option->option_text])->values()
            : collect(array_fill(0, 4, ['text' => ''])));

    $initialCorrect = (int) old('correct_option', $existingOptions->search(fn ($option) => $option->is_correct) ?: 0);
    $currentSection = (int) old('section_id', $question->section_id ?? ($defaultSectionId ?? 0));
@endphp

<div x-data="{
    options: @js($initialOptions),
    correct: {{ $initialCorrect }},
    min: {{ \App\Models\Question::MIN_OPTIONS }},
    max: {{ \App\Models\Question::MAX_OPTIONS }},
    addOption() { if (this.options.length < this.max) this.options.push({ text: '' }) },
    removeOption(i) {
        if (this.options.length <= this.min) return;
        this.options.splice(i, 1);
        if (this.correct === i) this.correct = 0;
        else if (this.correct > i) this.correct--;
    },
}">
    <div class="grid sm:grid-cols-2 gap-4 mb-5">
        <div>
            <label for="section_id" class="block text-sm font-semibold text-slate-700 mb-1.5">Section <span class="text-danger-600">*</span></label>
            <select id="section_id" name="section_id" required class="{{ $fieldClass }}" @if ($isLocked) disabled @endif>
                <option value="">Pilih section</option>
                @foreach ($sections as $section)
                    <option value="{{ $section->id }}" @selected($currentSection === $section->id)>{{ $section->label() }}</option>
                @endforeach
            </select>
            @if ($isLocked)
                <input type="hidden" name="section_id" value="{{ $question->section_id }}">
            @endif
            <x-input-error :messages="$errors->get('section_id')" class="mt-1.5" />
        </div>
        <div>
            <label for="topic" class="block text-sm font-semibold text-slate-700 mb-1.5">Topik (tag)</label>
            <input id="topic" name="topic" value="{{ old('topic', $question->topic ?? '') }}" maxlength="100" placeholder="mis. HTML, CSS" class="{{ $fieldClass }}">
            <x-input-error :messages="$errors->get('topic')" class="mt-1.5" />
        </div>
        <div>
            <label for="difficulty" class="block text-sm font-semibold text-slate-700 mb-1.5">Tingkat kesulitan</label>
            <select id="difficulty" name="difficulty" required class="{{ $fieldClass }}">
                @foreach (\App\Models\Question::DIFFICULTIES as $value => $label)
                    <option value="{{ $value }}" @selected(old('difficulty', $question->difficulty ?? 'sedang') === $value)>{{ $label }}</option>
                @endforeach
            </select>
            <x-input-error :messages="$errors->get('difficulty')" class="mt-1.5" />
        </div>
        <div>
            <label for="status" class="block text-sm font-semibold text-slate-700 mb-1.5">Status</label>
            <select id="status" name="status" required class="{{ $fieldClass }}">
                @foreach (\App\Models\Question::STATUSES as $value => $label)
                    <option value="{{ $value }}" @selected(old('status', $question->status ?? 'draft') === $value)>{{ $label }}</option>
                @endforeach
            </select>
            <p class="mt-1.5 text-xs text-slate-400">Hanya soal Siap yang dapat muncul di kuis.</p>
            <x-input-error :messages="$errors->get('status')" class="mt-1.5" />
        </div>
    </div>

    <div class="mb-5">
        <label for="question_text" class="block text-sm font-semibold text-slate-700 mb-1.5">Pertanyaan <span class="text-danger-600">*</span></label>
        <textarea id="question_text" name="question_text" rows="4" required maxlength="5000" class="{{ $fieldClass }}" @if ($isLocked) readonly @endif>{{ old('question_text', $question->question_text ?? '') }}</textarea>
        <x-input-error :messages="$errors->get('question_text')" class="mt-1.5" />
    </div>

    <div class="mb-5">
        <label for="image" class="block text-sm font-semibold text-slate-700 mb-1.5">Gambar soal (opsional)</label>
        @if (isset($question) && $question->image_path)
            <img src="{{ route('soal.gambar', $question) }}" alt="Gambar soal saat ini" class="mb-3 max-h-48 rounded-lg border border-slate-200">
            @unless ($isLocked)
                <label class="mb-3 flex items-center gap-2 text-sm text-slate-600">
                    <input type="checkbox" name="remove_image" value="1" class="rounded border-slate-300 text-danger-600 focus:ring-danger-600/30">
                    Hapus gambar ini
                </label>
            @endunless
        @endif
        @unless ($isLocked)
            <x-file-input id="image" name="image" accept="image/png,image/jpeg,image/webp" hint="JPG, PNG, atau WebP, maksimal 2 MB." />
        @endunless
        <x-input-error :messages="$errors->get('image')" class="mt-1.5" />
    </div>

    <fieldset class="mb-5">
        <legend class="block text-sm font-semibold text-slate-700 mb-1">Pilihan jawaban <span class="text-danger-600">*</span></legend>
        <p class="text-xs text-slate-400 mb-3">2–5 pilihan. Pilih tepat satu sebagai kunci jawaban.</p>

        <input type="hidden" name="correct_option" :value="correct">

        <template x-for="(option, i) in options" :key="i">
            <div class="flex items-center gap-3 mb-2.5">
                <label class="flex items-center gap-2 shrink-0 cursor-pointer" :title="'Jadikan kunci jawaban'">
                    <input type="radio" :checked="correct === i" @change="correct = i" @if ($isLocked) disabled @endif class="w-4 h-4 text-success-600 focus:ring-success-600/30">
                    <span class="w-5 text-sm font-bold text-slate-500" x-text="String.fromCharCode(65 + i)"></span>
                </label>
                <input type="text" :name="'options[' + i + '][text]'" x-model="option.text" placeholder="Teks pilihan jawaban" required maxlength="1000" @if ($isLocked) readonly @endif
                    class="flex-1 rounded-lg border px-3.5 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-navy-500/20 focus:border-navy-500"
                    :class="correct === i ? 'border-success-600 bg-success-50' : 'border-slate-300'">
                @unless ($isLocked)
                    <button type="button" @click="removeOption(i)" :disabled="options.length <= min" class="text-xs font-semibold text-slate-400 hover:text-danger-600 disabled:opacity-30 disabled:cursor-not-allowed">Hapus</button>
                @endunless
            </div>
        </template>

        @unless ($isLocked)
            <button type="button" @click="addOption()" x-show="options.length < max" class="mt-1 text-sm font-semibold text-navy-700 hover:underline">+ Tambah pilihan</button>
        @endunless
        <x-input-error :messages="$errors->get('options')" class="mt-1.5" />
        <x-input-error :messages="$errors->get('correct_option')" class="mt-1.5" />
        @foreach ($errors->get('options.*') as $messages)
            <x-input-error :messages="$messages" class="mt-1.5" />
        @endforeach
    </fieldset>

    <div>
        <label for="explanation" class="block text-sm font-semibold text-slate-700 mb-1.5">Pembahasan</label>
        <textarea id="explanation" name="explanation" rows="3" maxlength="5000" class="{{ $fieldClass }}">{{ old('explanation', $question->explanation ?? '') }}</textarea>
        <p class="mt-1.5 text-xs text-slate-400">Ditampilkan ke mahasiswa setelah kuis selesai bila pembahasan kuis diaktifkan.</p>
        <x-input-error :messages="$errors->get('explanation')" class="mt-1.5" />
    </div>
</div>
