<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\LearningMaterial;
use App\Models\Question;
use App\Models\Quiz;
use App\Models\Section;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Mahasiswa bergabung ke mata kuliah dengan kode pendaftaran dan hanya dapat belajar di mata kuliah yang diikuti.
 */
class CourseEnrollmentTest extends TestCase
{
    use RefreshDatabase;

    private User $mahasiswa;

    private Course $website;

    private Course $database;

    protected function setUp(): void
    {
        parent::setUp();

        $this->mahasiswa = User::factory()->mahasiswa()->create();
        $this->website = Course::factory()->create(['name' => 'Pemrograman Website', 'enrollment_code' => 'WEBK7QM2']);
        $this->database = Course::factory()->create(['name' => 'Basis Data', 'enrollment_code' => 'BDXP4H9N']);
    }

    public function test_mahasiswa_joins_a_course_with_its_enrollment_code(): void
    {
        $this->actingAs($this->mahasiswa)->get(route('belajar.index'))
            ->assertOk()
            ->assertSee('Kamu belum mengikuti mata kuliah apa pun')
            ->assertDontSee('Pemrograman Website');

        // Huruf kecil dan spasi tetap diterima.
        $this->actingAs($this->mahasiswa)->post(route('belajar.join'), ['enrollment_code' => ' webk 7qm2 '])
            ->assertRedirect(route('belajar.course', $this->website))
            ->assertSessionHas('status');

        $this->assertTrue($this->website->hasStudent($this->mahasiswa));
        $this->assertFalse($this->database->hasStudent($this->mahasiswa));

        $this->actingAs($this->mahasiswa)->get(route('belajar.index'))
            ->assertOk()
            ->assertSee('Pemrograman Website')
            ->assertDontSee('Basis Data');

        // Bergabung lagi tidak membuat pendaftaran ganda.
        $this->actingAs($this->mahasiswa)->post(route('belajar.join'), ['enrollment_code' => 'WEBK7QM2'])->assertSessionHas('status');
        $this->assertSame(1, $this->website->students()->count());
    }

    public function test_wrong_codes_and_unpublished_courses_cannot_be_joined(): void
    {
        $this->actingAs($this->mahasiswa)->post(route('belajar.join'), ['enrollment_code' => 'SALAH123'])
            ->assertSessionHasErrors('enrollment_code');

        $draft = Course::factory()->draft()->create(['enrollment_code' => 'DRAFT234']);
        $this->actingAs($this->mahasiswa)->post(route('belajar.join'), ['enrollment_code' => 'DRAFT234'])
            ->assertSessionHasErrors('enrollment_code');

        $this->assertFalse($draft->hasStudent($this->mahasiswa));
    }

    public function test_staff_cannot_join_courses_as_students(): void
    {
        $this->actingAs(User::factory()->dosen()->create())
            ->post(route('belajar.join'), ['enrollment_code' => 'WEBK7QM2'])
            ->assertForbidden();
    }

    public function test_content_of_a_course_the_student_has_not_joined_is_not_reachable(): void
    {
        $section = Section::factory()->create(['course_id' => $this->database->id, 'sort_order' => 1]);
        $material = LearningMaterial::factory()->create(['section_id' => $section->id]);
        Quiz::factory()->create(['section_id' => $section->id, 'question_count' => 1]);
        Question::factory()->withOptions()->create(['section_id' => $section->id]);

        $this->enrollIn($this->mahasiswa, $this->website);

        $this->actingAs($this->mahasiswa)->get(route('belajar.course', $this->database))->assertForbidden();
        $this->actingAs($this->mahasiswa)->get(route('belajar.show', $section))->assertForbidden();
        $this->actingAs($this->mahasiswa)->get(route('materi.show', $material))->assertForbidden();
        $this->actingAs($this->mahasiswa)->post(route('materi.selesai', $material))->assertForbidden();
        $this->actingAs($this->mahasiswa)->get(route('kuis.show', $section))->assertForbidden();
        $this->actingAs($this->mahasiswa)->post(route('kuis.start', $section))->assertSessionHas('error');

        $this->assertDatabaseCount('quiz_attempts', 0);
    }

    public function test_section_order_is_enforced_per_course(): void
    {
        $webFirst = Section::factory()->create(['course_id' => $this->website->id, 'sort_order' => 1, 'title' => 'HTML Dasar']);
        LearningMaterial::factory()->create(['section_id' => $webFirst->id]);
        $webSecond = Section::factory()->create(['course_id' => $this->website->id, 'sort_order' => 2]);
        $dbFirst = Section::factory()->create(['course_id' => $this->database->id, 'sort_order' => 1, 'title' => 'Model Relasional']);

        $this->enrollIn($this->mahasiswa, $this->website);
        $this->enrollIn($this->mahasiswa, $this->database);

        // Section pertama setiap mata kuliah terbuka walau mata kuliah lain belum selesai.
        $this->actingAs($this->mahasiswa)->get(route('belajar.show', $webFirst))->assertOk();
        $this->actingAs($this->mahasiswa)->get(route('belajar.show', $dbFirst))->assertOk();
        $this->actingAs($this->mahasiswa)->get(route('belajar.show', $webSecond))->assertForbidden();

        $this->actingAs($this->mahasiswa)->get(route('belajar.course', $this->database))
            ->assertOk()
            ->assertSee('Model Relasional')
            ->assertDontSee('HTML Dasar');
    }

    public function test_archived_or_draft_courses_hide_their_sections_from_enrolled_students(): void
    {
        $section = Section::factory()->create(['course_id' => $this->website->id, 'sort_order' => 1]);
        $this->enrollIn($this->mahasiswa, $this->website);

        $this->website->update(['status' => 'diarsipkan']);

        $this->actingAs($this->mahasiswa)->get(route('belajar.course', $this->website))->assertNotFound();
        $this->actingAs($this->mahasiswa)->get(route('belajar.show', $section))->assertForbidden();
    }
}
