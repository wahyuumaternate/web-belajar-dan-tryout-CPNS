<?php

namespace Tests\Feature;

use App\Models\LearningMaterial;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\Section;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Alur belajar section → materi (PRD MAT-03 s.d. MAT-05, §8.2 aturan bisnis).
 */
class LearningFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_are_redirected_to_login_from_every_page(): void
    {
        $section = Section::factory()->create();
        $material = LearningMaterial::factory()->create(['section_id' => $section->id]);

        $this->get('/')->assertRedirect('/dashboard');

        foreach ([route('dashboard'), route('belajar.index'), route('belajar.show', $section), route('materi.show', $material), route('materi.berkas', $material)] as $url) {
            $this->get($url)->assertRedirect(route('login'));
        }
    }

    public function test_only_published_sections_are_listed_in_order(): void
    {
        $mahasiswa = User::factory()->mahasiswa()->create();
        $this->enrollIn($mahasiswa);
        Section::factory()->create(['title' => 'Section Kedua', 'sort_order' => 2]);
        Section::factory()->create(['title' => 'Section Pertama', 'sort_order' => 1]);
        Section::factory()->draft()->create(['title' => 'Section Draft', 'sort_order' => 3]);
        Section::factory()->archived()->create(['title' => 'Section Arsip', 'sort_order' => 4]);

        $this->actingAs($mahasiswa)->get(route('belajar.course', $this->defaultCourse()))
            ->assertOk()
            ->assertSeeInOrder(['Section Pertama', 'Section Kedua'])
            ->assertDontSee('Section Draft')
            ->assertDontSee('Section Arsip');
    }

    public function test_empty_state_is_shown_when_no_section_is_published(): void
    {
        $mahasiswa = User::factory()->mahasiswa()->create();

        $this->actingAs($mahasiswa)
            ->get(route('belajar.index'))
            ->assertOk()
            ->assertSee('Kamu belum mengikuti mata kuliah apa pun');

        $course = $this->enrollIn($mahasiswa);

        $this->actingAs($mahasiswa)
            ->get(route('belajar.course', $course))
            ->assertOk()
            ->assertSee('Belum ada section yang dipublikasikan');
    }

    public function test_next_section_unlocks_only_after_previous_section_materials_are_done_and_quiz_is_passed(): void
    {
        $mahasiswa = User::factory()->mahasiswa()->create();
        $this->enrollIn($mahasiswa);
        $first = Section::factory()->create(['sort_order' => 1]);
        $second = Section::factory()->create(['sort_order' => 2]);
        $material = LearningMaterial::factory()->create(['section_id' => $first->id]);
        $quiz = Quiz::factory()->create(['section_id' => $first->id]);
        $secondMaterial = LearningMaterial::factory()->create(['section_id' => $second->id]);

        $this->actingAs($mahasiswa)->get(route('belajar.show', $first))->assertOk();
        $this->actingAs($mahasiswa)->get(route('belajar.show', $second))->assertForbidden();
        $this->actingAs($mahasiswa)->get(route('materi.show', $secondMaterial))->assertForbidden();

        $mahasiswa->completedMaterials()->attach($material->id, ['completed_at' => now()]);
        $this->actingAs($mahasiswa)->get(route('belajar.show', $second))->assertForbidden();

        QuizAttempt::factory()->failed(40)->create(['quiz_id' => $quiz->id, 'user_id' => $mahasiswa->id]);
        $this->actingAs($mahasiswa)->get(route('belajar.show', $second))->assertForbidden();

        QuizAttempt::factory()->passed(80)->create(['quiz_id' => $quiz->id, 'user_id' => $mahasiswa->id, 'attempt_number' => 2]);
        $this->actingAs($mahasiswa)->get(route('belajar.show', $second))->assertOk();
        $this->actingAs($mahasiswa)->get(route('materi.show', $secondMaterial))->assertOk();
    }

    public function test_section_without_a_published_quiz_is_complete_once_all_materials_are_done(): void
    {
        $mahasiswa = User::factory()->mahasiswa()->create();
        $this->enrollIn($mahasiswa);
        $first = Section::factory()->create(['sort_order' => 1]);
        $second = Section::factory()->create(['sort_order' => 2]);
        $material = LearningMaterial::factory()->create(['section_id' => $first->id]);
        Quiz::factory()->draft()->create(['section_id' => $first->id]);

        $this->actingAs($mahasiswa)->get(route('belajar.show', $second))->assertForbidden();

        $mahasiswa->completedMaterials()->attach($material->id, ['completed_at' => now()]);

        $this->actingAs($mahasiswa)->get(route('belajar.show', $second))->assertOk();
    }

    public function test_staff_preview_every_section_without_locks(): void
    {
        Section::factory()->create(['sort_order' => 1]);
        $second = Section::factory()->create(['sort_order' => 2]);
        LearningMaterial::factory()->create(['section_id' => $second->id, 'title' => 'Materi Kedua']);

        foreach ([User::factory()->dosen()->create(), User::factory()->kaprodi()->create()] as $staff) {
            $this->actingAs($staff)->get(route('belajar.show', $second))->assertOk()->assertSee('Materi Kedua');
        }
    }

    public function test_section_page_lists_published_materials_in_order_and_hides_drafts(): void
    {
        $mahasiswa = User::factory()->mahasiswa()->create();
        $this->enrollIn($mahasiswa);
        $section = Section::factory()->create(['sort_order' => 1]);
        LearningMaterial::factory()->create(['section_id' => $section->id, 'title' => 'Dasar CSS', 'sort_order' => 2]);
        LearningMaterial::factory()->create(['section_id' => $section->id, 'title' => 'Pengenalan HTML', 'sort_order' => 1]);
        LearningMaterial::factory()->draft()->create(['section_id' => $section->id, 'title' => 'Materi Draft', 'sort_order' => 3]);

        $this->actingAs($mahasiswa)->get(route('belajar.show', $section))
            ->assertOk()
            ->assertSeeInOrder(['Pengenalan HTML', 'Dasar CSS'])
            ->assertDontSee('Materi Draft');
    }

    public function test_mahasiswa_can_mark_a_material_complete_and_undo_it(): void
    {
        $mahasiswa = User::factory()->mahasiswa()->create();
        $this->enrollIn($mahasiswa);
        $material = LearningMaterial::factory()->create(['section_id' => Section::factory()->create(['sort_order' => 1])->id]);

        $this->actingAs($mahasiswa)->post(route('materi.selesai', $material))->assertRedirect();
        $this->actingAs($mahasiswa)->post(route('materi.selesai', $material))->assertRedirect();

        $this->assertSame(1, $mahasiswa->completedMaterials()->count());

        $this->actingAs($mahasiswa)->delete(route('materi.batal-selesai', $material))->assertRedirect();

        $this->assertSame(0, $mahasiswa->completedMaterials()->count());
    }

    public function test_draft_or_locked_materials_cannot_be_opened_or_completed_by_mahasiswa(): void
    {
        $mahasiswa = User::factory()->mahasiswa()->create();
        $this->enrollIn($mahasiswa);
        $first = Section::factory()->create(['sort_order' => 1]);
        LearningMaterial::factory()->create(['section_id' => $first->id]);
        $draft = LearningMaterial::factory()->draft()->create(['section_id' => $first->id]);
        $locked = LearningMaterial::factory()->create(['section_id' => Section::factory()->create(['sort_order' => 2])->id]);

        $this->actingAs($mahasiswa)->get(route('materi.show', $draft))->assertNotFound();
        $this->actingAs($mahasiswa)->post(route('materi.selesai', $draft))->assertNotFound();
        $this->actingAs($mahasiswa)->post(route('materi.selesai', $locked))->assertForbidden();

        $this->assertSame(0, $mahasiswa->completedMaterials()->count());
    }

    public function test_staff_cannot_mark_materials_complete(): void
    {
        $material = LearningMaterial::factory()->create();

        $this->actingAs(User::factory()->dosen()->create())->post(route('materi.selesai', $material))->assertForbidden();
    }

    public function test_material_page_shows_progress_position_and_navigation(): void
    {
        $mahasiswa = User::factory()->mahasiswa()->create();
        $this->enrollIn($mahasiswa);
        $section = Section::factory()->create(['sort_order' => 1]);
        $first = LearningMaterial::factory()->create(['section_id' => $section->id, 'title' => 'Pengenalan HTML', 'sort_order' => 1]);
        $second = LearningMaterial::factory()->create(['section_id' => $section->id, 'title' => 'Dasar CSS', 'sort_order' => 2]);

        $response = $this->actingAs($mahasiswa)->get(route('materi.show', $second));

        $response->assertOk()->assertSee('Materi 2 dari 2')->assertSee(route('materi.show', $first), false);
        $this->assertNull($response->viewData('next'));
        $this->assertTrue($response->viewData('previous')->is($first));
    }

    public function test_archived_materials_do_not_count_toward_progress_or_block_the_quiz(): void
    {
        $mahasiswa = User::factory()->mahasiswa()->create();
        $this->enrollIn($mahasiswa);
        $section = Section::factory()->create(['sort_order' => 1]);
        $material = LearningMaterial::factory()->create(['section_id' => $section->id]);
        LearningMaterial::factory()->archived()->create(['section_id' => $section->id]);
        Quiz::factory()->create(['section_id' => $section->id]);

        $mahasiswa->completedMaterials()->attach($material->id, ['completed_at' => now()]);

        $progress = $this->actingAs($mahasiswa)->get(route('belajar.course', $this->defaultCourse()))->viewData('progress')->first();

        $this->assertSame(1, $progress->totalMaterials);
        $this->assertTrue($progress->isQuizUnlocked());
        $this->assertSame('kuis-terbuka', $progress->status());
        $this->assertSame(50, $progress->percent());
    }

    public function test_pdf_materials_are_served_from_private_storage_to_signed_in_users_only(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('learning-materials/modul.pdf', '%PDF-1.4 demo');

        $material = LearningMaterial::factory()->document()->create(['section_id' => Section::factory()->create(['sort_order' => 1])->id]);

        $this->get(route('materi.berkas', $material))->assertRedirect(route('login'));

        $mahasiswa = User::factory()->mahasiswa()->create();
        $this->enrollIn($mahasiswa);

        $this->actingAs($mahasiswa)
            ->get(route('materi.berkas', $material))
            ->assertOk()
            ->assertHeader('content-type', 'application/pdf');
    }

    public function test_every_uploaded_material_type_is_served_privately_in_the_right_way(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('learning-materials/slide.pptx', "PK\x03\x04 slide");
        $png = UploadedFile::fake()->image('diagram.png');
        Storage::disk('local')->put('learning-materials/diagram.png', file_get_contents($png->getPathname()));
        Storage::disk('local')->put('learning-materials/kuliah.mp4', str_repeat('0', 2048));

        $mahasiswa = User::factory()->mahasiswa()->create();

        $this->enrollIn($mahasiswa);
        $section = Section::factory()->create(['sort_order' => 1]);
        $presentation = LearningMaterial::factory()->presentation()->create(['section_id' => $section->id]);
        $image = LearningMaterial::factory()->image()->create(['section_id' => $section->id]);
        $video = LearningMaterial::factory()->uploadedVideo()->create(['section_id' => $section->id]);

        foreach ([$presentation, $image, $video] as $material) {
            $this->get(route('materi.berkas', $material))->assertRedirect(route('login'));
        }

        $this->actingAs($mahasiswa)->get(route('materi.berkas', $presentation))
            ->assertOk()
            ->assertDownload('slide.pptx');

        $this->actingAs($mahasiswa)->get(route('materi.berkas', $image))
            ->assertOk()
            ->assertHeader('content-type', 'image/png')
            ->assertHeader('x-content-type-options', 'nosniff');

        $response = $this->actingAs($mahasiswa)->get(route('materi.berkas', $video), ['Range' => 'bytes=0-99']);
        $response->assertStatus(206);
        $this->assertStringStartsWith('inline', $response->headers->get('content-disposition'));

        $this->actingAs($mahasiswa)->get(route('materi.show', $presentation))->assertSee('Unduh presentasi');
        $this->actingAs($mahasiswa)->get(route('materi.show', $image))->assertSee('<img src="'.route('materi.berkas', $image).'"', false);
        $this->actingAs($mahasiswa)->get(route('materi.show', $video))->assertSee('<video', false)->assertDontSee('youtube-nocookie');
    }

    public function test_text_materials_have_no_downloadable_file(): void
    {
        $material = LearningMaterial::factory()->create(['section_id' => Section::factory()->create(['sort_order' => 1])->id]);

        $mahasiswa = User::factory()->mahasiswa()->create();
        $this->enrollIn($mahasiswa);

        $this->actingAs($mahasiswa)->get(route('materi.berkas', $material))->assertNotFound();
    }

    public function test_video_and_link_materials_render_safely(): void
    {
        $mahasiswa = User::factory()->mahasiswa()->create();
        $this->enrollIn($mahasiswa);
        $section = Section::factory()->create(['sort_order' => 1]);
        $video = LearningMaterial::factory()->video()->create(['section_id' => $section->id]);
        $link = LearningMaterial::factory()->link()->create(['section_id' => $section->id]);

        $this->actingAs($mahasiswa)->get(route('materi.show', $video))
            ->assertSee('youtube-nocookie.com/embed/dQw4w9WgXcQ', false)
            ->assertSee('allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture; web-share; fullscreen"', false)
            ->assertSee('allow-popups-to-escape-sandbox', false)
            ->assertSee('Buka di YouTube');
        $this->actingAs($mahasiswa)->get(route('materi.show', $link))->assertSee('rel="noopener noreferrer"', false)->assertSee($link->link_url, false);
    }
}
