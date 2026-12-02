<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Socialite\Facades\Socialite;
use Laravel\Socialite\Two\User as SocialiteUser;
use Tests\TestCase;

class GoogleAuthenticationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
    }

    public function test_user_is_redirected_to_google(): void
    {
        Socialite::fake('google');

        $response = $this->get(route('auth.google.redirect'));

        $response->assertRedirect();
    }

    public function test_a_new_google_user_becomes_a_pending_peserta_awaiting_approval(): void
    {
        Socialite::fake('google', SocialiteUser::fake([
            'id' => 'google-123',
            'name' => 'Peserta Google',
            'email' => 'peserta.google@example.com',
        ]));

        $response = $this->get(route('auth.google.callback'));

        // Pendaftaran tertutup: akun baru menunggu persetujuan super admin.
        $response->assertRedirect(route('login'));
        $this->assertGuest();

        $user = User::where('email', 'peserta.google@example.com')->firstOrFail();
        $this->assertSame('google-123', $user->google_id);
        $this->assertTrue($user->hasRole('peserta'));
        $this->assertSame('menunggu', $user->status);
    }

    public function test_an_existing_user_with_matching_email_is_linked_by_google_id_instead_of_duplicated(): void
    {
        $existing = User::factory()->create(['email' => 'peserta.google@example.com']);
        $existing->assignRole('peserta');

        Socialite::fake('google', SocialiteUser::fake([
            'id' => 'google-123',
            'name' => 'Peserta Google',
            'email' => 'peserta.google@example.com',
        ]));

        $this->get(route('auth.google.callback'));

        $this->assertAuthenticatedAs($existing);
        $this->assertSame(1, User::where('email', 'peserta.google@example.com')->count());
        $this->assertSame('google-123', $existing->refresh()->google_id);
    }
}
