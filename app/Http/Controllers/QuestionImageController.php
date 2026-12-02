<?php

namespace App\Http\Controllers;

use App\Models\Question;
use App\Models\QuizAttemptAnswer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Gambar soal disimpan di disk privat; hanya super admin dan peserta yang mendapat soal tersebut di percobaan
 * yang waktunya sudah dimulai yang boleh melihat (isi soal tidak dikirim sebelum waktu berjalan).
 */
class QuestionImageController extends Controller
{
    public function __invoke(Request $request, Question $question): StreamedResponse
    {
        $user = $request->user();

        $allowed = $user->isSuperAdmin()
            || QuizAttemptAnswer::where('question_id', $question->id)
                ->whereHas('attempt', fn ($attempt) => $attempt->where('user_id', $user->id)->whereNotNull('started_at'))
                ->exists();

        abort_unless($allowed, 403);
        abort_unless($question->image_path && Storage::disk('local')->exists($question->image_path), 404);

        return Storage::disk('local')->response($question->image_path, null, [
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, max-age=3600',
        ]);
    }
}
