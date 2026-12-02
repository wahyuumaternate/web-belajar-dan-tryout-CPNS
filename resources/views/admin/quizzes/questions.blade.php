<x-layouts.dashboard active="tryout-admin" title="Pilih Soal Tetap">

    <x-dashboard.breadcrumb :items="['Tryout' => route('admin.quizzes.index'), $quiz->title => route('admin.quizzes.edit', $quiz), 'Soal tetap' => null]" />
    <x-dashboard.page-heading :title="'Soal tetap: '.$quiz->title" subtitle="Semua peserta mendapat soal yang sama. Hanya soal berstatus Siap yang bisa dipilih." />

    @if ($errors->any())
        <div class="mb-4 rounded-xl border border-danger-600/20 bg-danger-50 px-4 py-3 text-sm text-danger-600">{{ $errors->first() }}</div>
    @endif

    <div class="mb-4 flex flex-wrap gap-2">
        @foreach ($composition as $key => $count)
            <a href="{{ route('admin.quizzes.questions', ['quiz' => $quiz, 'category' => $key]) }}" class="rounded-full px-4 py-2 text-sm font-bold {{ $category === $key ? 'bg-[#1E3A8A] text-white' : 'bg-white text-slate-600 ring-1 ring-slate-200' }}">
                {{ \App\Support\Skd::categoryLabel($key) }} · {{ (int) ($selectedCounts[$key] ?? 0) }}/{{ $count }}
            </a>
        @endforeach
    </div>

    <form method="POST" action="{{ route('admin.quizzes.questions.update', $quiz) }}" x-data="{ selected: @js(array_map('strval', $selectedIds)), limit: {{ $composition[$category] }} }">
        @csrf
        @method('PUT')
        <input type="hidden" name="category" value="{{ $category }}">

        <div class="rounded-2xl bg-white border border-slate-200 divide-y divide-slate-100">
            @forelse ($questions as $question)
                <label class="flex items-start gap-3 px-5 py-3.5 text-sm">
                    <input type="checkbox" name="questions[]" value="{{ $question->id }}" x-model="selected" @disabled($locked) class="mt-0.5 rounded border-slate-300 text-navy-700">
                    <span class="min-w-0">
                        <span class="block text-slate-800">{{ \Illuminate\Support\Str::limit($question->question_text, 200) }}</span>
                        <span class="text-xs text-slate-500">{{ $question->subcategoryLabel() }} · {{ $question->difficultyLabel() }}</span>
                    </span>
                </label>
            @empty
                <x-dashboard.empty-state title="Belum ada soal Siap untuk subtes ini." />
            @endforelse
        </div>

        @unless ($locked)
            <div class="sticky bottom-0 mt-4 flex items-center gap-3 rounded-xl border border-slate-200 bg-white/95 px-5 py-3 backdrop-blur">
                <button type="submit" class="rounded-lg bg-[#1E3A8A] px-5 py-2.5 text-sm font-bold text-white hover:bg-navy-800">Simpan pilihan</button>
                <p class="text-sm text-slate-500">Terpilih di subtes ini: <strong class="text-slate-900" x-text="selected.filter(id => {{ $questions->pluck('id')->map(fn ($id) => (string) $id)->toJson() }}.includes(id)).length"></strong> / {{ $composition[$category] }}</p>
            </div>
        @endunless
    </form>

</x-layouts.dashboard>
