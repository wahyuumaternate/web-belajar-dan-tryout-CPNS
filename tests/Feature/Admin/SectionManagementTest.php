<?php

namespace Tests\Feature\Admin;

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
 * Kelola section & materi (PRD MAT-01, MAT-02).
 */
class SectionManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_dosen_can_create_and_update_a_section(): void
    {
        $dosen = User::factory()->dosen()->create();
        $course = $this->assignLecturer($dosen);

        $this->actingAs($dosen)->post(route('admin.sections.store'), [
            'course_id' => $course->id,
            'title' => 'Website Dasar',
            'description' => 'HTML, CSS, JavaScript',
            'sort_order' => 1,
            'status' => 'dipublikasikan',
        ])->assertRedirect(route('admin.sections.show', 'website-dasar'));

        $section = Section::where('slug', 'website-dasar')->firstOrFail();
        $this->assertSame($dosen->id, $section->created_by);

        $this->actingAs($dosen)->put(route('admin.sections.update', $section), [
            'course_id' => $course->id,
            'title' => 'Website Dasar (Revisi)',
            'sort_order' => 1,
            'status' => 'draft',
        ])->assertRedirect(route('admin.sections.show', $section));

        $this->assertSame('website-dasar', $section->fresh()->slug, 'Slug tetap agar tautan tidak rusak.');
        $this->assertSame('draft', $section->fresh()->status);
    }

    public function test_section_title_is_required_and_sort_order_must_be_unique(): void
    {
        $dosen = User::factory()->dosen()->create();
        $course = $this->assignLecturer($dosen);
        Section::factory()->create(['sort_order' => 1]);

        $this->actingAs($dosen)->post(route('admin.sections.store'), ['course_id' => $course->id, 'title' => '', 'sort_order' => 1, 'status' => 'draft'])
            ->assertSessionHasErrors(['title', 'sort_order']);

        $this->assertSame(1, Section::count());
    }

    public function test_section_with_quiz_history_cannot_be_deleted_but_an_empty_one_can(): void
    {
        $admin = User::factory()->admin()->create();
        $used = Section::factory()->create();
        QuizAttempt::factory()->create(['quiz_id' => Quiz::factory()->create(['section_id' => $used->id])->id]);
        $empty = Section::factory()->create();
        LearningMaterial::factory()->create(['section_id' => $empty->id]);

        $this->actingAs($admin)->delete(route('admin.sections.destroy', $used))->assertSessionHasErrors('section');
        $this->assertModelExists($used);

        $this->actingAs($admin)->delete(route('admin.sections.destroy', $empty))->assertSessionHasNoErrors();
        $this->assertModelMissing($empty);
        $this->assertSame(0, LearningMaterial::where('section_id', $empty->id)->count());
    }

    public function test_mahasiswa_cannot_manage_sections_or_materials(): void
    {
        $mahasiswa = User::factory()->mahasiswa()->create();
        $this->enrollIn($mahasiswa);

        $this->actingAs($mahasiswa)->get(route('admin.sections.index'))->assertForbidden();
        $this->actingAs($mahasiswa)->post(route('admin.sections.store'), ['title' => 'X', 'sort_order' => 1, 'status' => 'draft'])->assertForbidden();
        $this->actingAs($mahasiswa)->get(route('admin.materi-belajar.index'))->assertForbidden();
    }

    public function test_dosen_can_add_every_material_type_to_a_section(): void
    {
        Storage::fake('local');
        $dosen = User::factory()->dosen()->create();
        $this->assignLecturer($dosen);
        $section = Section::factory()->create();
        $base = ['section_id' => $section->id, 'status' => 'dipublikasikan', 'sort_order' => 1];
        $store = fn (array $data) => $this->actingAs($dosen)->post(route('admin.materi-belajar.store'), [...$base, ...$data])->assertSessionHasNoErrors();

        $store(['title' => 'Teks', 'type' => 'artikel', 'body' => '## Halo']);
        $store(['title' => 'Modul PDF', 'type' => 'dokumen', 'file' => UploadedFile::fake()->create('modul.pdf', 500, 'application/pdf')]);
        $store(['title' => 'Slide', 'type' => 'presentasi', 'file' => UploadedFile::fake()->create('slide.pptx', 800, 'application/vnd.openxmlformats-officedocument.presentationml.presentation')]);
        $store(['title' => 'Diagram', 'type' => 'gambar', 'file' => UploadedFile::fake()->image('diagram.png')]);
        $store(['title' => 'Video YouTube', 'type' => 'video', 'video_source' => 'url', 'video_url' => 'https://youtu.be/dQw4w9WgXcQ']);
        $store(['title' => 'Video Kuliah', 'type' => 'video', 'video_source' => 'file', 'file' => UploadedFile::fake()->create('kuliah.mp4', 2000, 'video/mp4')]);
        $store(['title' => 'Tautan', 'type' => 'tautan', 'link_url' => 'https://developer.mozilla.org']);

        $this->assertSame(7, $section->materials()->count());

        foreach (['Modul PDF' => 'modul.pdf', 'Slide' => 'slide.pptx', 'Diagram' => 'diagram.png', 'Video Kuliah' => 'kuliah.mp4'] as $title => $fileName) {
            $material = LearningMaterial::where('title', $title)->firstOrFail();
            $this->assertSame($fileName, $material->file_name);
            Storage::disk('local')->assertExists($material->file_path);
        }

        $youtube = LearningMaterial::where('title', 'Video YouTube')->firstOrFail();
        $this->assertNull($youtube->file_path);
        $this->assertNull($youtube->body);
        $this->assertTrue(LearningMaterial::where('title', 'Video Kuliah')->firstOrFail()->isUploadedVideo());
    }

    public function test_each_file_type_only_accepts_its_own_formats_and_size(): void
    {
        $dosen = User::factory()->dosen()->create();
        $this->assignLecturer($dosen);
        $section = Section::factory()->create();
        $base = ['section_id' => $section->id, 'status' => 'draft', 'sort_order' => 1, 'title' => 'Materi'];
        $post = fn (array $data) => $this->actingAs($dosen)->post(route('admin.materi-belajar.store'), [...$base, ...$data]);

        $post(['type' => 'presentasi', 'file' => UploadedFile::fake()->create('modul.pdf', 100, 'application/pdf')])->assertSessionHasErrors('file');
        $post(['type' => 'presentasi', 'file' => UploadedFile::fake()->create('slide.pptx', 21000, 'application/vnd.openxmlformats-officedocument.presentationml.presentation')])->assertSessionHasErrors('file');
        $post(['type' => 'gambar', 'file' => UploadedFile::fake()->create('ikon.svg', 10, 'image/svg+xml')])->assertSessionHasErrors('file');
        $post(['type' => 'gambar', 'file' => UploadedFile::fake()->image('foto.jpg')->size(6000)])->assertSessionHasErrors('file');
        $post(['type' => 'video', 'video_source' => 'file', 'file' => UploadedFile::fake()->create('kuliah.avi', 100, 'video/x-msvideo')])->assertSessionHasErrors('file');
        $post(['type' => 'video', 'video_source' => 'file'])->assertSessionHasErrors('file');
        $post(['type' => 'video', 'video_source' => 'url'])->assertSessionHasErrors('video_url');
        $post(['type' => 'video'])->assertSessionHasErrors('video_source');
        $post(['type' => 'gambar'])->assertSessionHasErrors('file');
        $post(['type' => 'artikel', 'body' => 'x', 'file' => UploadedFile::fake()->create('modul.pdf', 10, 'application/pdf')])->assertSessionHasErrors('file');

        $this->assertSame(0, LearningMaterial::count());
    }

    public function test_switching_an_uploaded_video_to_a_link_removes_the_old_file(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('learning-materials/kuliah.mp4', 'video');
        $dosen = User::factory()->dosen()->create();
        $this->assignLecturer($dosen);
        $material = LearningMaterial::factory()->uploadedVideo()->create();

        $this->actingAs($dosen)->put(route('admin.materi-belajar.update', $material), [
            'section_id' => $material->section_id,
            'title' => $material->title,
            'type' => 'video',
            'video_source' => 'url',
            'video_url' => 'https://youtu.be/dQw4w9WgXcQ',
            'status' => 'dipublikasikan',
            'sort_order' => 1,
        ])->assertSessionHasNoErrors();

        $material->refresh();
        $this->assertNull($material->file_path);
        $this->assertSame('https://youtu.be/dQw4w9WgXcQ', $material->video_url);
        Storage::disk('local')->assertMissing('learning-materials/kuliah.mp4');
    }

    public function test_changing_to_another_file_type_requires_a_new_file(): void
    {
        $dosen = User::factory()->dosen()->create();
        $this->assignLecturer($dosen);
        $material = LearningMaterial::factory()->document()->create();

        $this->actingAs($dosen)->put(route('admin.materi-belajar.update', $material), [
            'section_id' => $material->section_id,
            'title' => $material->title,
            'type' => 'presentasi',
            'status' => 'dipublikasikan',
            'sort_order' => 1,
        ])->assertSessionHasErrors('file');

        $this->assertSame('dokumen', $material->fresh()->type);
    }

    public function test_material_validation_rejects_bad_urls_and_oversized_or_wrong_files(): void
    {
        $dosen = User::factory()->dosen()->create();
        $this->assignLecturer($dosen);
        $section = Section::factory()->create();
        $base = ['section_id' => $section->id, 'status' => 'draft', 'sort_order' => 1, 'title' => 'Materi'];

        $this->actingAs($dosen)->post(route('admin.materi-belajar.store'), $base + ['type' => 'tautan', 'link_url' => 'http://tidak-aman.test'])->assertSessionHasErrors('link_url');
        $this->actingAs($dosen)->post(route('admin.materi-belajar.store'), $base + ['type' => 'dokumen', 'file' => UploadedFile::fake()->create('modul.pdf', 11000, 'application/pdf')])->assertSessionHasErrors('file');
        $this->actingAs($dosen)->post(route('admin.materi-belajar.store'), $base + ['type' => 'dokumen', 'file' => UploadedFile::fake()->create('virus.exe', 10)])->assertSessionHasErrors('file');
        $this->actingAs($dosen)->post(route('admin.materi-belajar.store'), [...$base, 'type' => 'artikel', 'section_id' => 9999, 'body' => 'x'])->assertSessionHasErrors('section_id');

        $this->assertSame(0, LearningMaterial::count());
    }

    public function test_admin_material_list_can_be_filtered_by_section(): void
    {
        $admin = User::factory()->admin()->create();
        $first = Section::factory()->create(['sort_order' => 1]);
        $second = Section::factory()->create(['sort_order' => 2]);
        LearningMaterial::factory()->create(['section_id' => $first->id, 'title' => 'Materi Satu']);
        LearningMaterial::factory()->create(['section_id' => $second->id, 'title' => 'Materi Dua']);

        $this->actingAs($admin)->get(route('admin.sections.show', ['section' => $second, 'tab' => 'materi']))
            ->assertOk()
            ->assertSee('Materi Dua')
            ->assertDontSee('Materi Satu');
    }
}
