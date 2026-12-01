<?php

namespace Tests\Feature\Admin;

use App\Exports\QuestionsExport;
use App\Models\Course;
use App\Models\LearningMaterial;
use App\Models\Question;
use App\Models\Quiz;
use App\Models\Section;
use App\Models\User;
use App\Services\QuizAttemptService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

/**
 * Bank soal per section (PRD BANK-01 s.d. BANK-05).
 */
class QuestionBankTest extends TestCase
{
    use RefreshDatabase;

    private User $dosen;

    private Section $section;

    protected function setUp(): void
    {
        parent::setUp();

        $this->dosen = User::factory()->dosen()->create();

        $this->assignLecturer($this->dosen);
        $this->section = Section::factory()->create(['title' => 'Website Dasar']);
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return [
            'section_id' => $this->section->id,
            'question_text' => 'Tag HTML untuk tautan adalah?',
            'explanation' => 'Tag <a>.',
            'topic' => 'HTML',
            'difficulty' => 'mudah',
            'status' => 'siap',
            'options' => [['text' => '<a>'], ['text' => '<link>'], ['text' => '<href>']],
            'correct_option' => 0,
            ...$overrides,
        ];
    }

    public function test_dosen_can_create_a_question_with_exactly_one_key(): void
    {
        $this->actingAs($this->dosen)->post(route('admin.questions.store'), $this->payload(['correct_option' => 1]))->assertSessionHasNoErrors();

        $question = Question::firstOrFail();
        $this->assertSame($this->section->id, $question->section_id);
        $this->assertSame('HTML', $question->topic);
        $this->assertSame(3, $question->options()->count());
        $this->assertSame(['<link>'], $question->options()->where('is_correct', true)->pluck('option_text')->all());
    }

    public function test_question_structure_is_validated(): void
    {
        $this->actingAs($this->dosen)->post(route('admin.questions.store'), $this->payload(['options' => [['text' => 'Hanya satu']]]))
            ->assertSessionHasErrors('options');

        $this->actingAs($this->dosen)->post(route('admin.questions.store'), $this->payload([
            'options' => array_fill(0, 6, ['text' => 'Pilihan']),
        ]))->assertSessionHasErrors('options');

        $this->actingAs($this->dosen)->post(route('admin.questions.store'), $this->payload(['correct_option' => 5]))
            ->assertSessionHasErrors('correct_option');

        $this->actingAs($this->dosen)->post(route('admin.questions.store'), $this->payload(['question_text' => '', 'section_id' => 9999]))
            ->assertSessionHasErrors(['question_text', 'section_id']);

        $this->assertSame(0, Question::count());
    }

    public function test_question_images_are_stored_privately_and_limited_to_2mb(): void
    {
        Storage::fake('local');

        $this->actingAs($this->dosen)->post(route('admin.questions.store'), $this->payload(['image' => UploadedFile::fake()->image('besar.png')->size(3000)]))
            ->assertSessionHasErrors('image');

        $this->actingAs($this->dosen)->post(route('admin.questions.store'), $this->payload(['image' => UploadedFile::fake()->image('diagram.png')]))
            ->assertSessionHasNoErrors();

        $question = Question::firstOrFail();
        Storage::disk('local')->assertExists($question->image_path);

        $this->actingAs($this->dosen)->get(route('soal.gambar', $question))->assertOk();
        $this->actingAs(User::factory()->mahasiswa()->create())->get(route('soal.gambar', $question))->assertForbidden();
    }

    public function test_question_list_filters_can_be_combined(): void
    {
        $other = Section::factory()->create();
        Question::factory()->withOptions()->create(['section_id' => $this->section->id, 'question_text' => 'Soal HTML mudah', 'difficulty' => 'mudah']);
        Question::factory()->withOptions()->create(['section_id' => $this->section->id, 'question_text' => 'Soal HTML sulit', 'difficulty' => 'sulit']);
        Question::factory()->draft()->withOptions()->create(['section_id' => $this->section->id, 'question_text' => 'Soal draft mudah', 'difficulty' => 'mudah']);
        Question::factory()->withOptions()->create(['section_id' => $other->id, 'question_text' => 'Soal section lain', 'difficulty' => 'mudah']);

        // Bank soal ada di halaman section: hanya soal section itu yang dimuat.
        $this->actingAs($this->dosen)->get(route('admin.sections.show', [
            'section' => $this->section, 'tab' => 'soal', 'difficulty' => 'mudah', 'status' => 'siap', 'q' => 'HTML',
        ]))
            ->assertOk()
            ->assertSee('Soal HTML mudah')
            ->assertDontSee('Soal HTML sulit')
            ->assertDontSee('Soal draft mudah')
            ->assertDontSee('Soal section lain');

        $this->actingAs($this->dosen)->get(route('admin.sections.show', ['section' => $this->section, 'tab' => 'soal']))
            ->assertSee('Soal draft mudah')
            ->assertDontSee('Soal section lain');

        $this->actingAs($this->dosen)->get(route('admin.sections.show', ['section' => $this->section, 'tab' => 'soal', 'q' => 'tidak-ada-yang-cocok']))
            ->assertSee('Tidak ada soal yang cocok dengan filter.');

        $this->actingAs($this->dosen)->get(route('admin.questions.index', ['section' => $this->section->id]))
            ->assertRedirect(route('admin.sections.show', ['section' => $this->section, 'tab' => 'soal']));
    }

    public function test_used_questions_cannot_be_deleted_or_rekeyed_but_can_be_archived(): void
    {
        $question = $this->questionUsedInAnAttempt();
        $options = $question->options->map(fn ($option) => ['text' => $option->option_text])->all();

        $this->actingAs($this->dosen)->delete(route('admin.questions.destroy', $question))->assertSessionHasErrors('question');
        $this->assertModelExists($question);

        $this->actingAs($this->dosen)->put(route('admin.questions.update', $question), $this->payload([
            'question_text' => $question->question_text,
            'options' => $options,
            'correct_option' => 1,
        ]))->assertSessionHasErrors('question_text');

        $this->assertTrue($question->options()->orderBy('order')->first()->is_correct, 'Kunci jawaban tidak berubah.');

        $this->actingAs($this->dosen)->put(route('admin.questions.update', $question), $this->payload([
            'question_text' => $question->question_text,
            'options' => $options,
            'correct_option' => 0,
            'status' => 'diarsipkan',
            'explanation' => 'Pembahasan diperbarui.',
        ]))->assertSessionHasNoErrors();

        $question->refresh();
        $this->assertSame('diarsipkan', $question->status);
        $this->assertSame('Pembahasan diperbarui.', $question->explanation);
        $this->assertSame(1, $question->attemptAnswers()->count(), 'Riwayat jawaban tetap utuh.');
    }

    public function test_unused_questions_can_be_edited_and_deleted(): void
    {
        $question = Question::factory()->withOptions(3)->create(['section_id' => $this->section->id]);

        $this->actingAs($this->dosen)->put(route('admin.questions.update', $question), $this->payload(['question_text' => 'Pertanyaan baru', 'correct_option' => 2]))
            ->assertSessionHasNoErrors();

        $this->assertSame('Pertanyaan baru', $question->fresh()->question_text);
        $this->assertSame('<href>', $question->options()->where('is_correct', true)->value('option_text'));

        $this->actingAs($this->dosen)->delete(route('admin.questions.destroy', $question))->assertSessionHasNoErrors();
        $this->assertModelMissing($question);
    }

    public function test_import_saves_valid_rows_and_reports_invalid_ones(): void
    {
        $rows = [
            QuestionsExport::HEADINGS,
            ['Website Dasar', 'Soal valid?', 'Pembahasan', 'HTML', 'mudah', 'siap', 'Benar', 'Salah', '', '', '', 'A'],
            ['Section Tidak Ada', 'Soal section salah?', '', '', 'mudah', 'siap', 'A', 'B', '', '', '', 'A'],
            ['Website Dasar', 'Soal satu pilihan?', '', '', 'mudah', 'siap', 'A', '', '', '', '', 'A'],
            ['Website Dasar', 'Soal kunci kosong?', '', '', 'mudah', 'siap', 'A', 'B', '', '', '', 'D'],
            ['website dasar', 'Soal valid kedua?', '', '', '', '', 'X', 'Y', 'Z', '', '', 'C'],
        ];

        $path = $this->excelFile($rows);

        $this->actingAs($this->dosen)->post(route('admin.questions.import'), [
            'file' => new UploadedFile($path, 'soal.xlsx', null, null, true),
        ])->assertSessionHas('importErrors', fn (array $errors) => count($errors) === 3
            && str_contains($errors[0], 'Baris 3')
            && str_contains($errors[1], 'Baris 4')
            && str_contains($errors[2], 'Baris 5'));

        $this->assertSame(2, Question::count());

        $second = Question::where('question_text', 'Soal valid kedua?')->firstOrFail();
        $this->assertSame('draft', $second->status);
        $this->assertSame('sedang', $second->difficulty);
        $this->assertSame('Z', $second->options()->where('is_correct', true)->value('option_text'));
    }

    public function test_import_from_a_section_page_fills_an_empty_section_column(): void
    {
        $foreignSection = Section::factory()->create(['course_id' => Course::factory()->create()->id, 'title' => 'Section Asing']);

        $path = $this->excelFile([
            QuestionsExport::HEADINGS,
            ['', 'Soal tanpa kolom section?', '', '', 'mudah', 'siap', 'A', 'B', '', '', '', 'A'],
            ['Section Asing', 'Soal ke mata kuliah lain?', '', '', 'mudah', 'siap', 'A', 'B', '', '', '', 'A'],
        ]);

        $this->actingAs($this->dosen)->post(route('admin.questions.import'), [
            'file' => new UploadedFile($path, 'soal.xlsx', null, null, true),
            'section' => $this->section->id,
        ])->assertSessionHas('importErrors', fn (array $errors) => count($errors) === 1 && str_contains($errors[0], 'Baris 3'));

        $this->assertSame($this->section->id, Question::where('question_text', 'Soal tanpa kolom section?')->value('section_id'));
        $this->assertSame(0, $foreignSection->questions()->count(), 'Soal tidak dapat diimpor ke mata kuliah yang tidak diampu.');
    }

    public function test_export_and_template_download_as_excel(): void
    {
        Excel::fake();
        Question::factory()->withOptions()->create(['section_id' => $this->section->id]);

        $this->actingAs($this->dosen)->get(route('admin.questions.export', ['section' => $this->section->id]))->assertOk();
        $this->actingAs($this->dosen)->get(route('admin.questions.template'))->assertOk();

        Excel::assertDownloaded('template-bank-soal.xlsx');
    }

    public function test_mahasiswa_and_kaprodi_cannot_access_the_question_bank(): void
    {
        foreach ([User::factory()->mahasiswa()->create(), User::factory()->kaprodi()->create()] as $user) {
            $this->actingAs($user)->get(route('admin.questions.index'))->assertForbidden();
            $this->actingAs($user)->post(route('admin.questions.store'), $this->payload())->assertForbidden();
        }

        $this->assertSame(0, Question::count());
    }

    private function questionUsedInAnAttempt(): Question
    {
        $question = Question::factory()->withOptions(3)->create(['section_id' => $this->section->id]);
        $material = LearningMaterial::factory()->create(['section_id' => $this->section->id]);
        $quiz = Quiz::factory()->create(['section_id' => $this->section->id, 'question_count' => 1]);
        $mahasiswa = User::factory()->mahasiswa()->create();
        $this->enrollIn($mahasiswa);
        $mahasiswa->completedMaterials()->attach($material->id, ['completed_at' => now()]);

        app(QuizAttemptService::class)->start($quiz, $mahasiswa);

        return $question->load('options');
    }

    /**
     * @param  list<list<string>>  $rows
     */
    private function excelFile(array $rows): string
    {
        $spreadsheet = new Spreadsheet;
        $spreadsheet->getActiveSheet()->fromArray($rows);

        $path = tempnam(sys_get_temp_dir(), 'soal').'.xlsx';
        (new Xlsx($spreadsheet))->save($path);

        return $path;
    }
}
