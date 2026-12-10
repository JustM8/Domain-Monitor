<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Events\Verified;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Mail\Markdown;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Tests\Concerns\CreatesPortalRecords;
use Tests\TestCase;

class EmailVerificationTest extends TestCase
{
    use CreatesPortalRecords, RefreshDatabase;

    private function verificationUrl(User $user): string
    {
        return (new VerifyEmail)->toMail($user)->actionUrl;
    }

    public function test_ukrainian_email_has_one_html_button_and_keeps_the_url_in_plain_text(): void
    {
        Notification::fake();
        $this->freezeTime();
        app()->setLocale('uk');
        config(['auth.verification.expire' => 17]);
        $user = $this->portalUser('manager', 'active', ['email_verified_at' => null]);
        $mail = (new VerifyEmail)->toMail($user);
        $this->assertSame('Підтвердити email', $mail->subject);
        $this->assertSame('Підтвердити пошту', $mail->actionText);
        $html = (string) $mail->render();
        foreach (['Вітаємо!', 'Натисніть кнопку нижче', 'дійсне протягом 17 хвилин', 'Якщо ви не створювали', 'З повагою'] as $text) {
            $this->assertStringContainsString($text, $html);
        }
        $this->assertStringNotContainsString('Verify Email Address', $html);
        $this->assertStringNotContainsString('Якщо кнопка', $html);
        $this->assertStringNotContainsString('адресний рядок браузера', $html);
        $dom = new \DOMDocument;
        @$dom->loadHTML($html);
        $xpath = new \DOMXPath($dom);
        $button = $xpath->query('//a[contains(@class, "button")]')->item(0);
        $this->assertNotNull($button);
        $this->assertSame('Підтвердити пошту', trim($button->textContent));
        $this->assertSame($mail->actionUrl, $button->getAttribute('href'));
        $this->assertSame(1, $xpath->query('//a[contains(@href, "/email/verify/")]')->length);
        $this->assertTrue(URL::hasValidSignature(Request::create($mail->actionUrl)));
        parse_str(parse_url($mail->actionUrl, PHP_URL_QUERY), $params);
        $this->assertSame(now()->addMinutes(17)->timestamp, (int) $params['expires']);
        $this->assertStringContainsString(sha1($user->email), $mail->actionUrl);
        $plain = (string) app(Markdown::class)->renderText($mail->markdown, $mail->data());
        $this->assertStringContainsString($mail->actionUrl, $plain);
        $this->assertStringContainsString('Підтвердити пошту', $plain);
        $this->assertStringContainsString('дійсне протягом 17 хвилин', $plain);
        $this->assertSame(1, substr_count($plain, $mail->actionUrl));
        Notification::assertNothingSent();
    }

    public function test_password_reset_mail_still_uses_the_shared_template_with_fallback(): void
    {
        $mail = (new ResetPassword('test-token'))->toMail($this->portalUser('manager'));
        $html = (string) $mail->render();
        $this->assertSame('notifications::email', $mail->markdown);
        $this->assertStringContainsString('class="break-all"', $html);
    }

    public function test_default_expiry_is_still_sixty_minutes(): void
    {
        $this->freezeTime();
        $user = $this->portalUser('pm', 'active', ['email_verified_at' => null]);
        $mail = (new VerifyEmail)->toMail($user);
        $this->assertContains('Посилання для підтвердження email дійсне протягом 60 хвилин.', $mail->introLines);
        parse_str(parse_url($mail->actionUrl, PHP_URL_QUERY), $params);
        $this->assertSame(now()->addMinutes(60)->timestamp, (int) $params['expires']);
    }

    public static function redirectCases(): array
    {
        return [
            ['manager', 'active', '/portal/support'],
            ['pm', 'active', '/portal'],
            ['manager', 'pending', '/portal/pending-approval'],
            ['pm', 'blocked', '/portal/pending-approval'],
            ['developer', 'active', '/portal/sites'],
            ['custom', 'active', '/portal/profile'],
        ];
    }

    /** @dataProvider redirectCases */
    public function test_valid_link_verifies_email_and_redirects_to_allowed_page(string $role, string $state, string $target): void
    {
        Event::fake([Verified::class]);
        $this->freezeTime();
        $user = $this->portalUser($role, $state, ['email_verified_at' => null]);
        $url = $this->verificationUrl($user);
        $this->actingAs($user)->get($url)->assertRedirect($target);
        $this->assertTrue($user->fresh()->hasVerifiedEmail());
        $verifiedAt = $user->fresh()->email_verified_at;
        $this->travel(1)->minutes();
        $this->get($url)->assertRedirect($target);
        $this->get('/email/verify')->assertRedirect($target);
        $this->assertTrue($verifiedAt->equalTo($user->fresh()->email_verified_at));
        Event::assertDispatchedTimes(Verified::class, 1);
    }

    public function test_guest_can_log_in_and_resume_the_original_signed_url_without_normalization(): void
    {
        $user = $this->portalUser('manager', 'active', ['email_verified_at' => null]);
        [$path, $query] = explode('?', $this->verificationUrl($user), 2);
        // Laravel excludes signature itself from the signed query, so it can appear first.
        $url = $path.'?'.implode('&', array_reverse(explode('&', $query)));
        $this->assertTrue(URL::hasValidSignature(Request::create($url)));

        $this->get($url)->assertRedirect('/login')->assertSessionHas('verification.intended', $url);
        $this->assertFalse($user->fresh()->hasVerifiedEmail());
        $this->login($user)->assertRedirect($url)->assertSessionMissing('verification.intended');
        $this->assertFalse($user->fresh()->hasVerifiedEmail());
        $this->get($url)->assertRedirect('/portal/support');
        $this->assertTrue($user->fresh()->hasVerifiedEmail());
    }

    public function test_link_expiring_during_login_is_not_resumed_or_used_to_verify(): void
    {
        config(['auth.verification.expire' => 1]);
        $this->freezeTime();
        $user = $this->portalUser('manager', 'active', ['email_verified_at' => null]);
        $url = $this->verificationUrl($user);
        $this->get($url)->assertRedirect('/login');

        $this->travel(2)->minutes();
        $this->login($user)->assertRedirect('/portal/support')
            ->assertSessionHas('warning')->assertSessionMissing('verification.intended');
        $this->get($url)->assertForbidden();
        $this->assertFalse($user->fresh()->hasVerifiedEmail());
    }

    public function test_tampered_guest_link_is_not_resumed_after_login(): void
    {
        $user = $this->portalUser('manager', 'active', ['email_verified_at' => null]);
        $url = $this->verificationUrl($user).'&unexpected=value';
        $this->get($url)->assertRedirect('/login');
        $this->login($user)->assertRedirect('/portal/support')->assertSessionHas('warning');
        $this->get($url)->assertForbidden();
        $this->assertFalse($user->fresh()->hasVerifiedEmail());
    }

    public function test_logging_in_as_another_user_does_not_resume_the_owners_verification(): void
    {
        $owner = $this->portalUser('manager', 'active', ['email_verified_at' => null]);
        $other = $this->portalUser('developer', 'active', ['email_verified_at' => null]);
        $url = $this->verificationUrl($owner);
        $this->get($url)->assertRedirect('/login');

        $this->login($other)->assertRedirect('/portal/sites')->assertSessionHas('warning');
        $this->get($url)->assertForbidden();
        $this->assertFalse($owner->fresh()->hasVerifiedEmail());
        $this->assertFalse($other->fresh()->hasVerifiedEmail());
    }

    public function test_even_a_signed_verification_url_cannot_redirect_login_to_an_external_origin(): void
    {
        $user = $this->portalUser('manager', 'active', ['email_verified_at' => null]);
        URL::forceRootUrl('https://outside.example');
        try {
            $external = $this->verificationUrl($user);
        } finally {
            URL::forceRootUrl(null);
        }
        $this->assertTrue(URL::hasValidSignature(Request::create($external)));

        $this->withSession(['verification.intended' => $external, 'url.intended' => 'https://outside.example/']);
        $this->login($user)->assertRedirect('/portal/support')->assertSessionMissing('verification.intended');
        $this->assertFalse($user->fresh()->hasVerifiedEmail());
    }

    public function test_an_internal_url_outside_email_verification_cannot_be_used_to_resume_login(): void
    {
        $user = $this->portalUser('manager', 'active');
        $this->withSession(['verification.intended' => URL::temporarySignedRoute('portal.dashboard', now()->addMinutes(5))]);

        $this->login($user)->assertRedirect('/portal/support')->assertSessionMissing('verification.intended');
    }

    public static function ordinaryLoginCases(): array
    {
        return [
            ['admin', 'active', '/portal'],
            ['manager', 'active', '/portal/support'],
            ['pm', 'active', '/portal'],
            ['developer', 'active', '/portal/sites'],
            ['manager', 'pending', '/portal/pending-approval'],
        ];
    }

    /** @dataProvider ordinaryLoginCases */
    public function test_ordinary_login_preserves_role_based_redirects(string $role, string $state, string $target): void
    {
        $this->withSession(['url.intended' => 'https://outside.example/']);
        $this->login($this->portalUser($role, $state))->assertRedirect($target)->assertSessionMissing('warning');
    }

    private function login(User $user): \Illuminate\Testing\TestResponse
    {
        return $this->post('/login', ['email' => $user->email, 'password' => 'password']);
    }

    public function test_expired_or_modified_signature_cannot_verify_email(): void
    {
        $user = $this->portalUser('manager', 'active', ['email_verified_at' => null]);
        $url = $this->verificationUrl($user);
        $this->actingAs($user)->get($url.'&unexpected=value')->assertForbidden();
        $this->assertFalse($user->fresh()->hasVerifiedEmail());
        $this->travel(61)->minutes();
        $this->get($url)->assertForbidden();
        $this->assertFalse($user->fresh()->hasVerifiedEmail());
    }

    public function test_verification_requires_authenticated_owner_and_matching_email_hash(): void
    {
        $owner = $this->portalUser('manager', 'active', ['email_verified_at' => null]);
        $other = $this->portalUser('pm', 'active', ['email_verified_at' => null]);
        $url = $this->verificationUrl($owner);
        $this->get($url)->assertRedirect('/login');
        $this->actingAs($other)->get($url)->assertForbidden();
        $this->assertFalse($owner->fresh()->hasVerifiedEmail());
        $this->assertFalse($other->fresh()->hasVerifiedEmail());
        $wrongHashUrl = URL::temporarySignedRoute('verification.verify', now()->addMinutes(60), ['id' => $owner->id, 'hash' => sha1('different@example.com')]);
        $this->actingAs($owner)->get($wrongHashUrl)->assertForbidden();
        $this->assertFalse($owner->fresh()->hasVerifiedEmail());
    }
}
