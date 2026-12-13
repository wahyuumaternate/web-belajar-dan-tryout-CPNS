<?php

namespace Tests\Feature;

use App\Models\Agency;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\User;
use App\Services\SkdResultService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Instansi incaran dan leaderboard (PRD AUTH-03, HASIL-04, INSTANSI-02, INSTANSI-03).
 */
class LeaderboardAndAgencyTest extends TestCase
{
    use RefreshDatabase;

    public function test_peserta_can_target_at_most_three_agencies_and_change_them_anytime(): void
    {
        $peserta = User::factory()->peserta()->create();
        $agencies = Agency::factory()->count(4)->create();

        foreach ($agencies->take(3) as $agency) {
            $this->actingAs($peserta)->post(route('instansi.toggle', $agency))->assertSessionHas('status');
        }

        $this->actingAs($peserta)->post(route('instansi.toggle', $agencies[3]))->assertSessionHas('error');
        $this->assertSame(3, $peserta->targetAgencies()->count());

        $this->actingAs($peserta)->post(route('instansi.toggle', $agencies[0]));
        $this->assertSame(2, $peserta->targetAgencies()->count());

        $this->actingAs($peserta)->put(route('instansi.targets'), ['agencies' => $agencies->pluck('id')->all()])
            ->assertSessionHasErrors('agencies');
        $this->actingAs($peserta)->put(route('instansi.targets'), ['agencies' => [$agencies[3]->id]])
            ->assertSessionHasNoErrors();
        $this->assertSame([$agencies[3]->id], $peserta->targetAgencies()->pluck('agencies.id')->all());
    }

    public function test_agency_list_shows_only_name_quota_applicants_and_submitted(): void
    {
        $peserta = User::factory()->peserta()->create();
        Agency::factory()->create(['name' => 'Kementerian Uji', 'quota' => 1250, 'applicant_count' => 34567, 'submitted_count' => 29876]);

        $this->actingAs($peserta)->get(route('instansi.index'))
            ->assertOk()
            ->assertSeeInOrder(['Kementerian Uji', 'Kuota', '1.250', 'Pelamar', '34.567', 'Submit', '29.876', '86%']);

        Agency::factory()->create(['name' => 'Badan Kecil', 'quota' => 5, 'applicant_count' => 10, 'submitted_count' => 1]);
        $this->actingAs($peserta)->get(route('instansi.index', ['urut' => 'kuota']))->assertSeeInOrder(['Kementerian Uji', 'Badan Kecil']);
        $this->actingAs($peserta)->get(route('instansi.index', ['urut' => 'nama']))->assertSeeInOrder(['Badan Kecil', 'Kementerian Uji']);
    }

    public function test_hidden_agencies_are_not_listed_or_targetable(): void
    {
        $peserta = User::factory()->peserta()->create();
        $hidden = Agency::factory()->create(['name' => 'Instansi Tersembunyi', 'is_active' => false]);

        $this->actingAs($peserta)->get(route('instansi.index'))->assertDontSee('Instansi Tersembunyi');
        $this->actingAs($peserta)->post(route('instansi.toggle', $hidden))->assertNotFound();
    }

    public function test_leaderboard_ranks_official_attempts_and_filters_by_target_agency(): void
    {
        $quiz = Quiz::factory()->create();
        $agency = Agency::factory()->create();
        $budi = User::factory()->peserta()->create(['name' => 'Budi Teratas']);
        $citra = User::factory()->peserta()->create(['name' => 'Citra Kedua']);
        $dodi = User::factory()->peserta()->create(['name' => 'Dodi Lain Instansi']);
        $budi->targetAgencies()->attach($agency);
        $citra->targetAgencies()->attach($agency);

        QuizAttempt::factory()->scores([120, 150, 200])->create(['quiz_id' => $quiz->id, 'user_id' => $budi->id]);
        QuizAttempt::factory()->scores([100, 120, 190])->create(['quiz_id' => $quiz->id, 'user_id' => $citra->id]);
        QuizAttempt::factory()->scores([150, 175, 225])->create(['quiz_id' => $quiz->id, 'user_id' => $dodi->id]);
        // Percobaan latihan bernilai tinggi tidak ikut peringkat.
        QuizAttempt::factory()->practice()->scores([150, 175, 225])->create(['quiz_id' => $quiz->id, 'user_id' => $citra->id]);

        $this->actingAs($citra)->get(route('leaderboard', ['tryout' => $quiz->slug]))
            ->assertOk()
            ->assertSeeInOrder(['Dodi Lain Instansi', 'Budi Teratas', 'Citra Kedua']);

        $this->actingAs($citra)->get(route('leaderboard', ['tryout' => $quiz->slug, 'instansi' => $agency->slug]))
            ->assertOk()
            ->assertSeeInOrder(['Budi Teratas', 'Citra Kedua'])
            ->assertDontSee('Dodi Lain Instansi');

        $results = app(SkdResultService::class);
        $citraOfficial = QuizAttempt::where('user_id', $citra->id)->official()->firstOrFail();
        $this->assertSame(['rank' => 3, 'total' => 3], $results->rankOf($citraOfficial));
        $this->assertSame(['rank' => 2, 'total' => 2], $results->rankOf($citraOfficial, $agency));
        $this->assertNull($results->rankOf(QuizAttempt::where('user_id', $citra->id)->where('is_official', false)->firstOrFail()));
    }

    public function test_super_admin_can_view_the_leaderboard_without_personal_figures(): void
    {
        $quiz = Quiz::factory()->create();
        $peserta = User::factory()->peserta()->create(['name' => 'Budi Teratas']);
        QuizAttempt::factory()->create(['quiz_id' => $quiz->id, 'user_id' => $peserta->id]);
        $admin = User::factory()->superAdmin()->create();

        $this->actingAs($admin)->get(route('leaderboard', ['tryout' => $quiz->slug]))
            ->assertOk()
            ->assertSee('Budi Teratas')
            ->assertDontSee('Peringkatmu')
            ->assertDontSee('Nilai resmimu')
            ->assertDontSee(route('leaderboard.anonymity'));

        $this->actingAs($admin)->put(route('leaderboard.anonymity'), ['anonymous' => 1])->assertForbidden();
    }

    public function test_leaderboard_never_exposes_nik_or_birth_date(): void
    {
        $quiz = Quiz::factory()->create();
        $peserta = User::factory()->peserta()->create();
        $peserta->forceFill(['nik' => '8271011705980001', 'birth_date' => '1998-05-17'])->save();
        QuizAttempt::factory()->create(['quiz_id' => $quiz->id, 'user_id' => $peserta->id]);

        $this->actingAs($peserta)->get(route('leaderboard'))
            ->assertOk()
            ->assertSee($peserta->name)
            ->assertDontSee('8271011705980001')
            ->assertDontSee('1998-05-17');
    }

    public function test_peserta_can_appear_anonymously_on_the_leaderboard(): void
    {
        $quiz = Quiz::factory()->create();
        $hidden = User::factory()->peserta()->create(['name' => 'Rahasia Sekali', 'province' => 'Papua Tengah']);
        $viewer = User::factory()->peserta()->create();
        QuizAttempt::factory()->create(['quiz_id' => $quiz->id, 'user_id' => $hidden->id]);

        $this->actingAs($hidden)->put(route('leaderboard.anonymity'), ['anonymous' => 1])->assertSessionHas('status');
        $this->assertTrue($hidden->fresh()->leaderboard_anonymous);

        $this->actingAs($viewer)->get(route('leaderboard'))
            ->assertOk()
            ->assertSee('Peserta Anonim')
            ->assertDontSee('Rahasia Sekali')
            ->assertDontSee('Papua Tengah');

        // Peserta tetap melihat namanya sendiri.
        $this->actingAs($hidden)->get(route('leaderboard'))->assertSee('Rahasia Sekali')->assertSee('tampil anonim');

        $this->actingAs($hidden)->put(route('leaderboard.anonymity'), ['anonymous' => 0]);
        $this->actingAs($viewer)->get(route('leaderboard'))->assertSee('Rahasia Sekali');
    }

    public function test_leaderboard_shows_profile_photos_except_for_anonymous_participants(): void
    {
        $quiz = Quiz::factory()->create();
        $withPhoto = User::factory()->peserta()->create(['photo_path' => 'profile-photos/terlihat.jpg']);
        $anonymous = User::factory()->peserta()->create(['photo_path' => 'profile-photos/rahasia.jpg', 'leaderboard_anonymous' => true]);
        $viewer = User::factory()->peserta()->create();
        QuizAttempt::factory()->create(['quiz_id' => $quiz->id, 'user_id' => $withPhoto->id]);
        QuizAttempt::factory()->create(['quiz_id' => $quiz->id, 'user_id' => $anonymous->id]);

        $this->actingAs($viewer)->get(route('leaderboard'))
            ->assertOk()
            ->assertSee($withPhoto->photoUrl(), false)
            ->assertDontSee($anonymous->photoUrl(), false);

        // Peserta anonim tetap melihat fotonya sendiri.
        $this->actingAs($anonymous)->get(route('leaderboard'))->assertSee($anonymous->photoUrl(), false);
    }
}
