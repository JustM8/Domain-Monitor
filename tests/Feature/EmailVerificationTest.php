<?php

namespace Tests\Feature;

use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Mail\Markdown;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Tests\Concerns\CreatesPortalRecords;
use Tests\TestCase;

class EmailVerificationTest extends TestCase
{
    use CreatesPortalRecords, RefreshDatabase;

    private function verificationUrl($user): string
    {
        return (new VerifyEmail)->toMail($user)->actionUrl;
    }

    public function test_ukrainian_email_has_dynamic_expiry_and_identical_button_and_fallback_url(): void
    {
        Notification::fake();
        $this->freezeTime();
        app()->setLocale('uk');
        config(['auth.verification.expire' => 17]);
        $user = $this->portalUser('manager', 'active', ['email_verified_at' => null]);
        $mail = (new VerifyEmail)->toMail($user);
        $this->assertSame('Підтвердити email', $mail->subject);
        $this->assertSame('Підтвердити email', $mail->actionText);
        $html = (string) $mail->render();
        foreach (['Вітаємо!', 'Натисніть кнопку нижче', 'дійсне протягом 17 хвилин', 'Якщо ви не створювали', 'Якщо кнопка', 'адресний рядок браузера', 'З повагою'] as $text) {
            $this->assertStringContainsString($text, $html);
        }
        $this->assertStringNotContainsString('Verify Email Address', $html);
        $dom = new \DOMDocument;
        @$dom->loadHTML($html);
        $xpath = new \DOMXPath($dom);
        $button = $xpath->query('//a[contains(@class, "button")]')->item(0);
        $fallback = $xpath->query('//span[contains(@class, "break-all")]/a')->item(0);
        $this->assertNotNull($button);
        $this->assertNotNull($fallback);
        $this->assertSame($mail->actionUrl, $button->getAttribute('href'));
        $this->assertSame($button->getAttribute('href'), $fallback->getAttribute('href'));
        $this->assertTrue(URL::hasValidSignature(Request::create($mail->actionUrl)));
        parse_str(parse_url($mail->actionUrl, PHP_URL_QUERY), $params);
        $this->assertSame(now()->addMinutes(17)->timestamp, (int) $params['expires']);
        $this->assertStringContainsString(sha1($user->email), $mail->actionUrl);
        $plain = (string) app(Markdown::class)->renderText($mail->markdown, $mail->data());
        $this->assertStringContainsString($mail->actionUrl, $plain);
        $this->assertStringContainsString('Підтвердити email', $plain);
        Notification::assertNothingSent();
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
        $user = $this->portalUser($role, $state, ['email_verified_at' => null]);
        $url = $this->verificationUrl($user);
        $this->actingAs($user)->get($url)->assertRedirect($target);
        $this->assertTrue($user->fresh()->hasVerifiedEmail());
        $this->get($url)->assertRedirect($target);
        $this->get('/email/verify')->assertRedirect($target);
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