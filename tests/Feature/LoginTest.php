<?php

namespace Tests\Feature;

use App\Models\LoginOtp;
use App\Models\User;
use App\Services\LoginOtpService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    private const PHONE = '6281234567890';

    protected function setUp(): void
    {
        parent::setUp();

        $this->withoutVite();
        Http::preventStrayRequests();
    }

    public function test_login_pages_render(): void
    {
        $this->get(route('login'))->assertOk()->assertSee('Masuk ke WAhRapi');

        $this->withSession(['login.phone' => self::PHONE])
            ->get(route('login.otp'))
            ->assertOk()
            ->assertSee('+62 812 •••• 7890');
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('koneksi.index'))->assertRedirect(route('login'));
        $this->get(route('login.otp'))->assertRedirect(route('login'));
    }

    public function test_user_can_log_in_with_the_code_sent_to_whatsapp(): void
    {
        Http::fake(['*/api/sendText' => Http::response([], 201)]);

        $this->post(route('login.send'), ['phone' => '0812-3456-7890'])
            ->assertRedirect(route('login.otp'));

        $code = $this->sentCode();
        $this->assertNotSame($code, LoginOtp::sole()->code_hash);

        $this->post(route('login.verify'), ['code' => $code])
            ->assertRedirect(route('koneksi.index'));

        $this->assertAuthenticatedAs(User::where('phone', self::PHONE)->sole());
        $this->assertNotNull(LoginOtp::sole()->consumed_at);
    }

    public function test_code_is_locked_after_too_many_wrong_attempts(): void
    {
        Http::fake(['*/api/sendText' => Http::response([], 201)]);
        $this->post(route('login.send'), ['phone' => self::PHONE]);
        $code = $this->sentCode();
        $wrongCode = $code === '000000' ? '111111' : '000000';

        for ($i = 0; $i < LoginOtpService::MAX_ATTEMPTS; $i++) {
            $this->post(route('login.verify'), ['code' => $wrongCode])->assertSessionHasErrors('code');
        }

        $this->post(route('login.verify'), ['code' => $code])->assertSessionHasErrors('code');
        $this->assertGuest();
    }

    public function test_expired_code_is_rejected(): void
    {
        Http::fake(['*/api/sendText' => Http::response([], 201)]);
        $this->post(route('login.send'), ['phone' => self::PHONE]);
        $code = $this->sentCode();

        $this->travel(LoginOtpService::TTL_MINUTES + 1)->minutes();

        $this->post(route('login.verify'), ['code' => $code])->assertSessionHasErrors('code');
        $this->assertGuest();
    }

    public function test_resend_waits_for_the_cooldown_and_replaces_the_old_code(): void
    {
        Http::fake(['*/api/sendText' => Http::response([], 201)]);
        $this->post(route('login.send'), ['phone' => self::PHONE]);

        $this->post(route('login.resend'));
        Http::assertSentCount(1);

        $this->travel(LoginOtpService::RESEND_SECONDS + 1)->seconds();
        $this->post(route('login.resend'));

        Http::assertSentCount(2);
        $this->assertSame(1, LoginOtp::whereNull('consumed_at')->count());
    }

    public function test_invalid_phone_number_sends_nothing(): void
    {
        $this->post(route('login.send'), ['phone' => '123'])->assertSessionHasErrors('phone');

        Http::assertNothingSent();
    }

    public function test_failed_delivery_shows_an_error_and_keeps_no_code(): void
    {
        Http::fake(['*/api/sendText' => Http::response([], 500)]);

        $this->post(route('login.send'), ['phone' => self::PHONE])->assertSessionHasErrors('phone');

        $this->assertDatabaseEmpty('login_otps');
    }

    public function test_user_can_log_out(): void
    {
        $this->actingAs(User::factory()->create())
            ->post(route('logout'))
            ->assertRedirect(route('login'));

        $this->assertGuest();
    }

    private function sentCode(): string
    {
        preg_match('/\d{6}/', Http::recorded()->last()[0]['text'], $matches);

        return $matches[0];
    }
}
