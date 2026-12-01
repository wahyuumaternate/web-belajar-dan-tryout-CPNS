<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_page_is_displayed(): void
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->get('/dashboard/profile');

        $response->assertOk();
    }

    public function test_account_settings_page_shows_password_and_deletion_but_not_profile_fields(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('account.edit'))
            ->assertOk()
            ->assertSee('name="current_password"', false)
            ->assertSee(route('profile.destroy'), false)
            ->assertDontSee('name="nim"', false);

        $this->actingAs($user)
            ->get(route('profile.edit'))
            ->assertOk()
            ->assertSee('name="nim"', false)
            ->assertDontSee('name="current_password"', false);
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
            ->assertRedirect('/dashboard/profile');

        $user->refresh();

        $this->assertSame('Test User', $user->name);
        $this->assertSame('test@example.com', $user->email);
        $this->assertNull($user->email_verified_at);
    }

    public function test_mahasiswa_can_update_their_nim_and_whatsapp(): void
    {
        $user = User::factory()->mahasiswa()->create();

        $this->actingAs($user)->patch('/dashboard/profile', [
            'name' => $user->name,
            'email' => $user->email,
            'nim' => '07352211077',
            'whatsapp' => '081200000000',
        ])->assertSessionHasNoErrors()->assertRedirect('/dashboard/profile');

        $user->refresh();
        $this->assertSame('07352211077', $user->nim);
        $this->assertSame('081200000000', $user->whatsapp);
    }

    public function test_mahasiswa_must_keep_a_valid_unique_nim(): void
    {
        User::factory()->create(['nim' => '07352211002']);
        $user = User::factory()->mahasiswa()->create(['nim' => '07352211003']);

        $base = ['name' => $user->name, 'email' => $user->email];

        $this->actingAs($user)->patch('/dashboard/profile', $base + ['nim' => ''])->assertSessionHasErrors('nim');
        $this->actingAs($user)->patch('/dashboard/profile', $base + ['nim' => 'ABC123'])->assertSessionHasErrors('nim');
        $this->actingAs($user)->patch('/dashboard/profile', $base + ['nim' => '07352211002'])->assertSessionHasErrors('nim');
        $this->actingAs($user)->patch('/dashboard/profile', $base + ['nim' => '07352211003'])->assertSessionHasNoErrors();
    }

    public function test_staff_do_not_need_a_nim(): void
    {
        $dosen = User::factory()->dosen()->create();

        $this->actingAs($dosen)->patch('/dashboard/profile', [
            'name' => 'Dosen Baru',
            'email' => $dosen->email,
        ])->assertSessionHasNoErrors();

        $this->assertSame('Dosen Baru', $dosen->fresh()->name);
    }

    public function test_users_cannot_change_their_own_role_through_the_profile_form(): void
    {
        $user = User::factory()->mahasiswa()->create();

        $this->actingAs($user)->patch('/dashboard/profile', [
            'name' => $user->name,
            'email' => $user->email,
            'nim' => $user->nim,
            'role' => 'admin',
        ])->assertSessionHasNoErrors();

        $this->assertTrue($user->fresh()->isMahasiswa());
        $this->assertFalse($user->fresh()->hasRole('admin'));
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
            ->assertRedirect('/dashboard/profile');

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
            ->from('/dashboard/profile')
            ->delete('/dashboard/profile', [
                'password' => 'wrong-password',
            ]);

        $response
            ->assertSessionHasErrorsIn('userDeletion', 'password')
            ->assertRedirect('/dashboard/profile');

        $this->assertNotNull($user->fresh());
    }
}
