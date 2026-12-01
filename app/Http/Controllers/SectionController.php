<?php

namespace App\Http\Controllers;

use App\Models\Section;
use App\Services\LearningProgressService;
use App\Support\SectionProgress;
use Illuminate\Http\Request;
use Illuminate\View\View;

/**
 * Isi section bagi pembelajar (PRD MAT-03). Daftar section ada di halaman mata kuliah (CourseController).
 */
class SectionController extends Controller
{
    public function __construct(private LearningProgressService $progress) {}

    public function show(Request $request, Section $section): View
    {
        $user = $request->user();

        abort_unless($section->isPublished() || $user->can('kelola-materi'), 404);

        $progress = $this->progress->forSection($user, $section);

        if ($user->isMahasiswa() && ! $progress?->isUnlocked) {
            abort(403, 'Section ini masih terkunci. Selesaikan section sebelumnya terlebih dahulu.');
        }

        $section->load('course');

        $materials = $user->can('kelola-materi')
            ? $section->materials()->where('status', '!=', 'diarsipkan')->get()
            : $section->publishedMaterials()->get();

        return view('belajar.show', [
            'section' => $section,
            'materials' => $materials,
            'progress' => $progress ?? $this->previewProgress($section, $materials->count()),
        ]);
    }

    /**
     * Pratinjau section yang belum dipublikasikan bagi pengelola materi.
     */
    private function previewProgress(Section $section, int $materialCount): SectionProgress
    {
        $quiz = $section->quiz;

        return new SectionProgress($section, $materialCount, [], $quiz, null, false, 0, true);
    }
}
