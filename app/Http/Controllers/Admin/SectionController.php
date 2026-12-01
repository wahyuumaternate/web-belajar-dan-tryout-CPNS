<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Course;
use App\Models\Question;
use App\Models\Section;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/**
 * Kelola section pembelajaran per mata kuliah (PRD MAT-01). Dosen hanya mengelola section mata kuliah yang ia ampu.
 */
class SectionController extends Controller
{
    /** Tab di halaman kelola section. */
    private const TABS = ['materi', 'soal', 'kuis'];

    /** Izin yang dibutuhkan untuk tiap tab. */
    private const TAB_PERMISSIONS = ['materi' => 'kelola-materi', 'soal' => 'kelola-bank-soal', 'kuis' => 'kelola-kuis'];

    /**
     * Daftar section kini ada di halaman mata kuliah; alamat lama dialihkan agar tautan tetap berfungsi.
     */
    public function index(Request $request): RedirectResponse
    {
        $course = Course::managedBy($request->user())->find($request->integer('course'));

        return $course
            ? redirect()->route('admin.courses.show', $course)
            : redirect()->route('admin.courses.index');
    }

    /**
     * Halaman kelola satu section: materi, bank soal (hanya soal section ini, berhalaman), dan kuis.
     */
    public function show(Request $request, Section $section): View
    {
        Gate::authorize('kelola-section', $section);

        $user = $request->user();
        $allowedTabs = array_values(array_filter(self::TABS, fn (string $tab) => $user->can(self::TAB_PERMISSIONS[$tab])));
        abort_if($allowedTabs === [], 403);
        $tab = in_array($request->query('tab'), $allowedTabs, true) ? $request->query('tab') : $allowedTabs[0];
        $section->load(['course:id,code,name,slug', 'quiz']);

        $search = $request->string('q')->trim()->toString();
        $difficulty = $request->string('difficulty')->toString();
        $status = $request->string('status')->toString();

        return view('admin.sections.show', [
            'section' => $section,
            'tab' => $tab,
            'counts' => [
                'materi' => $section->materials()->count(),
                'materi_terbit' => $section->publishedMaterials()->count(),
                'soal' => $section->questions()->count(),
                'soal_siap' => $section->readyQuestionCount(),
            ],
            'materials' => $tab === 'materi' ? $section->materials()->get() : collect(),
            'questions' => $tab === 'soal' && $user->can('kelola-bank-soal')
                ? $section->questions()
                    ->withCount('options')
                    ->when(array_key_exists($difficulty, Question::DIFFICULTIES), fn ($query) => $query->where('difficulty', $difficulty))
                    ->when(array_key_exists($status, Question::STATUSES), fn ($query) => $query->where('status', $status))
                    ->when($search, fn ($query) => $query->where(fn ($query) => $query
                        ->where('question_text', 'like', "%{$search}%")
                        ->orWhere('topic', 'like', "%{$search}%")))
                    ->latest('id')
                    ->paginate($this->perPage($request))
                    ->withQueryString()
                : null,
            'finishedAttempts' => $tab === 'kuis' && $section->quiz ? $section->quiz->attempts()->finished()->count() : 0,
            'search' => $search,
            'difficulty' => $difficulty,
            'status' => $status,
        ]);
    }

    public function create(Request $request): View
    {
        $courses = $this->managedCourses($request->user());
        $courseId = $courses->contains('id', $request->integer('course')) ? $request->integer('course') : $courses->first()?->id;

        return view('admin.sections.create', [
            'courses' => $courses,
            'section' => new Section([
                'course_id' => $courseId,
                'status' => 'draft',
                'sort_order' => (int) Section::where('course_id', $courseId)->max('sort_order') + 1,
            ]),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $this->validated($request);

        $section = Section::create([
            ...$data,
            'slug' => $this->uniqueSlug($data['title']),
            'created_by' => $request->user()->id,
        ]);

        return redirect()->route('admin.sections.show', $section)->with('status', 'Section berhasil ditambahkan. Lanjutkan dengan menambah materi.');
    }

    public function edit(Request $request, Section $section): View
    {
        Gate::authorize('kelola-section', $section);

        return view('admin.sections.edit', [
            'section' => $section,
            'courses' => $this->managedCourses($request->user()),
        ]);
    }

    public function update(Request $request, Section $section): RedirectResponse
    {
        Gate::authorize('kelola-section', $section);

        // Slug tetap agar tautan section yang sudah dibagikan tidak rusak.
        $section->update($this->validated($request, $section));

        return redirect()->route('admin.sections.show', $section)->with('status', 'Section berhasil diperbarui.');
    }

    public function destroy(Section $section): RedirectResponse
    {
        Gate::authorize('kelola-section', $section);

        if ($section->hasQuizAttempts()) {
            return back()->withErrors([
                'section' => 'Section ini sudah memiliki riwayat kuis mahasiswa sehingga tidak dapat dihapus. Ubah statusnya menjadi Diarsipkan.',
            ]);
        }

        $section->delete();

        return back()->with('status', 'Section berhasil dihapus beserta materi, soal, dan kuisnya.');
    }

    /**
     * @return Collection<int, Course>
     */
    private function managedCourses(User $user): Collection
    {
        return Course::managedBy($user)->orderBy('name')->get(['id', 'code', 'name', 'slug']);
    }

    /**
     * Section hanya boleh ditempatkan di mata kuliah yang dikelola pengguna; nomor urut unik per mata kuliah.
     *
     * @return array{course_id: int, title: string, description: ?string, sort_order: int, status: string}
     */
    private function validated(Request $request, ?Section $section = null): array
    {
        return $request->validate([
            'course_id' => ['required', 'integer', Rule::in($this->managedCourses($request->user())->pluck('id')->all())],
            'title' => ['required', 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:2000'],
            'sort_order' => [
                'required', 'integer', 'min:1', 'max:9999',
                Rule::unique(Section::class)->where('course_id', $request->integer('course_id'))->ignore($section?->id),
            ],
            'status' => ['required', Rule::in(array_keys(Section::STATUSES))],
        ], [
            'course_id.in' => 'Pilih mata kuliah yang kamu ampu.',
            'sort_order.unique' => 'Nomor urut ini sudah dipakai section lain di mata kuliah ini.',
        ], ['course_id' => 'mata kuliah']);
    }

    private function uniqueSlug(string $title): string
    {
        $base = Str::limit(Str::slug($title), 80, '') ?: 'section';
        $slug = $base;
        $suffix = 2;

        while (Section::where('slug', $slug)->exists()) {
            $slug = "{$base}-{$suffix}";
            $suffix++;
        }

        return $slug;
    }
}
