<?php

namespace Tests\Feature\Admin;

use App\Models\Agency;
use App\Models\Announcement;
use App\Models\Faq;
use App\Models\LearningMaterial;
use App\Models\SkdThreshold;
use App\Models\User;
use App\Support\Skd;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Ambang batas, instansi, berita, dan materi per subkategori yang dikelola super admin.
 */
class SkdContentManagementTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->superAdmin()->create();
    }

    public function test_admin_sets_thresholds_per_selection_year(): void
    {
        $this->actingAs($this->admin)->post(route('admin.thresholds.store'), [
            'year' => now()->year, 'twk' => 70, 'tiu' => 85, 'tkp' => 170, 'legal_basis' => 'PermenPANRB uji',
        ])->assertSessionHasNoErrors();

        $this->assertSame([Skd::TWK => 70, Skd::TIU => 85, Skd::TKP => 170], SkdThreshold::current());

        $this->actingAs($this->admin)->post(route('admin.thresholds.store'), [
            'year' => now()->year, 'twk' => 1, 'tiu' => 1, 'tkp' => 1,
        ])->assertSessionHasErrors('year');

        $this->actingAs($this->admin)->post(route('admin.thresholds.store'), [
            'year' => now()->year + 1, 'twk' => 151, 'tiu' => 80, 'tkp' => 166,
        ])->assertSessionHasErrors('twk');

        $threshold = SkdThreshold::firstOrFail();
        $this->actingAs($this->admin)->put(route('admin.thresholds.update', $threshold), [
            'year' => $threshold->year, 'twk' => 65, 'tiu' => 80, 'tkp' => 166,
        ])->assertSessionHasNoErrors();
        $this->assertSame(65, $threshold->fresh()->twk);
    }

    public function test_future_year_thresholds_do_not_apply_yet(): void
    {
        SkdThreshold::create(['year' => now()->year - 1, 'twk' => 60, 'tiu' => 60, 'tkp' => 160]);
        SkdThreshold::create(['year' => now()->year + 1, 'twk' => 99, 'tiu' => 99, 'tkp' => 199]);

        $this->assertSame([Skd::TWK => 60, Skd::TIU => 60, Skd::TKP => 160], SkdThreshold::current());
    }

    public function test_threshold_page_marks_the_active_year_and_explains_each_value(): void
    {
        $year = now()->year;
        SkdThreshold::create(['year' => $year - 1, 'twk' => 60, 'tiu' => 60, 'tkp' => 160]);
        SkdThreshold::create(['year' => $year, 'twk' => 65, 'tiu' => 80, 'tkp' => 166, 'legal_basis' => 'PermenPANRB uji']);
        SkdThreshold::create(['year' => $year + 1, 'twk' => 70, 'tiu' => 85, 'tkp' => 170]);

        $this->actingAs($this->admin)->get(route('admin.thresholds.index'))
            ->assertOk()
            ->assertSee('threshold-form', false)
            ->assertSee('Tahun seleksi '.$year)
            ->assertSee('Minimal 13 dari 30 soal benar')
            ->assertSee('Minimal 16 dari 35 soal benar')
            ->assertSee('Rata-rata 3,7 poin per soal')
            ->assertSeeInOrder([(string) ($year + 1), 'Akan datang', (string) $year, 'Berlaku', (string) ($year - 1), 'Riwayat']);
    }

    public function test_threshold_form_reopens_with_the_last_input_after_a_validation_error(): void
    {
        $this->actingAs($this->admin)
            ->from(route('admin.thresholds.index'))
            ->followingRedirects()
            ->post(route('admin.thresholds.store'), [
                '_modal_threshold' => 'baru', 'year' => now()->year, 'twk' => 151, 'tiu' => 80, 'tkp' => 166, 'legal_basis' => 'Draf uji',
            ])
            ->assertOk()
            ->assertSee('show: true', false)
            ->assertSee('Draf uji', false);

        $this->assertSame(0, SkdThreshold::count());
    }

    public function test_admin_manages_agency_quota_applicants_and_submissions(): void
    {
        $payload = ['name' => 'Pemerintah Kota Ternate', 'quota' => 120, 'applicant_count' => 2100, 'is_active' => 1];

        $this->actingAs($this->admin)->post(route('admin.agencies.store'), $payload + ['submitted_count' => 2200])
            ->assertSessionHasErrors('submitted_count');
        $this->actingAs($this->admin)->post(route('admin.agencies.store'), $payload + ['submitted_count' => 1800])
            ->assertSessionHasNoErrors();

        $agency = Agency::firstOrFail();
        $this->assertSame('pemerintah-kota-ternate', $agency->slug);
        $this->assertSame([120, 2100, 1800], [$agency->quota, $agency->applicant_count, $agency->submitted_count]);

        $this->actingAs($this->admin)->put(route('admin.agencies.update', $agency), $payload + ['submitted_count' => 2000])
            ->assertSessionHasNoErrors();
        $this->assertSame(2000, $agency->fresh()->submitted_count);
    }

    public function test_agencies_are_added_and_edited_through_a_modal_on_the_list_page(): void
    {
        $agency = Agency::factory()->create(['name' => 'Kementerian Lama']);

        $this->actingAs($this->admin)->get(route('admin.agencies.index'))
            ->assertOk()
            ->assertSee('agency-form', false)
            ->assertSee('Tambah Instansi')
            ->assertSee(route('admin.agencies.store'), false)
            ->assertSee('Kementerian Lama')
            ->assertSee($agency->slug, false);

        // Validasi gagal: kembali ke daftar dan modal ubah dibuka lagi dengan isian terakhir.
        $this->actingAs($this->admin)->from(route('admin.agencies.index'))->followingRedirects()->put(route('admin.agencies.update', $agency), [
            '_modal_agency' => $agency->slug, 'name' => 'Kementerian Baru', 'quota' => 1, 'applicant_count' => 5, 'submitted_count' => 9,
        ])
            ->assertOk()
            ->assertSee('Kementerian Baru')
            ->assertSee('Jumlah yang sudah submit tidak boleh melebihi jumlah pelamar.')
            ->assertSee('display: block', false);
        $this->assertSame('Kementerian Lama', $agency->fresh()->name);
    }

    public function test_banner_announcements_appear_on_the_peserta_dashboard_once_published(): void
    {
        $this->actingAs($this->admin)->post(route('admin.announcements.store'), [
            'title' => 'Jadwal Pendaftaran CPNS', 'body' => 'Isi **pengumuman**.', 'is_banner' => 1, 'published_at' => now()->subMinute()->format('Y-m-d H:i'),
        ])->assertSessionHasNoErrors();
        Announcement::factory()->create(['title' => 'Draf Rahasia', 'is_banner' => true, 'published_at' => null]);

        $peserta = User::factory()->peserta()->create();

        $this->actingAs($peserta)->get(route('dashboard'))->assertSee('Jadwal Pendaftaran CPNS')->assertDontSee('Draf Rahasia');
        $this->actingAs($peserta)->get(route('berita.show', Announcement::where('title', 'Draf Rahasia')->first()))->assertNotFound();
        $this->actingAs($peserta)->get(route('berita.show', Announcement::where('title', 'Jadwal Pendaftaran CPNS')->first()))
            ->assertOk()
            ->assertSee('<strong>pengumuman</strong>', false);
    }

    public function test_materials_belong_to_a_valid_subcategory_and_are_grouped_for_peserta(): void
    {
        $base = ['title' => 'Deret Angka', 'type' => 'artikel', 'body' => 'Isi materi', 'status' => 'dipublikasikan', 'sort_order' => 1];

        $this->actingAs($this->admin)->post(route('admin.materi-belajar.store'), $base + ['category' => Skd::TIU, 'subcategory' => 'nasionalisme'])
            ->assertSessionHasErrors('subcategory');
        $this->actingAs($this->admin)->post(route('admin.materi-belajar.store'), $base + ['category' => Skd::TIU, 'subcategory' => 'numerik'])
            ->assertSessionHasNoErrors();
        LearningMaterial::factory()->create(['title' => 'Materi Draf', 'category' => Skd::TIU, 'subcategory' => 'numerik', 'status' => 'draft']);

        $this->actingAs(User::factory()->peserta()->create())->get(route('materi.index', ['subtes' => Skd::TIU]))
            ->assertOk()
            ->assertSee('Numerik')
            ->assertSee('Deret Angka')
            ->assertDontSee('Materi Draf');
    }

    public function test_peserta_cannot_manage_content(): void
    {
        $peserta = User::factory()->peserta()->create();

        foreach (['admin.thresholds.index', 'admin.agencies.index', 'admin.announcements.index', 'admin.materi-belajar.index'] as $route) {
            $this->actingAs($peserta)->get(route($route))->assertForbidden();
        }
    }

    public function test_faq_admin_filters_and_uses_a_modal_form(): void
    {
        Faq::create(['question' => 'Apa itu SKD?', 'answer' => 'Seleksi kompetensi dasar.', 'category' => 'Tryout', 'order' => 1, 'status' => 'dipublikasikan', 'managed_by' => $this->admin->id]);
        Faq::create(['question' => 'Cara daftar?', 'answer' => 'Lewat Google.', 'category' => 'Akun', 'order' => 2, 'status' => 'draft', 'managed_by' => $this->admin->id]);

        $this->actingAs($this->admin)->get(route('admin.faqs.index'))
            ->assertOk()->assertSee('faq-form', false)->assertSee('Apa itu SKD?')->assertSee('Cara daftar?');

        $this->actingAs($this->admin)->get(route('admin.faqs.index', ['kategori' => 'Akun']))
            ->assertSee('Cara daftar?')->assertDontSee('Apa itu SKD?');

        $this->actingAs($this->admin)->get(route('admin.faqs.index', ['status' => 'dipublikasikan']))
            ->assertSee('Apa itu SKD?')->assertDontSee('Cara daftar?');
    }

    public function test_news_detail_shows_reading_time_and_related_news(): void
    {
        $news = Announcement::factory()->create(['title' => 'Berita Utama', 'published_at' => now()->subDay()]);
        Announcement::factory()->create(['title' => 'Berita Lain', 'published_at' => now()->subDays(2)]);

        $this->actingAs(User::factory()->peserta()->create())->get(route('berita.show', $news))
            ->assertOk()
            ->assertSee('Berita Utama')
            ->assertSee('menit baca')
            ->assertSee('Berita lainnya')
            ->assertSee('Berita Lain');
    }
}
