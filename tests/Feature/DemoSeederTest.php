<?php

namespace Tests\Feature;

use App\Models\Course;
use App\Models\Quiz;
use App\Models\Section;
use App\Models\User;
use App\Support\AppPermissions;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DemoSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeders_build_a_usable_learning_path_and_can_run_twice(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);

        $this->assertSame(['website-dasar', 'pemrograman-backend'], Section::ordered()->pluck('slug')->all());
        $this->assertSame(2, Quiz::where('status', 'dipublikasikan')->count());

        foreach (Quiz::with('section')->get() as $quiz) {
            $this->assertGreaterThanOrEqual($quiz->question_count, $quiz->section->readyQuestionCount());
        }

        $mahasiswa = User::where('email', 'mahasiswa@example.com')->firstOrFail();
        $this->assertTrue($mahasiswa->hasRole(AppPermissions::ROLE_MAHASISWA));

        $course = Course::where('code', 'IF201')->firstOrFail();
        $this->assertTrue($course->hasStudent($mahasiswa), 'Mahasiswa demo langsung terdaftar di mata kuliah contoh.');

        $this->actingAs($mahasiswa)->get(route('belajar.index'))->assertOk()->assertSee('Pemrograman Website');
        $this->actingAs($mahasiswa)->get(route('belajar.course', $course))->assertOk()->assertSee('Website Dasar');
    }
}
