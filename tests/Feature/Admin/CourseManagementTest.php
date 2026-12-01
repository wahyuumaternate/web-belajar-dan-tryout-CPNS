<?php

namespace Tests\Feature\Admin;

use App\Models\Course;
use App\Models\LearningMaterial;
use App\Models\Question;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\Section;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Admin mengelola mata kuliah dan dosen pengampu; dosen hanya mengelola isi mata kuliah yang ia ampu.
 */
class CourseManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $dosen;

    private Course $own;

    private Course $foreign;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->admin()->create();
        $this->dosen = User::factory()->dosen()->create();
        $this->own = Course::factory()->create(['name' => 'Pemrograman Website']);
        $this->foreign = Course::factory()->create(['name' => 'Basis Data']);
        $this->assignLecturer($this->dosen, $this->own);
    }

    public function test_admin_creates_a_course_with_lecturers_and_a_generated_enrollment_code(): void
    {
        $response = $this->actingAs($this->admin)->post(route('admin.courses.store'), [
            'code' => 'if301',
            'name' => 'Rekayasa Perangkat Lunak',
            'status' => 'dipublikasikan',
            'lecturers' => [$this->dosen->id],
        ]);

        $course = Course::where('code', 'IF301')->firstOrFail();
        $response->assertRedirect(route('admin.courses.edit', $course));

        $this->assertMatchesRegularExpression('/^[A-Z2-9]{'.Course::ENROLLMENT_CODE_LENGTH.'}$/', $course->enrollment_code);
        $this->assertTrue($course->hasLecturer($this->dosen));

        $this->actingAs($this->admin)->post(route('admin.courses.store'), [
            'code' => 'IF301', 'name' => 'Duplikat', 'status' => 'draft', 'lecturers' => [$this->admin->id],
        ])->assertSessionHasErrors(['code', 'lecturers.0']);
    }

    public function test_dosen_cannot_create_or_delete_courses_or_change_lecturers(): void
    {
        $this->actingAs($this->dosen)->get(route('admin.courses.create'))->assertForbidden();
        $this->actingAs($this->dosen)->post(route('admin.courses.store'), ['code' => 'X1', 'name' => 'X', 'status' => 'draft'])->assertForbidden();
        $this->actingAs($this->dosen)->delete(route('admin.courses.destroy', $this->own))->assertForbidden();

        $other = User::factory()->dosen()->create();
        $this->actingAs($this->dosen)->put(route('admin.courses.update', $this->own), [
            'code' => $this->own->code, 'name' => 'Nama Baru', 'status' => 'dipublikasikan', 'lecturers' => [$other->id],
        ])->assertRedirect();

        $this->assertSame('Nama Baru', $this->own->fresh()->name);
        $this->assertFalse($this->own->hasLecturer($other), 'Dosen tidak dapat mengubah daftar pengampu.');
        $this->assertTrue($this->own->hasLecturer($this->dosen));
    }

    public function test_dosen_only_sees_and_edits_the_courses_they_teach(): void
    {
        $this->actingAs($this->dosen)->get(route('admin.courses.index'))
            ->assertOk()
            ->assertSee('Pemrograman Website')
            ->assertDontSee('Basis Data');

        $this->actingAs($this->dosen)->get(route('admin.courses.edit', $this->own))->assertOk()->assertSee($this->own->enrollment_code);
        $this->actingAs($this->dosen)->get(route('admin.courses.edit', $this->foreign))->assertForbidden();
        $this->actingAs($this->dosen)->post(route('admin.courses.regenerate-code', $this->foreign))->assertForbidden();
    }

    public function test_every_enrollment_code_has_a_copy_button(): void
    {
        foreach (['admin.courses.index', 'admin.courses.show', 'admin.courses.edit', 'admin.courses.students'] as $route) {
            $url = $route === 'admin.courses.index' ? route($route) : route($route, $this->own);

            $this->actingAs($this->dosen)->get($url)
                ->assertOk()
                ->assertSee('Salin')
                ->assertSee($this->own->enrollment_code)
                ->assertSee('navigator.clipboard.writeText', false);
        }
    }

    public function test_destructive_actions_use_the_custom_confirm_dialog_instead_of_browser_dialogs(): void
    {
        $student = User::factory()->mahasiswa()->create(['name' => "Nur'aini O'Brien"]);
        $this->enrollIn($student, $this->own);
        $section = Section::factory()->create(['course_id' => $this->own->id]);

        $pages = [
            route('admin.courses.index'),
            route('admin.courses.edit', $this->own),
            route('admin.courses.students', $this->own),
            route('admin.sections.show', $section),
        ];

        foreach ($pages as $url) {
            $this->actingAs($this->admin)->get($url)
                ->assertOk()
                ->assertSee('x-data="confirmDialog"', false)
                ->assertSee('data-confirm=', false)
                ->assertDontSee('return confirm(', false);
        }

        // Nama bertanda kutip aman karena teks dikirim lewat atribut, bukan string JavaScript.
        $this->actingAs($this->admin)->get(route('admin.courses.students', $this->own))
            ->assertSee('data-confirm="Nur&#039;aini O&#039;Brien akan dikeluarkan', false);
    }

    public function test_flash_messages_appear_once_and_internal_status_codes_are_never_shown(): void
    {
        $response = $this->actingAs($this->dosen)->from(route('admin.courses.edit', $this->own))->followingRedirects()->post(route('admin.courses.regenerate-code', $this->own));

        $this->assertSame(1, substr_count($response->getContent(), 'Kode pendaftaran baru dibuat.'));

        $this->actingAs($this->dosen)->withSession(['status' => 'profile-updated'])->get(route('admin.courses.index'))
            ->assertOk()
            ->assertDontSee('profile-updated');
    }

    public function test_course_list_links_to_sections_and_participants(): void
    {
        $this->actingAs($this->dosen)->get(route('admin.courses.index'))
            ->assertOk()
            ->assertSee(route('admin.courses.show', $this->own), false)
            ->assertSee(route('admin.courses.students', $this->own), false);
    }

    public function test_participants_have_their_own_searchable_page(): void
    {
        $rina = User::factory()->mahasiswa()->create(['name' => 'Rina Peserta', 'nim' => '2301010001']);
        $budi = User::factory()->mahasiswa()->create(['name' => 'Budi Peserta']);
        $this->enrollIn($rina, $this->own);
        $this->enrollIn($budi, $this->own);
        $this->enrollIn(User::factory()->mahasiswa()->create(['name' => 'Peserta Kelas Lain']), $this->foreign);

        $this->actingAs($this->dosen)->get(route('admin.courses.students', $this->own))
            ->assertOk()
            ->assertSee('Rina Peserta')
            ->assertSee('Budi Peserta')
            ->assertDontSee('Peserta Kelas Lain')
            ->assertDontSee('Keluarkan');

        $this->actingAs($this->dosen)->get(route('admin.courses.students', ['course' => $this->own, 'q' => '2301010001']))
            ->assertSee('Rina Peserta')
            ->assertDontSee('Budi Peserta');

        $this->actingAs($this->admin)->get(route('admin.courses.students', $this->own))->assertSee('Keluarkan');
        $this->actingAs($this->dosen)->get(route('admin.courses.students', $this->foreign))->assertForbidden();

        // Halaman pengaturan tidak lagi memuat daftar peserta.
        $this->actingAs($this->dosen)->get(route('admin.courses.edit', $this->own))
            ->assertOk()
            ->assertDontSee('Rina Peserta')
            ->assertSee(route('admin.courses.students', $this->own), false);
    }

    public function test_regenerating_the_code_invalidates_the_old_one_but_keeps_enrolled_students(): void
    {
        $student = User::factory()->mahasiswa()->create();
        $this->enrollIn($student, $this->own);
        $oldCode = $this->own->enrollment_code;

        $this->actingAs($this->dosen)->post(route('admin.courses.regenerate-code', $this->own))->assertRedirect();

        $this->assertNotSame($oldCode, $this->own->fresh()->enrollment_code);
        $this->assertTrue($this->own->hasStudent($student));

        $this->actingAs(User::factory()->mahasiswa()->create())
            ->post(route('belajar.join'), ['enrollment_code' => $oldCode])
            ->assertSessionHasErrors('enrollment_code');
    }

    public function test_only_admin_removes_students_and_their_history_is_kept(): void
    {
        $student = User::factory()->mahasiswa()->create();
        $this->enrollIn($student, $this->own);
        $attempt = QuizAttempt::factory()->create(['user_id' => $student->id]);

        $this->actingAs($this->dosen)->delete(route('admin.courses.remove-student', [$this->own, $student]))->assertForbidden();
        $this->actingAs($this->admin)->delete(route('admin.courses.remove-student', [$this->own, $student]))->assertRedirect();

        $this->assertFalse($this->own->hasStudent($student));
        $this->assertModelExists($attempt);
    }

    public function test_courses_with_sections_cannot_be_deleted(): void
    {
        Section::factory()->create(['course_id' => $this->own->id]);

        $this->actingAs($this->admin)->delete(route('admin.courses.destroy', $this->own))->assertSessionHasErrors('course');
        $this->actingAs($this->admin)->delete(route('admin.courses.destroy', $this->foreign))->assertRedirect(route('admin.courses.index'));

        $this->assertModelExists($this->own);
        $this->assertModelMissing($this->foreign);
    }

    public function test_dosen_cannot_manage_content_of_a_course_they_do_not_teach(): void
    {
        Storage::fake('local');
        $section = Section::factory()->create(['course_id' => $this->foreign->id, 'title' => 'Section Orang Lain']);
        $material = LearningMaterial::factory()->create(['section_id' => $section->id, 'title' => 'Materi Orang Lain']);
        $question = Question::factory()->withOptions()->create([
            'section_id' => $section->id,
            'question_text' => 'Soal orang lain?',
            'image_path' => UploadedFile::fake()->image('soal.png')->store('question-images', 'local'),
        ]);
        Quiz::factory()->create(['section_id' => $section->id]);

        $this->actingAs($this->dosen)->get(route('admin.courses.index'))->assertOk()->assertDontSee('Basis Data');
        $this->actingAs($this->dosen)->get(route('admin.courses.show', $this->foreign))->assertForbidden();
        foreach (['materi', 'soal', 'kuis'] as $tab) {
            $this->actingAs($this->dosen)->get(route('admin.sections.show', ['section' => $section, 'tab' => $tab]))->assertForbidden();
        }

        // Alamat daftar global lama tidak lagi menampilkan isi mata kuliah lain.
        $this->actingAs($this->dosen)->get(route('admin.questions.index', ['section' => $section->id]))->assertRedirect(route('admin.courses.index'));
        $this->actingAs($this->dosen)->get(route('admin.materi-belajar.index', ['section' => $section->id]))->assertRedirect(route('admin.courses.index'));

        $this->actingAs($this->dosen)->get(route('admin.sections.edit', $section))->assertForbidden();
        $this->actingAs($this->dosen)->delete(route('admin.sections.destroy', $section))->assertForbidden();
        $this->actingAs($this->dosen)->get(route('admin.materi-belajar.edit', $material))->assertForbidden();
        $this->actingAs($this->dosen)->delete(route('admin.materi-belajar.destroy', $material))->assertForbidden();
        $this->actingAs($this->dosen)->get(route('admin.questions.edit', $question))->assertForbidden();
        $this->actingAs($this->dosen)->delete(route('admin.questions.destroy', $question))->assertForbidden();
        $this->actingAs($this->dosen)->get(route('admin.quizzes.edit', $section))->assertForbidden();
        $this->actingAs($this->dosen)->get(route('soal.gambar', $question))->assertForbidden();

        // Tidak dapat menaruh konten baru di mata kuliah lain lewat request manual.
        $this->actingAs($this->dosen)->post(route('admin.sections.store'), [
            'course_id' => $this->foreign->id, 'title' => 'Sisipan', 'sort_order' => 9, 'status' => 'draft',
        ])->assertSessionHasErrors('course_id');
        $this->actingAs($this->dosen)->post(route('admin.materi-belajar.store'), [
            'section_id' => $section->id, 'title' => 'Sisipan', 'type' => 'artikel', 'body' => 'x', 'status' => 'draft', 'sort_order' => 1,
        ])->assertSessionHasErrors('section_id');

        $this->assertModelExists($section);
        $this->assertModelExists($material);
        $this->assertModelExists($question);
        $this->assertDatabaseMissing('sections', ['title' => 'Sisipan']);
    }

    public function test_sort_order_is_unique_per_course_only(): void
    {
        Section::factory()->create(['course_id' => $this->foreign->id, 'sort_order' => 1]);

        $this->actingAs($this->dosen)->post(route('admin.sections.store'), [
            'course_id' => $this->own->id, 'title' => 'Pengenalan Web', 'sort_order' => 1, 'status' => 'draft',
        ])->assertSessionHasNoErrors();

        $this->actingAs($this->dosen)->post(route('admin.sections.store'), [
            'course_id' => $this->own->id, 'title' => 'Duplikat', 'sort_order' => 1, 'status' => 'draft',
        ])->assertSessionHasErrors('sort_order');
    }

    public function test_monitoring_is_limited_to_students_and_results_of_taught_courses(): void
    {
        $ownSection = Section::factory()->create(['course_id' => $this->own->id]);
        $foreignSection = Section::factory()->create(['course_id' => $this->foreign->id]);
        $ownQuiz = Quiz::factory()->create(['section_id' => $ownSection->id]);
        $foreignQuiz = Quiz::factory()->create(['section_id' => $foreignSection->id]);

        $ownStudent = User::factory()->mahasiswa()->create(['name' => 'Mahasiswa Kelasku']);
        $foreignStudent = User::factory()->mahasiswa()->create(['name' => 'Mahasiswa Kelas Lain']);
        $this->enrollIn($ownStudent, $this->own);
        $this->enrollIn($foreignStudent, $this->foreign);

        $ownAttempt = QuizAttempt::factory()->create(['quiz_id' => $ownQuiz->id, 'user_id' => $ownStudent->id]);
        $foreignAttempt = QuizAttempt::factory()->create(['quiz_id' => $foreignQuiz->id, 'user_id' => $foreignStudent->id]);

        $this->actingAs($this->dosen)->get(route('admin.courses.students', $this->own))
            ->assertOk()
            ->assertSee('Mahasiswa Kelasku')
            ->assertDontSee('Mahasiswa Kelas Lain');
        $this->actingAs($this->dosen)->get(route('admin.courses.students', $this->foreign))->assertForbidden();

        $this->actingAs($this->dosen)->get(route('admin.monitoring.student', $ownStudent))->assertOk();
        $this->actingAs($this->dosen)->get(route('admin.monitoring.student', $foreignStudent))->assertForbidden();
        $this->actingAs($this->dosen)->get(route('admin.monitoring.section', $foreignSection))->assertForbidden();
        $this->actingAs($this->dosen)->get(route('kuis.result', $ownAttempt))->assertOk();
        $this->actingAs($this->dosen)->get(route('kuis.result', $foreignAttempt))->assertForbidden();

        // Admin tetap melihat semuanya.
        $this->actingAs($this->admin)->get(route('admin.courses.students', $this->foreign))->assertSee('Mahasiswa Kelas Lain');
        $this->actingAs($this->admin)->get(route('kuis.result', $foreignAttempt))->assertOk();
    }
}
