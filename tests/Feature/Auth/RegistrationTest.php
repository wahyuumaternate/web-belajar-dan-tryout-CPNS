<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Database\Seeders\RoleSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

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
            'nim' => '07352211001',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
            ...$overrides,
        ];
    }

    public function test_registration_screen_can_be_rendered(): void
    {
        $this->get('/register')->assertOk()->assertSee('NIM');
    }

    public function test_new_mahasiswa_can_register_with_their_nim(): void
    {
        $response = $this->post('/register', $this->payload());

        $this->assertAuthenticated();
        $response->assertRedirect(route('dashboard', absolute: false));
        $this->assertDatabaseHas('users', ['email' => 'test@example.com', 'nim' => '07352211001']);
    }

    public function test_new_users_are_assigned_the_mahasiswa_role_and_are_active(): void
    {
        $this->post('/register', $this->payload());

        $user = User::where('email', 'test@example.com')->firstOrFail();

        $this->assertTrue($user->isMahasiswa());
        $this->assertSame('aktif', $user->fresh()->status);
    }

    public function test_nim_is_required(): void
    {
        $this->from('/register')->post('/register', $this->payload(['nim' => '']))
            ->assertRedirect('/register')
            ->assertSessionHasErrors('nim');

        $this->assertGuest();
    }

    public function test_nim_must_contain_only_digits(): void
    {
        $this->from('/register')->post('/register', $this->payload(['nim' => '07A522']))
            ->assertSessionHasErrors('nim');

        $this->assertGuest();
    }

    public function test_registration_fails_with_duplicate_nim_or_email(): void
    {
        User::factory()->create(['nim' => '07352211001', 'email' => 'taken@example.com']);

        $this->from('/register')->post('/register', $this->payload(['email' => 'other@example.com']))
            ->assertSessionHasErrors('nim');

        $this->from('/register')->post('/register', $this->payload(['nim' => '07352211999', 'email' => 'taken@example.com']))
            ->assertSessionHasErrors('email');

        $this->assertGuest();
        $this->assertSame(1, User::count());
    }
}
