<?php

namespace App\Http\Controllers;

use App\Models\LearningMaterial;
use App\Services\LearningProgressService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\HeaderUtils;

/**
 * Belajar materi dan menandai selesai (PRD MAT-04, MAT-05).
 */
class LearningMaterialController extends Controller
{
    public function __construct(private LearningProgressService $progress) {}

    public function show(Request $request, LearningMaterial $material): View
    {
        $this->authorizeView($request, $material);

        $material->load('section');

        $siblings = LearningMaterial::published()
            ->where('section_id', $material->section_id)
            ->ordered()
            ->get(['id', 'title', 'slug', 'sort_order']);

        $position = $siblings->search(fn (LearningMaterial $item) => $item->id === $material->id);

        return view('materi.show', [
            'material' => $material,
            'previous' => $position !== false && $position > 0 ? $siblings[$position - 1] : null,
            'next' => $position !== false ? $siblings->get($position + 1) : null,
            'position' => $position !== false ? $position + 1 : null,
            'total' => $siblings->count(),
            'completed' => $request->user()->completedMaterials()->whereKey($material->id)->exists(),
            'progress' => $this->progress->forSection($request->user(), $material->section),
            'embedUrl' => $material->type === 'video' && ! $material->hasFile() ? $material->videoEmbedUrl() : null,
        ]);
    }

    /**
     * Sajikan berkas materi dari disk privat. PDF, gambar, dan video ditampilkan di peramban
     * (video mendukung permintaan Range agar bisa dipercepat/dimundurkan); presentasi diunduh.
     */
    public function file(Request $request, LearningMaterial $material): BinaryFileResponse
    {
        $this->authorizeView($request, $material);

        $disk = Storage::disk('local');

        abort_unless(
            LearningMaterial::usesFile($material->type) && $material->hasFile() && $disk->exists($material->file_path),
            404,
        );

        $path = $disk->path($material->file_path);
        $name = $material->file_name ?: basename($material->file_path);
        $headers = [
            'Content-Type' => $disk->mimeType($material->file_path) ?: 'application/octet-stream',
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, max-age=3600',
        ];

        if ($material->type === 'presentasi') {
            return response()->download($path, $name, $headers);
        }

        return response()->file($path, $headers + [
            'Content-Disposition' => HeaderUtils::makeDisposition(HeaderUtils::DISPOSITION_INLINE, $name, Str::ascii($name)),
        ]);
    }

    public function complete(Request $request, LearningMaterial $material): RedirectResponse
    {
        $this->authorizeView($request, $material);

        abort_unless($material->isPublished(), 404);

        $user = $request->user();

        if (! $user->completedMaterials()->whereKey($material->id)->exists()) {
            $user->completedMaterials()->attach($material->id, ['completed_at' => now()]);
        }

        return back()->with('status', 'Materi ditandai selesai.');
    }

    public function uncomplete(Request $request, LearningMaterial $material): RedirectResponse
    {
        $request->user()->completedMaterials()->detach($material->id);

        return back()->with('status', 'Tanda selesai dibatalkan.');
    }

    /**
     * Mahasiswa hanya boleh membuka materi dipublikasikan di section dipublikasikan yang sudah terbuka.
     * Pengelola materi boleh melihat semua materi (pratinjau).
     */
    private function authorizeView(Request $request, LearningMaterial $material): void
    {
        $user = $request->user();

        if ($user->can('kelola-materi')) {
            return;
        }

        abort_unless($material->isPublished() && $material->section?->isPublished(), 404);

        if ($user->isMahasiswa()) {
            $progress = $this->progress->forSection($user, $material->section);

            abort_unless($progress?->isUnlocked, 403, 'Section materi ini masih terkunci.');
        }
    }
}
