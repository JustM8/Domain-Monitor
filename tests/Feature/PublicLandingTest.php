<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\Concerns\CreatesPortalRecords;
use Tests\TestCase;

class PublicLandingTest extends TestCase
{
    use CreatesPortalRecords, RefreshDatabase;

    public function test_guest_homepage_describes_the_portal_without_publishing_metrics(): void
    {
        $this->travelTo(Carbon::parse('2027-12-31 22:30:00', 'UTC'), function (): void {
            $response = $this->get('/')->assertOk()->assertViewIs('welcome')
                ->assertSee('<title>Smarto Access</title>', false)
                ->assertSee('name="robots" content="noindex"', false)
                ->assertSeeText('Приватний портал')
                ->assertSeeText('Портал управління сайтами та технічної підтримки')
                ->assertSeeText('Єдиний простір для управління сайтами, моніторингу та технічної підтримки.')
                ->assertSeeTextInOrder(['Управління сайтами', 'Моніторинг 24/7', 'Компанії та клієнти', 'Технічна підтримка', 'Безпека та аудит'])
                ->assertSee('href="'.route('login').'"', false)
                ->assertSee('href="'.route('register').'"', false)
                ->assertSee('href="'.route('monitoring.info').'"', false)
                ->assertSeeText('2028 Smarto Agency')
                ->assertDontSeeText('Швидкі дії')
                ->assertDontSeeText('Швидкий старт без шуму');

            $this->assertDoesNotMatchRegularExpression('/>\s*(?:300\+|100%)\s*</u', $response->getContent());
        });
        $this->assertGuest();
    }

    public function test_authenticated_homepage_keeps_the_existing_portal_redirect(): void
    {
        $user = $this->portalUser('developer');

        $this->actingAs($user)->get('/')->assertRedirect($user->portalHome());
    }
}
