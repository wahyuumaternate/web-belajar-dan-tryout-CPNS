<?php

namespace App\Http\Controllers;

use App\Models\Course;
use App\Services\LearningProgressService;
use App\Support\SectionProgress;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

/**
 * Mata kuliah bagi pembelajar: daftar mata kuliah yang diikuti, bergabung dengan kode pendaftaran, dan daftar
 * section sebuah mata kuliah.
 */
class CourseController extends Controller
{
    public function __construct(private LearningProgressService $progress) {}

    public function index(Request $request): View
    {
        $user = $request->user();

        $courses = match (true) {
            $user->isMahasiswa() => $user->enrolledCourses()->published()->orderBy('name')->get(),
            $user->can('kelola-materi') => Course::managedBy($user)->orderBy('name')->get(),
            default => Course::published()->orderBy('name')->get(),
        };

        $progressByCourse = $this->progress->forUser($user)->groupBy(fn (SectionProgress $item) => $item->section->course_id);

        return view('belajar.index', [
            'courses' => $courses,
            'summaries' => $courses->mapWithKeys(fn (Course $course) => [
                $course->id => $this->progress->summarize($progressByCourse->get($course->id, collect())),
            ]),
        ]);
    }

    public function show(Request $request, Course $course): View
    {
        $user = $request->user();

        if ($user->isMahasiswa()) {
            abort_unless($course->isPublished(), 404);
            abort_unless($course->hasStudent($user), 403, 'Kamu belum terdaftar di mata kuliah ini. Gabung dengan kode pendaftaran dari dosen pengampu.');
        } else {
            abort_unless($course->isPublished() || $user->can('kelola-mata-kuliah', $course), 404);
        }

        $progress = $this->progress->forCourse($user, $course);

        return view('belajar.course', [
            'course' => $course,
            'progress' => $progress,
            'summary' => $this->progress->summarize($progress),
        ]);
    }

    /**
     * Gabung ke mata kuliah dengan kode pendaftaran dari dosen pengampu.
     */
    public function join(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'enrollment_code' => ['required', 'string', 'max:20'],
        ], [], ['enrollment_code' => 'kode pendaftaran']);

        $code = Str::upper(preg_replace('/\s+/', '', $data['enrollment_code']));
        $course = Course::published()->where('enrollment_code', $code)->first();

        if (! $course) {
            return back()->withInput()->withErrors([
                'enrollment_code' => 'Kode pendaftaran tidak ditemukan atau mata kuliahnya belum dibuka. Periksa kembali kode dari dosen pengampu.',
            ]);
        }

        if ($course->hasStudent($request->user())) {
            return redirect()->route('belajar.course', $course)->with('status', "Kamu sudah terdaftar di {$course->name}.");
        }

        $course->enroll($request->user());

        return redirect()->route('belajar.course', $course)->with('status', "Berhasil bergabung dengan mata kuliah {$course->name}.");
    }
}
