<?php

namespace App\Http\Controllers;

use App\Models\Announcement;
use Illuminate\View\View;

/**
 * Berita & pengumuman jadwal CPNS bagi peserta (PRD KONTEN-02).
 */
class AnnouncementController extends Controller
{
    public function index(): View
    {
        return view('berita.index', [
            'announcements' => Announcement::published()
                ->latest('published_at')
                ->paginate(10),
        ]);
    }

    public function show(Announcement $announcement): View
    {
        abort_unless($announcement->isPublished(), 404);

        $related = Announcement::published()
            ->whereKeyNot($announcement->getKey())
            ->latest('published_at')
            ->limit(5)
            ->get();

        return view('berita.show', [
            'announcement' => $announcement,
            'related' => $related,
            'readingMinutes' => max(1, (int) ceil(str_word_count(strip_tags($announcement->bodyHtml())) / 200)),
            'previous' => Announcement::published()->where('published_at', '<', $announcement->published_at)->latest('published_at')->first(),
            'next' => Announcement::published()->where('published_at', '>', $announcement->published_at)->oldest('published_at')->first(),
        ]);
    }
}
