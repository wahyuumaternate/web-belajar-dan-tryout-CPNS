<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Question;
use App\Models\Quiz;
use App\Support\Skd;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Kelola tryout CAT (PRD TRY-01, TRY-02): format baku SKD atau tryout mini per subtes, soal acak atau tetap.
 */
class QuizController extends Controller
{
    public function index(): View
    {
        return view('admin.quizzes.index', [
            'quizzes' => Quiz::withCount([
                'attempts as finished_count' => fn ($query) => $query->where('status', 'selesai'),
                'questions',
            ])->latest('id')->paginate(20),
        ]);
    }

    public function create(): View
    {
        return view('admin.quizzes.create', [
            'quiz' => new Quiz([
                'type' => 'skd',
                'twk_count' => Skd::STANDARD_COMPOSITION[Skd::TWK],
                'tiu_count' => Skd::STANDARD_COMPOSITION[Skd::TIU],
                'tkp_count' => Skd::STANDARD_COMPOSITION[Skd::TKP],
                'question_mode' => 'acak',
                'duration_minutes' => Skd::STANDARD_DURATION_MINUTES,
                'show_discussion' => true,
                'status' => 'draft',
            ]),
            'readyCounts' => $this->readyCounts(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        if ($error = $this->publishError(new Quiz($data), $data['status'])) {
            return back()->withInput()->withErrors(['status' => $error]);
        }

        $quiz = Quiz::create([
            ...$data,
            'slug' => $this->uniqueSlug($data['title']),
            'created_by' => $request->user()->id,
        ]);

        return $quiz->usesFixedQuestions()
            ? redirect()->route('admin.quizzes.questions', $quiz)->with('status', 'Tryout dibuat. Pilih soal tetapnya.')
            : redirect()->route('admin.quizzes.index')->with('status', "Tryout \"{$quiz->title}\" berhasil dibuat.");
    }

    public function edit(Quiz $quiz): View
    {
        return view('admin.quizzes.edit', [
            'quiz' => $quiz,
            'readyCounts' => $this->readyCounts(),
            'hasAttempts' => $quiz->attempts()->exists(),
        ]);
    }

    public function update(Request $request, Quiz $quiz): RedirectResponse
    {
        $data = $this->validated($request);

        // Komposisi tidak boleh berubah setelah ada percobaan, agar peringkat antarpeserta tetap sebanding.
        if ($quiz->attempts()->exists()) {
            foreach (['type', 'twk_count', 'tiu_count', 'tkp_count', 'question_mode'] as $field) {
                $data[$field] = $quiz->{$field};
            }
        }

        $candidate = (clone $quiz)->fill($data);

        if ($error = $this->publishError($candidate, $data['status'])) {
            return back()->withInput()->withErrors(['status' => $error]);
        }

        $quiz->update($data);

        return redirect()->route('admin.quizzes.index')->with('status', "Tryout \"{$quiz->title}\" berhasil diperbarui.");
    }

    public function destroy(Quiz $quiz): RedirectResponse
    {
        if ($quiz->attempts()->exists()) {
            return back()->withErrors(['quiz' => 'Tryout yang sudah dikerjakan peserta tidak dapat dihapus. Ubah statusnya menjadi Nonaktif.']);
        }

        $quiz->delete();

        return back()->with('status', 'Tryout berhasil dihapus.');
    }

    /**
     * Pilih soal tetap untuk tryout bermode "tetap".
     */
    public function questions(Request $request, Quiz $quiz): View
    {
        abort_unless($quiz->usesFixedQuestions(), 404);

        $composition = $quiz->composition();
        $category = array_key_exists($request->string('category')->toString(), $composition)
            ? $request->string('category')->toString()
            : array_key_first($composition);

        return view('admin.quizzes.questions', [
            'quiz' => $quiz,
            'category' => $category,
            'composition' => $composition,
            'selectedIds' => $quiz->questions()->pluck('questions.id')->all(),
            'selectedCounts' => $quiz->questions()->selectRaw('category, COUNT(*) as total')->groupBy('category')->pluck('total', 'category'),
            'questions' => Question::ready()->where('category', $category)->orderBy('subcategory')->orderBy('id')->get(),
            'locked' => $quiz->attempts()->exists(),
        ]);
    }

    public function updateQuestions(Request $request, Quiz $quiz): RedirectResponse
    {
        abort_unless($quiz->usesFixedQuestions(), 404);

        if ($quiz->attempts()->exists()) {
            return back()->withErrors(['questions' => 'Soal tryout tidak dapat diubah setelah dikerjakan peserta.']);
        }

        $category = $request->validate(['category' => ['required', Rule::in(array_keys($quiz->composition()))]])['category'];
        $limit = $quiz->composition()[$category];

        $data = $request->validate([
            'questions' => ['nullable', 'array', 'max:'.$limit],
            'questions.*' => ['integer', Rule::exists('questions', 'id')->where('category', $category)->where('status', 'siap')],
        ], [
            'questions.max' => 'Soal '.Skd::categoryLabel($category)." maksimal {$limit}.",
        ]);

        $keep = $quiz->questions()->where('category', '!=', $category)->pluck('questions.id')->all();
        $ids = array_values(array_unique([...$keep, ...array_map('intval', $data['questions'] ?? [])]));

        $quiz->questions()->sync(collect($ids)->mapWithKeys(fn (int $id, int $i) => [$id => ['sort_order' => $i]])->all());

        return redirect()->route('admin.quizzes.questions', ['quiz' => $quiz, 'category' => $category])
            ->with('status', 'Pilihan soal '.Skd::categoryLabel($category).' disimpan.');
    }

    /**
     * @return array<string, int>
     */
    private function readyCounts(): array
    {
        return Question::ready()->selectRaw('category, COUNT(*) as total')->groupBy('category')->pluck('total', 'category')->map(fn ($total) => (int) $total)->all();
    }

    /**
     * Tryout hanya boleh dipublikasikan bila soal tiap subtes mencukupi komposisinya.
     */
    private function publishError(Quiz $quiz, string $status): ?string
    {
        if ($status !== 'dipublikasikan') {
            return null;
        }

        if ($quiz->questionCount() === 0) {
            return 'Tryout harus memuat minimal satu soal.';
        }

        $available = $quiz->usesFixedQuestions() && $quiz->exists
            ? $quiz->questions()->selectRaw('category, COUNT(*) as total')->groupBy('category')->pluck('total', 'category')->all()
            : ($quiz->usesFixedQuestions() ? [] : $this->readyCounts());

        foreach ($quiz->composition() as $category => $count) {
            $have = (int) ($available[$category] ?? 0);

            if ($have < $count) {
                $source = $quiz->usesFixedQuestions() ? 'soal tetap terpilih' : 'soal Siap di bank soal';

                return 'Tryout belum dapat dipublikasikan: '.$source.' '.Skd::categoryLabel($category)." baru {$have}, dibutuhkan {$count}.";
            }
        }

        return null;
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:2000'],
            'type' => ['required', Rule::in(array_keys(Quiz::TYPES))],
            'mini_category' => ['nullable', 'required_if:type,mini', Rule::in(array_keys(Skd::CATEGORIES))],
            'mini_count' => ['nullable', 'required_if:type,mini', 'integer', 'min:1', 'max:100'],
            'twk_count' => ['nullable', 'required_if:type,skd', 'integer', 'min:0', 'max:100'],
            'tiu_count' => ['nullable', 'required_if:type,skd', 'integer', 'min:0', 'max:100'],
            'tkp_count' => ['nullable', 'required_if:type,skd', 'integer', 'min:0', 'max:100'],
            'question_mode' => ['required', Rule::in(array_keys(Quiz::QUESTION_MODES))],
            'duration_minutes' => ['required', 'integer', 'min:1', 'max:300'],
            'show_discussion' => ['nullable', 'boolean'],
            'status' => ['required', Rule::in(array_keys(Quiz::STATUSES))],
        ]);

        if ($data['type'] === 'mini') {
            foreach (array_keys(Skd::CATEGORIES) as $category) {
                $data["{$category}_count"] = $category === $data['mini_category'] ? (int) $data['mini_count'] : 0;
            }
        } else {
            foreach (array_keys(Skd::CATEGORIES) as $category) {
                $data["{$category}_count"] = (int) ($data["{$category}_count"] ?? 0);
            }
        }

        unset($data['mini_category'], $data['mini_count']);
        $data['show_discussion'] = $request->boolean('show_discussion');

        return $data;
    }

    private function uniqueSlug(string $title): string
    {
        $base = Str::limit(Str::slug($title), 80, '') ?: 'tryout';
        $slug = $base;
        $suffix = 2;

        while (Quiz::where('slug', $slug)->exists()) {
            $slug = "{$base}-{$suffix}";
            $suffix++;
        }

        return $slug;
    }
}
