<?php

namespace App\Http\Controllers\Admin;

use App\Exports\QuestionsExport;
use App\Exports\QuestionsTemplateExport;
use App\Http\Controllers\Controller;
use App\Imports\QuestionsImport;
use App\Models\Question;
use App\Models\Section;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Bank soal per section (PRD BANK-01 s.d. BANK-05).
 */
class QuestionController extends Controller
{
    /**
     * Bank soal kini ada di halaman section (hanya soal section itu, berhalaman), agar tidak memuat ribuan soal
     * dari semua mata kuliah. Alamat lama dialihkan agar tautan tetap berfungsi.
     */
    public function index(Request $request): RedirectResponse
    {
        $section = Section::managedBy($request->user())->find($request->integer('section'));

        return $section
            ? redirect()->route('admin.sections.show', ['section' => $section, 'tab' => 'soal'])
            : redirect()->route('admin.courses.index');
    }

    public function create(Request $request): View
    {
        return view('admin.questions.create', [
            'sections' => $this->managedSections($request->user()),
            'defaultSectionId' => $request->integer('section') ?: null,
            'defaultSection' => Section::managedBy($request->user())->find($request->integer('section')),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        DB::transaction(function () use ($request, $data) {
            $question = Question::create([
                'section_id' => $data['section_id'],
                'question_text' => $data['question_text'],
                'explanation' => $data['explanation'] ?? null,
                'topic' => $data['topic'] ?? null,
                'difficulty' => $data['difficulty'],
                'status' => $data['status'],
                'image_path' => $request->hasFile('image') ? $request->file('image')->store('question-images', 'local') : null,
                'created_by' => $request->user()->id,
            ]);

            $this->syncOptions($question, $data['options'], (int) $data['correct_option']);
        });

        return redirect()->route('admin.sections.show', ['section' => Section::findOrFail($data['section_id']), 'tab' => 'soal'])->with('status', 'Soal berhasil ditambahkan.');
    }

    public function edit(Request $request, Question $question): View
    {
        Gate::authorize('kelola-section', $question->section);

        $question->load('options');

        return view('admin.questions.edit', [
            'question' => $question,
            'sections' => $this->managedSections($request->user()),
            'locked' => $question->isLocked(),
        ]);
    }

    public function update(Request $request, Question $question): RedirectResponse
    {
        Gate::authorize('kelola-section', $question->section);

        $data = $this->validated($request);
        $locked = $question->isLocked();

        if ($locked && $this->contentChanged($question, $data, $request)) {
            return back()->withInput()->withErrors([
                'question_text' => 'Soal ini sudah muncul di percobaan kuis mahasiswa, sehingga section, pertanyaan, gambar, pilihan, dan kunci jawabannya terkunci. '
                    .'Buat soal baru untuk revisi, lalu arsipkan soal ini. Pembahasan, topik, kesulitan, dan status tetap bisa diubah.',
            ]);
        }

        DB::transaction(function () use ($request, $question, $data, $locked) {
            $question->fill([
                'explanation' => $data['explanation'] ?? null,
                'topic' => $data['topic'] ?? null,
                'difficulty' => $data['difficulty'],
                'status' => $data['status'],
            ]);

            if (! $locked) {
                $question->fill([
                    'section_id' => $data['section_id'],
                    'question_text' => $data['question_text'],
                ]);

                if ($request->boolean('remove_image') || $request->hasFile('image')) {
                    $this->deleteImage($question);
                    $question->image_path = $request->hasFile('image') ? $request->file('image')->store('question-images', 'local') : null;
                }

                $question->options()->delete();
                $this->syncOptions($question, $data['options'], (int) $data['correct_option']);
            }

            $question->save();
        });

        return redirect()->route('admin.sections.show', ['section' => Section::findOrFail($question->section_id), 'tab' => 'soal'])->with('status', 'Soal berhasil diperbarui.');
    }

    public function destroy(Question $question): RedirectResponse
    {
        Gate::authorize('kelola-section', $question->section);

        if ($question->isLocked()) {
            return back()->withErrors([
                'question' => 'Soal ini sudah muncul di percobaan kuis mahasiswa dan tidak dapat dihapus. Ubah statusnya menjadi Diarsipkan.',
            ]);
        }

        $this->deleteImage($question);
        $question->delete();

        return back()->with('status', 'Soal berhasil dihapus.');
    }

    public function export(Request $request): BinaryFileResponse
    {
        $sectionId = $request->integer('section') ?: null;
        $sectionIds = Section::managedBy($request->user())
            ->when($sectionId, fn ($query) => $query->whereKey($sectionId))
            ->pluck('id')
            ->all();

        return Excel::download(new QuestionsExport($sectionIds), 'bank-soal-'.now()->format('Ymd-His').'.xlsx');
    }

    public function template(): BinaryFileResponse
    {
        return Excel::download(new QuestionsTemplateExport, 'template-bank-soal.xlsx');
    }

    public function import(Request $request): RedirectResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,xls', 'max:5120'],
        ]);

        $import = new QuestionsImport($request->user(), Section::managedBy($request->user())->find($request->integer('section')));
        Excel::import($import, $request->file('file'));

        if (count($import->errors) > 0) {
            return back()
                ->with('status', "{$import->imported} soal berhasil diimpor. ".count($import->errors).' baris gagal.')
                ->with('importErrors', $import->errors);
        }

        return back()->with('status', "{$import->imported} soal berhasil diimpor.");
    }

    /**
     * Section dari mata kuliah yang dikelola pengguna, beserta kode mata kuliahnya untuk label.
     *
     * @return Collection<int, Section>
     */
    private function managedSections(User $user): Collection
    {
        return Section::managedBy($user)
            ->with('course:id,code')
            ->orderBy('course_id')
            ->ordered()
            ->get(['id', 'course_id', 'title', 'sort_order']);
    }

    /**
     * Struktur soal selalu divalidasi: 2–5 pilihan, tepat satu kunci, pertanyaan tidak kosong (PRD §10.1).
     *
     * @return array{section_id: int, question_text: string, explanation: ?string, topic: ?string, difficulty: string, status: string, options: list<array{text: string}>, correct_option: int}
     */
    private function validated(Request $request): array
    {
        $optionCount = count((array) $request->input('options', []));

        return $request->validate([
            'section_id' => ['required', 'integer', Rule::in(Section::managedBy($request->user())->pluck('id')->all())],
            'question_text' => ['required', 'string', 'max:5000'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:'.Question::MAX_IMAGE_KB],
            'explanation' => ['nullable', 'string', 'max:5000'],
            'topic' => ['nullable', 'string', 'max:100'],
            'difficulty' => ['required', Rule::in(array_keys(Question::DIFFICULTIES))],
            'status' => ['required', Rule::in(array_keys(Question::STATUSES))],
            'options' => ['required', 'array', 'min:'.Question::MIN_OPTIONS, 'max:'.Question::MAX_OPTIONS],
            'options.*.text' => ['required', 'string', 'max:1000'],
            'correct_option' => ['required', 'integer', 'min:0', 'max:'.max(0, $optionCount - 1)],
        ], [
            'options.min' => 'Soal harus memiliki minimal :min pilihan jawaban.',
            'options.max' => 'Soal maksimal memiliki :max pilihan jawaban.',
            'correct_option.required' => 'Pilih satu kunci jawaban.',
            'correct_option.max' => 'Kunci jawaban harus salah satu pilihan yang tersedia.',
            'image.max' => 'Ukuran gambar soal maksimal 2 MB.',
        ]);
    }

    /**
     * Apakah isi yang memengaruhi hasil mahasiswa berubah: section, pertanyaan, gambar, pilihan, atau kunci.
     *
     * @param  array<string, mixed>  $data
     */
    private function contentChanged(Question $question, array $data, Request $request): bool
    {
        $normalize = fn (?string $text) => trim(str_replace("\r\n", "\n", (string) $text));

        if ($normalize($data['question_text']) !== $normalize($question->question_text)
            || (int) $data['section_id'] !== (int) $question->section_id
            || $request->hasFile('image')
            || $request->boolean('remove_image')) {
            return true;
        }

        $submitted = collect($data['options'])->values()->map(fn (array $option, int $i) => [
            $normalize($option['text']),
            $i === (int) $data['correct_option'],
        ])->all();

        $existing = $question->options->values()->map(fn ($option) => [
            $normalize($option->option_text),
            (bool) $option->is_correct,
        ])->all();

        return $submitted !== $existing;
    }

    /**
     * @param  list<array{text: string}>  $options
     */
    private function syncOptions(Question $question, array $options, int $correctIndex): void
    {
        foreach (array_values($options) as $i => $option) {
            $question->options()->create([
                'option_text' => $option['text'],
                'is_correct' => $i === $correctIndex,
                'order' => $i,
            ]);
        }
    }

    private function deleteImage(Question $question): void
    {
        if ($question->image_path && Storage::disk('local')->exists($question->image_path)) {
            Storage::disk('local')->delete($question->image_path);
        }
    }
}
