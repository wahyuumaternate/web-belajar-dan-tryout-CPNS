<?php

namespace Tests\Feature\Auth;

use App\Mail\LoginOtpMail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_screen_can_be_rendered(): void
    {
        $response = $this->get('/login');

        $response->assertStatus(200);
    }

    public function test_users_are_redirected_to_the_otp_step_after_correct_credentials(): void
    {
        Mail::fake();

        $user = User::factory()->superAdmin()->create();

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $this->assertGuest();
        $response->assertRedirect(route('login.otp'));
        Mail::assertSent(LoginOtpMail::class);
    }

    public function test_users_can_complete_login_with_the_correct_otp_code(): void
    {
        Mail::fake();

        $user = User::factory()->superAdmin()->create();

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $code = null;
        Mail::assertSent(LoginOtpMail::class, function (LoginOtpMail $mail) use (&$code) {
            $code = $mail->code;

            return true;
        });

        $response = $this->post(route('login.otp.verify'), ['code' => $code]);

        $this->assertAuthenticatedAs($user);
        $response->assertRedirect(route('dashboard', absolute: false));
    }

    public function test_login_fails_with_an_incorrect_otp_code(): void
    {
        Mail::fake();

        $user = User::factory()->superAdmin()->create();

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $response = $this->post(route('login.otp.verify'), ['code' => '000000']);

        $this->assertGuest();
        $response->assertSessionHasErrors('code');
    }

    public function test_pending_users_cannot_log_in_until_approved(): void
    {
        $user = User::factory()->pending()->create();

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertSessionHasErrors(['email' => 'Akunmu masih menunggu persetujuan admin Tongkrongan IT.']);

        $this->assertGuest();
    }

    public function test_otp_step_is_skipped_when_dev_skip_otp_flag_is_enabled(): void
    {
        config(['dev.skip_otp' => true]);

        $user = User::factory()->superAdmin()->create();

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $this->assertAuthenticatedAs($user);
        $response->assertRedirect(route('dashboard', absolute: false));
    }

    public function test_otp_step_runs_by_default_when_the_skip_flag_is_off(): void
    {
        config(['dev.skip_otp' => false]);
        Mail::fake();

        $user = User::factory()->superAdmin()->create();

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $this->assertGuest();
        $response->assertRedirect(route('login.otp'));
    }

    public function test_users_can_not_authenticate_with_invalid_password(): void
    {
        $user = User::factory()->superAdmin()->create();

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'wrong-password',
        ]);

        $this->assertGuest();
    }

    public function test_users_can_logout(): void
    {
        $user = User::factory()->superAdmin()->create();

        $response = $this->actingAs($user)->post('/logout');

        $this->assertGuest();
        $response->assertRedirect(route('login'));
    }

    public function test_peserta_cannot_log_in_with_email_and_password(): void
    {
        $user = User::factory()->peserta()->create();

        $this->post('/login', ['email' => $user->email, 'password' => 'password'])
            ->assertSessionHasErrors(['email' => 'Peserta masuk menggunakan akun Google.']);

        $this->assertGuest();
    }

    public function test_register_page_no_longer_exists(): void
    {
        $this->get('/register')->assertNotFound();
        $this->get('/login')->assertOk()->assertSee('Masuk dengan Google')->assertDontSee('Daftar sekarang');
    }
}
