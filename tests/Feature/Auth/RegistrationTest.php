<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Pendaftaran tertutup (PRD AUTH-01): akun baru menunggu persetujuan super admin.
 */
class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RoleSeeder::class);
    }

    /**
     * @param  array<string, string>  $overrides
     * @return array<string, string>
     */
    private function payload(array $overrides = []): array
    {
        return [
            'name' => 'Test User',
            'email' => 'test@example.com',
            'education' => 's1',
            'province' => 'Maluku Utara',
            'password' => 'password',
            'password_confirmation' => 'password',
            ...$overrides,
        ];
    }

    public function test_registration_screen_can_be_rendered(): void
    {
        $this->get('/register')->assertOk()->assertSee('Pendidikan Terakhir')->assertSee('Provinsi Domisili');
    }

    public function test_new_registrants_are_pending_peserta_and_are_not_logged_in(): void
    {
        $this->post('/register', $this->payload())
            ->assertRedirect(route('login'))
            ->assertSessionHas('status');

        $this->assertGuest();

        $user = User::where('email', 'test@example.com')->firstOrFail();
        $this->assertTrue($user->isPeserta());
        $this->assertSame('menunggu', $user->status);
        $this->assertSame('s1', $user->education);
        $this->assertSame('Maluku Utara', $user->province);
    }

    public function test_pending_registrants_can_log_in_once_approved(): void
    {
        $this->post('/register', $this->payload());
        $user = User::where('email', 'test@example.com')->firstOrFail();

        $this->post('/login', ['email' => 'test@example.com', 'password' => 'password'])->assertSessionHasErrors('email');

        $admin = User::factory()->superAdmin()->create();
        $this->actingAs($admin)->post(route('admin.users.approve', $user))->assertSessionHas('status');
        $this->assertSame('aktif', $user->fresh()->status);
    }

    public function test_education_and_province_must_be_valid(): void
    {
        $this->from('/register')->post('/register', $this->payload(['education' => 'sd', 'province' => 'Atlantis']))
            ->assertSessionHasErrors(['education', 'province']);

        $this->assertSame(0, User::count());
    }

    public function test_registration_fails_with_duplicate_email(): void
    {
        User::factory()->create(['email' => 'taken@example.com']);

        $this->from('/register')->post('/register', $this->payload(['email' => 'taken@example.com']))
            ->assertSessionHasErrors('email');

        $this->assertSame(1, User::count());
    }
}
