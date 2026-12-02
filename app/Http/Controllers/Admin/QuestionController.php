<?php

namespace App\Http\Controllers\Admin;

use App\Exports\QuestionsExport;
use App\Exports\QuestionsTemplateExport;
use App\Http\Controllers\Controller;
use App\Imports\QuestionsImport;
use App\Models\Question;
use App\Support\Skd;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Bank soal SKD (PRD BANK-01 s.d. BANK-04).
 */
class QuestionController extends Controller
{
    public function index(Request $request): View
    {
        $filters = [
            'category' => array_key_exists($request->string('category')->toString(), Skd::CATEGORIES) ? $request->string('category')->toString() : null,
            'subcategory' => $request->string('subcategory')->toString() ?: null,
            'difficulty' => array_key_exists($request->string('difficulty')->toString(), Question::DIFFICULTIES) ? $request->string('difficulty')->toString() : null,
            'status' => array_key_exists($request->string('status')->toString(), Question::STATUSES) ? $request->string('status')->toString() : null,
            'q' => $request->string('q')->trim()->toString(),
        ];

        $questions = Question::query()
            ->when($filters['category'], fn ($query, $value) => $query->where('category', $value))
            ->when($filters['subcategory'], fn ($query, $value) => $query->where('subcategory', $value))
            ->when($filters['difficulty'], fn ($query, $value) => $query->where('difficulty', $value))
            ->when($filters['status'], fn ($query, $value) => $query->where('status', $value))
            ->when($filters['q'], fn ($query, $value) => $query->where('question_text', 'like', "%{$value}%"))
            ->latest('id')
            ->paginate($this->perPage($request))
            ->withQueryString();

        return view('admin.questions.index', [
            'questions' => $questions,
            'filters' => $filters,
            'readyCounts' => Question::ready()->selectRaw('category, COUNT(*) as total')->groupBy('category')->pluck('total', 'category'),
        ]);
    }

    public function create(Request $request): View
    {
        $category = array_key_exists($request->string('category')->toString(), Skd::CATEGORIES) ? $request->string('category')->toString() : Skd::TWK;

        return view('admin.questions.create', [
            'question' => new Question(['category' => $category, 'difficulty' => 'sedang', 'status' => 'draft']),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        DB::transaction(function () use ($request, $data) {
            $question = Question::create([
                'category' => $data['category'],
                'subcategory' => $data['subcategory'],
                'question_text' => $data['question_text'],
                'explanation' => $data['explanation'] ?? null,
                'difficulty' => $data['difficulty'],
                'status' => $data['status'],
                'image_path' => $request->hasFile('image') ? $request->file('image')->store('question-images', 'local') : null,
                'created_by' => $request->user()->id,
            ]);

            $this->syncOptions($question, $data);
        });

        return redirect()->route('admin.questions.index', ['category' => $data['category']])->with('status', 'Soal berhasil ditambahkan.');
    }

    public function edit(Question $question): View
    {
        $question->load('options');

        return view('admin.questions.edit', [
            'question' => $question,
            'locked' => $question->isLocked(),
        ]);
    }

    public function update(Request $request, Question $question): RedirectResponse
    {
        $question->load('options');
        $data = $this->validated($request);
        $locked = $question->isLocked();

        if ($locked && $this->contentChanged($question, $data, $request)) {
            return back()->withInput()->withErrors([
                'question_text' => 'Soal ini sudah muncul di percobaan tryout peserta, sehingga subtes, pertanyaan, gambar, pilihan, kunci, dan poinnya terkunci. '
                    .'Buat soal baru untuk revisi, lalu arsipkan soal ini. Pembahasan, subkategori, kesulitan, dan status tetap bisa diubah.',
            ]);
        }

        DB::transaction(function () use ($request, $question, $data, $locked) {
            $question->fill([
                'subcategory' => $data['subcategory'],
                'explanation' => $data['explanation'] ?? null,
                'difficulty' => $data['difficulty'],
                'status' => $data['status'],
            ]);

            if (! $locked) {
                $question->fill([
                    'category' => $data['category'],
                    'question_text' => $data['question_text'],
                ]);

                if ($request->boolean('remove_image') || $request->hasFile('image')) {
                    $this->deleteImage($question);
                    $question->image_path = $request->hasFile('image') ? $request->file('image')->store('question-images', 'local') : null;
                }

                $question->options()->delete();
                $this->syncOptions($question, $data);
            }

            $question->save();
        });

        return redirect()->route('admin.questions.index', ['category' => $question->category])->with('status', 'Soal berhasil diperbarui.');
    }

    public function destroy(Question $question): RedirectResponse
    {
        if ($question->isLocked()) {
            return back()->withErrors([
                'question' => 'Soal ini sudah muncul di percobaan tryout peserta dan tidak dapat dihapus. Ubah statusnya menjadi Diarsipkan.',
            ]);
        }

        $this->deleteImage($question);
        $question->delete();

        return back()->with('status', 'Soal berhasil dihapus.');
    }

    public function export(Request $request): BinaryFileResponse
    {
        $category = array_key_exists($request->string('category')->toString(), Skd::CATEGORIES) ? $request->string('category')->toString() : null;

        return Excel::download(new QuestionsExport($category), 'bank-soal-'.now()->format('Ymd-His').'.xlsx');
    }

    public function template(): BinaryFileResponse
    {
        return Excel::download(new QuestionsTemplateExport, 'template-bank-soal-skd.xlsx');
    }

    public function import(Request $request): RedirectResponse
    {
        $request->validate([
            'file' => ['required', 'file', 'mimes:xlsx,xls', 'max:5120'],
        ]);

        $import = new QuestionsImport($request->user());
        Excel::import($import, $request->file('file'));

        if (count($import->errors) > 0) {
            return back()
                ->with('status', "{$import->imported} soal berhasil diimpor. ".count($import->errors).' baris gagal.')
                ->with('importErrors', $import->errors);
        }

        return back()->with('status', "{$import->imported} soal berhasil diimpor.");
    }

    /**
     * Struktur soal selalu divalidasi: lima pilihan; TWK/TIU tepat satu kunci; TKP setiap opsi berpoin 1–5.
     *
     * @return array{category: string, subcategory: string, question_text: string, explanation: ?string, difficulty: string, status: string, options: list<array{text: string, points?: int}>, correct_option?: ?int}
     */
    private function validated(Request $request): array
    {
        $category = $request->string('category')->toString();
        $usesPoints = Skd::usesOptionPoints($category);

        return $request->validate([
            'category' => ['required', Rule::in(array_keys(Skd::CATEGORIES))],
            'subcategory' => ['required', Rule::in(Skd::subcategoryKeys($category))],
            'question_text' => ['required', 'string', 'max:10000'],
            'image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:'.Question::MAX_IMAGE_KB],
            'explanation' => ['nullable', 'string', 'max:10000'],
            'difficulty' => ['required', Rule::in(array_keys(Question::DIFFICULTIES))],
            'status' => ['required', Rule::in(array_keys(Question::STATUSES))],
            'options' => ['required', 'array', 'size:'.Skd::OPTION_COUNT],
            'options.*.text' => ['required', 'string', 'max:2000'],
            'options.*.points' => $usesPoints
                ? ['required', 'integer', 'min:'.Skd::TKP_MIN_POINTS, 'max:'.Skd::TKP_MAX_POINTS]
                : ['nullable'],
            'correct_option' => $usesPoints
                ? ['nullable']
                : ['required', 'integer', 'min:0', 'max:'.(Skd::OPTION_COUNT - 1)],
        ], [
            'subcategory.in' => 'Pilih subkategori yang sesuai dengan subtesnya.',
            'options.size' => 'Soal SKD harus memiliki tepat 5 pilihan jawaban.',
            'options.*.text.required' => 'Semua pilihan jawaban wajib diisi.',
            'options.*.points.required' => 'Setiap pilihan TKP wajib diberi poin 1–5.',
            'options.*.points.min' => 'Poin pilihan TKP antara 1 dan 5.',
            'options.*.points.max' => 'Poin pilihan TKP antara 1 dan 5.',
            'correct_option.required' => 'Pilih satu kunci jawaban.',
            'image.max' => 'Ukuran gambar soal maksimal 2 MB.',
        ]);
    }

    /**
     * Apakah isi yang memengaruhi hasil peserta berubah: subtes, pertanyaan, gambar, pilihan, kunci, atau poin.
     *
     * @param  array<string, mixed>  $data
     */
    private function contentChanged(Question $question, array $data, Request $request): bool
    {
        $normalize = fn (?string $text) => trim(str_replace("\r\n", "\n", (string) $text));

        if ($normalize($data['question_text']) !== $normalize($question->question_text)
            || $data['category'] !== $question->category
            || $request->hasFile('image')
            || $request->boolean('remove_image')) {
            return true;
        }

        return $this->optionSignature($data) !== $question->options->values()->map(fn ($option) => [
            $normalize($option->option_text),
            (bool) $option->is_correct,
            (int) $option->points,
        ])->all();
    }

    /**
     * @param  array<string, mixed>  $data
     * @return list<array{0: string, 1: bool, 2: int}>
     */
    private function optionSignature(array $data): array
    {
        $usesPoints = Skd::usesOptionPoints($data['category']);

        return collect($data['options'])->values()->map(fn (array $option, int $i) => [
            trim(str_replace("\r\n", "\n", $option['text'])),
            ! $usesPoints && $i === (int) $data['correct_option'],
            $usesPoints ? (int) $option['points'] : 0,
        ])->all();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    private function syncOptions(Question $question, array $data): void
    {
        foreach ($this->optionSignature($data) as $i => [$text, $isCorrect, $points]) {
            $question->options()->create([
                'option_text' => $text,
                'is_correct' => $isCorrect,
                'points' => $points,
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
