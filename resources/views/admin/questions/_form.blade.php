@php
    $fieldClass = 'block w-full rounded-lg border border-slate-300 px-3.5 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-navy-500/20 focus:border-navy-500 disabled:bg-slate-50 disabled:text-slate-500';
    $isLocked = $locked ?? false;
    $existingOptions = $question->exists ? $question->options->values() : collect();
    $optionCount = \App\Support\Skd::OPTION_COUNT;

    $initialOptions = collect(range(0, $optionCount - 1))->map(fn (int $i) => [
        'text' => old("options.{$i}.text", $existingOptions->get($i)?->option_text ?? ''),
        'points' => (int) old("options.{$i}.points", $existingOptions->get($i)?->points ?: ($optionCount - $i)),
    ])->all();

    $existingCorrect = $existingOptions->search(fn ($option) => $option->is_correct);
    $initialCorrect = (int) old('correct_option', $existingCorrect === false ? 0 : $existingCorrect);
    $initialCategory = old('category', $question->category);
@endphp

<div x-data="{
    category: @js($initialCategory),
    subcategories: @js(\App\Support\Skd::SUBCATEGORIES),
    subcategory: @js(old('subcategory', $question->subcategory)),
    options: @js($initialOptions),
    correct: {{ $initialCorrect }},
    get usesPoints() { return this.category === 'tkp' },
}">
    <div class="grid sm:grid-cols-2 gap-4 mb-5">
        <div>
            <label for="category" class="block text-sm font-semibold text-slate-700 mb-1.5">Subtes <span class="text-danger-600">*</span></label>
            <select id="category" name="category" x-model="category" @change="subcategory = Object.keys(subcategories[category])[0]" required class="{{ $fieldClass }}" @if ($isLocked) disabled @endif>
                @foreach (\App\Support\Skd::CATEGORIES as $value => $label)
                    <option value="{{ $value }}">{{ $label }} — {{ \App\Support\Skd::CATEGORY_NAMES[$value] }}</option>
                @endforeach
            </select>
            @if ($isLocked)
                <input type="hidden" name="category" value="{{ $question->category }}">
            @endif
            <x-input-error :messages="$errors->get('category')" class="mt-1.5" />
        </div>
        <div>
            <label for="subcategory" class="block text-sm font-semibold text-slate-700 mb-1.5">Subkategori <span class="text-danger-600">*</span></label>
            <select id="subcategory" name="subcategory" x-model="subcategory" required class="{{ $fieldClass }}">
                <template x-for="(label, key) in subcategories[category]" :key="key">
                    <option :value="key" x-text="label" :selected="key === subcategory"></option>
                </template>
            </select>
            <x-input-error :messages="$errors->get('subcategory')" class="mt-1.5" />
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
            <p class="mt-1.5 text-xs text-slate-400">Hanya soal Siap yang dapat muncul di tryout.</p>
            <x-input-error :messages="$errors->get('status')" class="mt-1.5" />
        </div>
    </div>

    <div class="mb-5">
        <label for="question_text" class="block text-sm font-semibold text-slate-700 mb-1.5">Pertanyaan <span class="text-danger-600">*</span></label>
        <textarea id="question_text" name="question_text" rows="5" required maxlength="10000" class="{{ $fieldClass }}" @if ($isLocked) readonly @endif>{{ old('question_text', $question->question_text ?? '') }}</textarea>
        <x-input-error :messages="$errors->get('question_text')" class="mt-1.5" />
    </div>

    <div class="mb-5">
        <label for="image" class="block text-sm font-semibold text-slate-700 mb-1.5">Gambar soal (opsional, mis. soal figural)</label>
        @if ($question->exists && $question->image_path)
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
        <p class="text-xs text-slate-400 mb-3" x-show="!usesPoints">Lima pilihan. Pilih tepat satu sebagai kunci jawaban (benar = 5 poin).</p>
        <p class="text-xs text-slate-400 mb-3" x-show="usesPoints" x-cloak>Lima pilihan. Beri setiap pilihan poin 1–5 sesuai kualitas sikapnya.</p>

        <input type="hidden" name="correct_option" :value="correct" :disabled="usesPoints">

        <template x-for="(option, i) in options" :key="i">
            <div class="flex items-center gap-3 mb-2.5">
                <label class="flex items-center gap-2 shrink-0 cursor-pointer" x-show="!usesPoints" title="Jadikan kunci jawaban">
                    <input type="radio" :checked="correct === i" @change="correct = i" @if ($isLocked) disabled @endif class="w-4 h-4 text-success-600 focus:ring-success-600/30">
                </label>
                <span class="w-5 shrink-0 text-sm font-bold text-slate-500" x-text="String.fromCharCode(65 + i)"></span>
                <input type="text" :name="'options[' + i + '][text]'" x-model="option.text" placeholder="Teks pilihan jawaban" required maxlength="2000" @if ($isLocked) readonly @endif class="{{ $fieldClass }}">
                <select x-show="usesPoints" x-cloak :name="'options[' + i + '][points]'" x-model.number="option.points" :disabled="!usesPoints" aria-label="Poin pilihan" class="w-24 shrink-0 rounded-lg border border-slate-300 px-2 py-2.5 text-sm" @if ($isLocked) disabled @endif>
                    @foreach (range(\App\Support\Skd::TKP_MIN_POINTS, \App\Support\Skd::TKP_MAX_POINTS) as $point)
                        <option value="{{ $point }}">{{ $point }} poin</option>
                    @endforeach
                </select>
                @if ($isLocked)
                    <input type="hidden" x-show="false" :name="'options[' + i + '][points]'" :value="option.points" :disabled="!usesPoints">
                @endif
            </div>
        </template>
        <x-input-error :messages="$errors->get('options')" class="mt-1.5" />
        <x-input-error :messages="$errors->get('options.*.text')" class="mt-1.5" />
        <x-input-error :messages="$errors->get('options.*.points')" class="mt-1.5" />
        <x-input-error :messages="$errors->get('correct_option')" class="mt-1.5" />
    </fieldset>

    <div>
        <label for="explanation" class="block text-sm font-semibold text-slate-700 mb-1.5">Pembahasan</label>
        <textarea id="explanation" name="explanation" rows="4" maxlength="10000" class="{{ $fieldClass }}">{{ old('explanation', $question->explanation ?? '') }}</textarea>
        <p class="mt-1.5 text-xs text-slate-400">Tampil ke peserta setelah tryout dikirim.</p>
        <x-input-error :messages="$errors->get('explanation')" class="mt-1.5" />
    </div>
</div>
