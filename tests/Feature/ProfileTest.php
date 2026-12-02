<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_old_profile_url_redirects_to_account_settings(): void
    {
        $this->actingAs(User::factory()->create())->get('/dashboard/profile')->assertRedirect(route('account.edit'));
    }

    public function test_account_settings_holds_profile_password_and_deletion_for_super_admin(): void
    {
        $admin = User::factory()->superAdmin()->create();

        $this->actingAs($admin)
            ->get(route('account.edit'))
            ->assertOk()
            ->assertSee('name="whatsapp"', false)
            ->assertSee('name="current_password"', false)
            ->assertSee(route('profile.destroy'), false);
    }

    public function test_account_settings_for_peserta_has_profile_and_targets_but_no_password(): void
    {
        $peserta = User::factory()->peserta()->create();

        $this->actingAs($peserta)
            ->get(route('account.edit'))
            ->assertOk()
            ->assertSee('name="whatsapp"', false)
            ->assertSee('Instansi incaran')
            ->assertDontSee('name="current_password"', false);

        $this->actingAs($peserta)->get(route('dashboard'))->assertDontSee('Profil &amp; biodata', false);
    }

    public function test_profile_information_can_be_updated(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->patch('/dashboard/profile', [
                'name' => 'Test User',
                'email' => 'test@example.com',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('account.edit'));

        $user->refresh();

        $this->assertSame('Test User', $user->name);
        $this->assertSame('test@example.com', $user->email);
        $this->assertNull($user->email_verified_at);
    }

    /**
     * @return array<string, string>
     */
    private function biodata(User $user, array $overrides = []): array
    {
        return [
            'name' => $user->name,
            'email' => $user->email,
            'birth_date' => '1998-05-17',
            'education' => 's1',
            'major' => 'Teknik Informatika',
            'province' => 'Maluku Utara',
            ...$overrides,
        ];
    }

    public function test_profile_no_longer_asks_for_biodata_and_ignores_it(): void
    {
        $user = User::factory()->peserta()->create(['education' => 's1', 'province' => 'Maluku Utara']);

        $this->actingAs($user)->get(route('account.edit'))
            ->assertOk()
            ->assertDontSee('name="nik"', false)
            ->assertDontSee('name="birth_date"', false)
            ->assertDontSee('name="education"', false)
            ->assertDontSee('name="major"', false)
            ->assertDontSee('name="province"', false);

        $this->actingAs($user)->patch('/dashboard/profile', $this->biodata($user, [
            'nik' => '8271011705980001',
            'education' => 'sma',
            'whatsapp' => '081200000000',
        ]))->assertSessionHasNoErrors()->assertRedirect(route('account.edit'));

        $user->refresh();
        $this->assertNull($user->nik);
        $this->assertSame('s1', $user->education);
        $this->assertSame('081200000000', $user->whatsapp);
    }

    public function test_peserta_can_update_their_profile_without_biodata(): void
    {
        $user = User::factory()->peserta()->create();

        $this->actingAs($user)->patch('/dashboard/profile', ['name' => 'Nama Baru', 'email' => $user->email])
            ->assertSessionHasNoErrors();

        $this->assertSame('Nama Baru', $user->fresh()->name);
    }

    public function test_nik_and_birth_date_stay_encrypted_at_rest(): void
    {
        $user = User::factory()->peserta()->create();
        $user->forceFill(['nik' => '8271011705980001', 'birth_date' => '1998-05-17'])->save();

        $raw = DB::table('users')->where('id', $user->id)->first();
        $this->assertStringNotContainsString('8271011705980001', (string) $raw->nik);
        $this->assertStringNotContainsString('1998-05-17', (string) $raw->birth_date);
        $this->assertSame('8271011705980001', $user->fresh()->nik);
    }

    public function test_users_cannot_change_their_own_role_through_the_profile_form(): void
    {
        $user = User::factory()->peserta()->create();

        $this->actingAs($user)->patch('/dashboard/profile', $this->biodata($user, [
            'role' => 'super-admin',
        ]))->assertSessionHasNoErrors();

        $this->assertTrue($user->fresh()->isPeserta());
        $this->assertFalse($user->fresh()->isSuperAdmin());
    }

    public function test_profile_photo_can_be_uploaded_and_replaces_the_previous_one(): void
    {
        Storage::fake('public');

        $user = User::factory()->create();

        $this->actingAs($user)->patch('/dashboard/profile', [
            'name' => $user->name,
            'email' => $user->email,
            'photo' => UploadedFile::fake()->image('avatar.jpg'),
        ]);

        $user->refresh();
        $firstPhotoPath = $user->photo_path;
        Storage::disk('public')->assertExists($firstPhotoPath);

        $this->actingAs($user)->patch('/dashboard/profile', [
            'name' => $user->name,
            'email' => $user->email,
            'photo' => UploadedFile::fake()->image('avatar-2.jpg'),
        ]);

        $user->refresh();
        Storage::disk('public')->assertMissing($firstPhotoPath);
        Storage::disk('public')->assertExists($user->photo_path);
        $this->assertNotSame($firstPhotoPath, $user->photo_path);
    }

    public function test_email_verification_status_is_unchanged_when_the_email_address_is_unchanged(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->patch('/dashboard/profile', [
                'name' => 'Test User',
                'email' => $user->email,
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('account.edit'));

        $this->assertNotNull($user->refresh()->email_verified_at);
    }

    public function test_user_can_delete_their_account(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->delete('/dashboard/profile', [
                'password' => 'password',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/');

        $this->assertGuest();
        $this->assertNull($user->fresh());
    }

    public function test_correct_password_must_be_provided_to_delete_account(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->from(route('account.edit'))
            ->delete('/dashboard/profile', [
                'password' => 'wrong-password',
            ]);

        $response
            ->assertSessionHasErrorsIn('userDeletion', 'password')
            ->assertRedirect(route('account.edit'));

        $this->assertNotNull($user->fresh());
    }
}
