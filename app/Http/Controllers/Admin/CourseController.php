<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\User;
use App\Services\LearningProgressService;
use App\Services\LearningStatisticsService;
use App\Support\AppPermissions;
use App\Support\SectionProgress;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Kelola mata kuliah. Admin membuat/menghapus mata kuliah, mengatur dosen pengampu, dan mengeluarkan mahasiswa;
 * dosen pengampu mengubah detail mata kuliahnya dan membagikan/memperbarui kode pendaftaran.
 */
class CourseController extends Controller
{
    public function index(Request $request): View
    {
        $search = $request->string('q')->trim()->toString();

        $courses = Course::managedBy($request->user())
            ->withCount(['sections', 'students'])
            ->with('lecturers:id,name')
            ->when($search, fn ($query) => $query->where(fn ($query) => $query
                ->where('name', 'like', "%{$search}%")
                ->orWhere('code', 'like', "%{$search}%")))
            ->orderBy('name')
            ->paginate($this->perPage($request))
            ->withQueryString();

        $managed = Course::managedBy($request->user());

        return view('admin.courses.index', [
            'courses' => $courses,
            'search' => $search,
            'totals' => [
                'courses' => (clone $managed)->count(),
                'published' => (clone $managed)->published()->count(),
                'students' => DB::table('course_user')
                    ->where('role', Course::ROLE_STUDENT)
                    ->whereIn('course_id', (clone $managed)->select('courses.id'))
                    ->distinct()
                    ->count('user_id'),
            ],
        ]);
    }

    /**
     * Halaman kelola mata kuliah: daftar section beserta jumlah materi, soal, dan status kuisnya.
     */
    public function show(Course $course): View
    {
        Gate::authorize('kelola-mata-kuliah', $course);

        $sections = $course->sections()
            ->withCount([
                'materials',
                'materials as published_materials_count' => fn ($query) => $query->where('status', 'dipublikasikan'),
                'questions',
                'questions as ready_questions_count' => fn ($query) => $query->where('status', 'siap'),
            ])
            ->with('quiz:id,section_id,status,question_count')
            ->get();

        return view('admin.courses.show', [
            'course' => $course->loadCount('students')->load('lecturers:id,name'),
            'sections' => $sections,
        ]);
    }

    public function create(): View
    {
        Gate::authorize('atur-mata-kuliah');

        return view('admin.courses.create', [
            'course' => new Course(['status' => 'draft']),
            'lecturerOptions' => $this->lecturerOptions(),
            'selectedLecturers' => [],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('atur-mata-kuliah');

        $data = $this->validated($request);

        $course = DB::transaction(function () use ($data, $request) {
            $course = Course::create([
                ...collect($data)->except('lecturers')->all(),
                'slug' => Course::uniqueSlug($data['name']),
                'enrollment_code' => Course::generateEnrollmentCode(),
                'created_by' => $request->user()->id,
            ]);

            $course->syncLecturers($data['lecturers'] ?? []);

            return $course;
        });

        return redirect()->route('admin.courses.edit', $course)->with('status', 'Mata kuliah berhasil ditambahkan. Bagikan kode pendaftarannya kepada mahasiswa.');
    }

    public function edit(Course $course): View
    {
        Gate::authorize('kelola-mata-kuliah', $course);

        return view('admin.courses.edit', [
            'course' => $course,
            'lecturerOptions' => $this->lecturerOptions(),
            'selectedLecturers' => $course->lecturers()->pluck('users.id')->all(),
        ]);
    }

    /**
     * Peserta satu mata kuliah beserta progres belajarnya di mata kuliah ini dan rekap kuis per section
     * (pemantauan progres, PRD PROG-03). Progres hanya tampil bagi pengguna dengan izin pantau-progres.
     */
    public function students(Request $request, Course $course, LearningProgressService $progress, LearningStatisticsService $statistics): View
    {
        Gate::authorize('kelola-mata-kuliah', $course);

        $user = $request->user();
        $search = $request->string('q')->trim()->toString();
        $canMonitor = $user->can('pantau-progres');

        $students = $course->students()
            ->when($search, fn ($query) => $query->where(fn ($query) => $query
                ->where('users.name', 'like', "%{$search}%")
                ->orWhere('users.nim', 'like', "%{$search}%")
                ->orWhere('users.email', 'like', "%{$search}%")))
            ->orderBy('users.name')
            ->paginate($this->perPage($request), ['users.id', 'users.name', 'users.nim', 'users.email'])
            ->withQueryString();

        $summaries = $canMonitor
            ? $progress->forUsers($students->getCollection()->pluck('id'))->map(fn (Collection $items) => $progress->summarize(
                $items->filter(fn (SectionProgress $item) => $item->section->course_id === $course->id)->values()
            ))
            : collect();

        return view('admin.courses.students', [
            'course' => $course,
            'search' => $search,
            'students' => $students,
            'summaries' => $summaries,
            'canMonitor' => $canMonitor,
            'sectionRecap' => $canMonitor
                ? $statistics->sectionRecap($user)->filter(fn (array $row) => $row['section']->course_id === $course->id)->values()
                : collect(),
            'canManageMembers' => $user->can('atur-mata-kuliah'),
        ]);
    }

    public function update(Request $request, Course $course): RedirectResponse
    {
        Gate::authorize('kelola-mata-kuliah', $course);

        $data = $this->validated($request, $course);

        DB::transaction(function () use ($course, $data, $request) {
            // Slug tetap agar tautan mata kuliah yang sudah dibagikan tidak rusak.
            $course->update(collect($data)->except('lecturers')->all());

            if ($request->user()->can('atur-mata-kuliah')) {
                $course->syncLecturers($data['lecturers'] ?? []);
            }
        });

        return redirect()->route('admin.courses.edit', $course)->with('status', 'Mata kuliah berhasil diperbarui.');
    }

    public function destroy(Course $course): RedirectResponse
    {
        Gate::authorize('atur-mata-kuliah');

        if ($course->sections()->exists()) {
            return back()->withErrors([
                'course' => 'Mata kuliah ini masih memiliki section. Hapus section-nya terlebih dahulu, atau ubah status mata kuliah menjadi Diarsipkan.',
            ]);
        }

        $course->delete();

        return redirect()->route('admin.courses.index')->with('status', 'Mata kuliah berhasil dihapus.');
    }

    /**
     * Buat kode pendaftaran baru (mis. kode lama tersebar ke luar kelas). Kode lama langsung tidak berlaku;
     * mahasiswa yang sudah terdaftar tidak terpengaruh.
     */
    public function regenerateCode(Course $course): RedirectResponse
    {
        Gate::authorize('kelola-mata-kuliah', $course);

        $course->update(['enrollment_code' => Course::generateEnrollmentCode()]);

        return back()->with('status', 'Kode pendaftaran baru dibuat. Kode lama tidak berlaku lagi.');
    }

    /**
     * Keluarkan mahasiswa dari mata kuliah (hanya admin). Riwayat materi dan nilai kuisnya tetap tersimpan dan
     * kembali terlihat bila ia bergabung lagi.
     */
    public function removeStudent(Course $course, User $user): RedirectResponse
    {
        Gate::authorize('atur-mata-kuliah');

        $course->students()->detach($user->id);

        return back()->with('status', "{$user->name} dikeluarkan dari mata kuliah ini.");
    }

    /**
     * @return Collection<int, User>
     */
    private function lecturerOptions(): Collection
    {
        return User::role(AppPermissions::ROLE_DOSEN)->orderBy('name')->get(['id', 'name', 'email']);
    }

    /**
     * @return array{code: string, name: string, description: ?string, status: string, lecturers?: list<int>}
     */
    private function validated(Request $request, ?Course $course = null): array
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:20', 'regex:/^[A-Za-z0-9\-]+$/', Rule::unique(Course::class)->ignore($course?->id)],
            'name' => ['required', 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:2000'],
            'status' => ['required', Rule::in(array_keys(Course::STATUSES))],
            'lecturers' => ['nullable', 'array'],
            'lecturers.*' => ['integer', Rule::in($this->lecturerOptions()->pluck('id')->all())],
        ], [
            'code.unique' => 'Kode mata kuliah ini sudah dipakai.',
            'code.regex' => 'Kode mata kuliah hanya boleh berisi huruf, angka, dan tanda hubung.',
            'lecturers.*.in' => 'Dosen pengampu harus pengguna dengan role Dosen.',
        ], ['code' => 'kode mata kuliah', 'name' => 'nama mata kuliah', 'lecturers' => 'dosen pengampu']);

        $data['code'] = strtoupper($data['code']);
        $data['lecturers'] = array_map('intval', $data['lecturers'] ?? []);

        return $data;
    }
}
