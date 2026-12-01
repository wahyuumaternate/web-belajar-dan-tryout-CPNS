<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Quiz;
use App\Models\Section;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Konfigurasi kuis akhir section (PRD QUIZ-01). Setiap section memiliki satu kuis.
 */
class QuizController extends Controller
{
    /**
     * Kuis kini dikelola dari halaman section; alamat lama dialihkan ke daftar mata kuliah.
     */
    public function index(): RedirectResponse
    {
        return redirect()->route('admin.courses.index');
    }

    public function edit(Section $section): View
    {
        Gate::authorize('kelola-section', $section);

        $quiz = $section->quiz ?? new Quiz([
            'title' => 'Kuis '.$section->title,
            'question_count' => 10,
            'duration_minutes' => 20,
            'passing_score' => Quiz::DEFAULT_PASSING_SCORE,
            'max_attempts' => null,
            'show_discussion' => true,
            'status' => 'draft',
        ]);

        return view('admin.quizzes.edit', [
            'section' => $section,
            'quiz' => $quiz,
            'readyQuestions' => $section->readyQuestionCount(),
        ]);
    }

    public function update(Request $request, Section $section): RedirectResponse
    {
        Gate::authorize('kelola-section', $section);

        $data = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:2000'],
            'question_count' => ['required', 'integer', 'min:1', 'max:200'],
            'duration_minutes' => ['required', 'integer', 'min:1', 'max:600'],
            'passing_score' => ['required', 'integer', 'min:0', 'max:100'],
            'max_attempts' => ['nullable', 'integer', 'min:1', 'max:100'],
            'show_discussion' => ['nullable', 'boolean'],
            'status' => ['required', Rule::in(array_keys(Quiz::STATUSES))],
        ]);

        $readyQuestions = $section->readyQuestionCount();

        if ($data['status'] === 'dipublikasikan' && $readyQuestions < $data['question_count']) {
            return back()->withInput()->withErrors([
                'question_count' => "Kuis belum dapat dipublikasikan: soal berstatus Siap di bank soal section ini baru {$readyQuestions}, "
                    ."sedangkan kuis meminta {$data['question_count']} soal.",
            ]);
        }

        $data['show_discussion'] = $request->boolean('show_discussion');

        $quiz = $section->quiz;

        if ($quiz) {
            $quiz->update($data);
        } else {
            $section->quiz()->create([...$data, 'created_by' => $request->user()->id]);
        }

        return redirect()->route('admin.sections.show', ['section' => $section, 'tab' => 'kuis'])->with('status', "Kuis section \"{$section->title}\" berhasil disimpan.");
    }
}
