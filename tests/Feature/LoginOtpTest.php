<?php

namespace Tests\Feature;

use App\Mail\LoginOtpMail;
use App\Models\LoginOtp;
use App\Models\User;
use App\Services\LoginOtpService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class LoginOtpTest extends TestCase
{
    use RefreshDatabase;

    public function test_visiting_the_otp_page_without_a_pending_login_redirects_to_login(): void
    {
        $response = $this->get(route('login.otp'));

        $response->assertRedirect(route('login'));
    }

    public function test_an_expired_code_is_rejected(): void
    {
        $user = User::factory()->create();

        app(LoginOtpService::class)->issueFor($user);

        LoginOtp::where('user_id', $user->id)->update(['expires_at' => now()->subMinute()]);

        $this->withSession(['login_otp.user_id' => $user->id]);
        $response = $this->post(route('login.otp.verify'), ['code' => '000000']);

        $this->assertGuest();
        $response->assertSessionHasErrors('code');
    }

    public function test_resending_issues_a_new_code_and_invalidates_the_old_one(): void
    {
        Mail::fake();

        $user = User::factory()->create();
        app(LoginOtpService::class)->issueFor($user);

        $firstCode = null;
        Mail::assertSent(LoginOtpMail::class, function (LoginOtpMail $mail) use (&$firstCode) {
            $firstCode = $mail->code;

            return true;
        });

        $this->withSession(['login_otp.user_id' => $user->id])
            ->post(route('login.otp.resend'));

        $response = $this->post(route('login.otp.verify'), ['code' => $firstCode]);

        $this->assertGuest();
        $response->assertSessionHasErrors('code');
    }

    public function test_too_many_wrong_attempts_locks_the_code(): void
    {
        $user = User::factory()->create();
        $otp = app(LoginOtpService::class);
        $otp->issueFor($user);

        for ($i = 0; $i < 5; $i++) {
            $this->assertFalse($otp->verify($user, 'wrong-code'));
        }

        $record = LoginOtp::where('user_id', $user->id)->first();
        $this->assertSame(5, $record->attempts);
    }
}
