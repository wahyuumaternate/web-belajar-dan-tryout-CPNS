<?php

namespace Tests\Feature\Admin;

use App\Exports\QuestionsExport;
use App\Models\Question;
use App\Models\Quiz;
use App\Models\User;
use App\Services\QuizAttemptService;
use App\Support\Skd;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Maatwebsite\Excel\Facades\Excel;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

/**
 * Bank soal SKD (PRD BANK-01 s.d. BANK-04).
 */
class QuestionBankTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->superAdmin()->create();
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(array $overrides = []): array
    {
        return [
            'category' => Skd::TWK,
            'subcategory' => 'pilar-negara',
            'question_text' => 'Lembaga yang berwenang mengubah UUD adalah?',
            'explanation' => 'Pasal 3 UUD 1945.',
            'difficulty' => 'mudah',
            'status' => 'siap',
            'options' => [['text' => 'MPR'], ['text' => 'DPR'], ['text' => 'Presiden'], ['text' => 'MK'], ['text' => 'DPD']],
            'correct_option' => 0,
            ...$overrides,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function tkpPayload(array $points = [5, 4, 3, 2, 1]): array
    {
        return $this->payload([
            'category' => Skd::TKP,
            'subcategory' => 'pelayanan-publik',
            'options' => array_map(fn (int $point, int $i) => ['text' => "Sikap {$i}", 'points' => $point], $points, array_keys($points)),
            'correct_option' => null,
        ]);
    }

    public function test_admin_can_create_a_twk_question_with_exactly_one_key(): void
    {
        $this->actingAs($this->admin)->post(route('admin.questions.store'), $this->payload())
            ->assertRedirect(route('admin.questions.index', ['category' => Skd::TWK]));

        $question = Question::with('options')->firstOrFail();
        $this->assertSame(Skd::TWK, $question->category);
        $this->assertSame('pilar-negara', $question->subcategory);
        $this->assertCount(5, $question->options);
        $this->assertSame(['MPR'], $question->options->where('is_correct', true)->pluck('option_text')->all());
        $this->assertSame([0, 0, 0, 0, 0], $question->options->pluck('points')->all());
    }

    public function test_admin_can_create_a_tkp_question_with_points_for_every_option(): void
    {
        $this->actingAs($this->admin)->post(route('admin.questions.store'), $this->tkpPayload([2, 5, 1, 4, 3]))
            ->assertSessionHasNoErrors();

        $question = Question::with('options')->firstOrFail();
        $this->assertSame([2, 5, 1, 4, 3], $question->options->pluck('points')->all());
        $this->assertSame(0, $question->options->where('is_correct', true)->count(), 'TKP tidak memakai kunci tunggal.');
    }

    public function test_question_structure_is_validated(): void
    {
        $post = fn (array $payload) => $this->actingAs($this->admin)->post(route('admin.questions.store'), $payload);

        $post($this->payload(['options' => [['text' => 'A'], ['text' => 'B']]]))->assertSessionHasErrors('options');
        $post($this->payload(['correct_option' => null]))->assertSessionHasErrors('correct_option');
        $post($this->payload(['subcategory' => 'numerik']))->assertSessionHasErrors('subcategory');
        $post($this->payload(['category' => 'tkbi']))->assertSessionHasErrors('category');
        $post($this->tkpPayload([5, 4, 3, 2, 0]))->assertSessionHasErrors('options.4.points');
        $post($this->tkpPayload([6, 4, 3, 2, 1]))->assertSessionHasErrors('options.0.points');

        $this->assertSame(0, Question::count());
    }

    public function test_question_images_are_stored_privately_and_limited_to_2mb(): void
    {
        Storage::fake('local');

        $this->actingAs($this->admin)->post(route('admin.questions.store'), $this->payload([
            'image' => UploadedFile::fake()->image('figural.png')->size(3000),
        ]))->assertSessionHasErrors('image');

        $this->actingAs($this->admin)->post(route('admin.questions.store'), $this->payload([
            'image' => UploadedFile::fake()->image('figural.png'),
        ]))->assertSessionHasNoErrors();

        Storage::disk('local')->assertExists(Question::firstOrFail()->image_path);
    }

    public function test_question_list_filters_by_subtest_subcategory_difficulty_and_status(): void
    {
        Question::factory()->withOptions()->create(['question_text' => 'SOAL-TWK-SIAP']);
        Question::factory()->category(Skd::TIU)->withOptions()->create(['question_text' => 'SOAL-TIU', 'subcategory' => 'numerik']);
        Question::factory()->draft()->withOptions()->create(['question_text' => 'SOAL-TWK-DRAFT']);

        $this->actingAs($this->admin)->get(route('admin.questions.index', ['category' => Skd::TWK, 'status' => 'siap']))
            ->assertOk()
            ->assertSee('SOAL-TWK-SIAP')
            ->assertDontSee('SOAL-TIU')
            ->assertDontSee('SOAL-TWK-DRAFT');

        $this->actingAs($this->admin)->get(route('admin.questions.index', ['category' => Skd::TIU, 'subcategory' => 'numerik']))
            ->assertSee('SOAL-TIU')
            ->assertDontSee('SOAL-TWK-SIAP');
    }

    public function test_used_questions_cannot_be_deleted_or_rekeyed_but_can_be_archived(): void
    {
        $question = Question::factory()->withOptions()->create();
        $quiz = Quiz::factory()->mini(Skd::TWK, 1)->create();
        app(QuizAttemptService::class)->start($quiz, User::factory()->peserta()->create());

        $options = $question->options->map(fn ($option) => ['text' => $option->option_text])->all();

        $this->actingAs($this->admin)->put(route('admin.questions.update', $question), $this->payload([
            'question_text' => $question->question_text,
            'options' => $options,
            'correct_option' => 3,
        ]))->assertSessionHasErrors('question_text');

        $this->actingAs($this->admin)->delete(route('admin.questions.destroy', $question))->assertSessionHasErrors('question');
        $this->assertModelExists($question);

        $this->actingAs($this->admin)->put(route('admin.questions.update', $question), $this->payload([
            'question_text' => $question->question_text,
            'subcategory' => $question->subcategory,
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
        $question = Question::factory()->withOptions()->create();

        $this->actingAs($this->admin)->put(route('admin.questions.update', $question), $this->payload(['question_text' => 'Pertanyaan baru', 'correct_option' => 2]))
            ->assertSessionHasNoErrors();

        $this->assertSame('Pertanyaan baru', $question->fresh()->question_text);
        $this->assertSame('Presiden', $question->options()->where('is_correct', true)->value('option_text'));

        $this->actingAs($this->admin)->delete(route('admin.questions.destroy', $question))->assertSessionHasNoErrors();
        $this->assertModelMissing($question);
    }

    public function test_import_saves_valid_rows_and_reports_invalid_ones(): void
    {
        $options = ['A1', 'B1', 'C1', 'D1', 'E1'];
        $rows = [
            QuestionsExport::HEADINGS,
            ['TWK', 'Pilar Negara', 'Soal TWK valid?', 'Pembahasan', 'mudah', 'siap', ...$options, 'B', '', '', '', '', ''],
            ['TKBI', 'Pilar Negara', 'Subtes dihapus?', '', 'mudah', 'siap', ...$options, 'A', '', '', '', '', ''],
            ['TIU', 'Bela Negara', 'Subkategori salah?', '', 'mudah', 'siap', ...$options, 'A', '', '', '', '', ''],
            ['TIU', 'numerik', 'Pilihan kurang?', '', 'mudah', 'siap', 'A', 'B', '', '', '', 'A', '', '', '', '', ''],
            ['TKP', 'Pelayanan Publik', 'Poin tidak lengkap?', '', 'mudah', 'siap', ...$options, '', 5, 4, 3, 2, ''],
            ['tkp', 'tik', 'Soal TKP valid?', '', '', '', ...$options, '', 1, 2, 5, 4, 3],
        ];

        $this->actingAs($this->admin)->post(route('admin.questions.import'), [
            'file' => new UploadedFile($this->excelFile($rows), 'soal.xlsx', null, null, true),
        ])->assertSessionHas('importErrors', fn (array $errors) => count($errors) === 4
            && str_contains($errors[0], 'Baris 3')
            && str_contains($errors[3], 'Baris 6'));

        $this->assertSame(2, Question::count());

        $twk = Question::where('question_text', 'Soal TWK valid?')->firstOrFail();
        $this->assertSame('B1', $twk->options()->where('is_correct', true)->value('option_text'));

        $tkp = Question::where('question_text', 'Soal TKP valid?')->firstOrFail();
        $this->assertSame('tik', $tkp->subcategory);
        $this->assertSame('draft', $tkp->status);
        $this->assertSame([1, 2, 5, 4, 3], $tkp->options->pluck('points')->all());
    }

    public function test_export_and_template_download_as_excel(): void
    {
        Excel::fake();
        Question::factory()->withOptions()->create();

        $this->actingAs($this->admin)->get(route('admin.questions.export', ['category' => Skd::TWK]))->assertOk();
        $this->actingAs($this->admin)->get(route('admin.questions.template'))->assertOk();

        Excel::assertDownloaded('template-bank-soal-skd.xlsx');
    }

    public function test_peserta_cannot_access_the_question_bank(): void
    {
        $peserta = User::factory()->peserta()->create();

        $this->actingAs($peserta)->get(route('admin.questions.index'))->assertForbidden();
        $this->actingAs($peserta)->post(route('admin.questions.store'), $this->payload())->assertForbidden();
        $this->assertSame(0, Question::count());
    }

    /**
     * @param  list<list<mixed>>  $rows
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
