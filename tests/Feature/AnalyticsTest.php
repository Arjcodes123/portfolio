<?php

namespace Tests\Feature;

use App\Enums\UserRole;
use App\Models\AnalyticsEvent;
use App\Models\User;
use App\Support\AnalyticsReport;
use App\Support\GeoCountry;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AnalyticsTest extends TestCase
{
    use RefreshDatabase;

    private const BROWSER = 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) AppleWebKit/605.1.15 Mobile Safari';

    private function beacon(array $payload, string $agent = self::BROWSER)
    {
        return $this->withHeaders(['User-Agent' => $agent])->postJson('/a/e', $payload);
    }

    public function test_a_page_view_is_stored_anonymously_with_device_and_outside_referrer(): void
    {
        $this->beacon(['name' => 'page_view', 'path' => '/work.html?utm=x', 'ref' => 'https://www.google.com/search?q=arj'])->assertNoContent();

        $event = AnalyticsEvent::query()->sole();
        $this->assertSame('page_view', $event->name);
        $this->assertSame('/work.html', $event->path);
        $this->assertSame('google.com', $event->referrer_host);
        $this->assertSame('mobile', $event->device);
        $this->assertSame(16, strlen($event->visitor));
    }

    public function test_a_referrer_from_our_own_site_counts_as_direct_and_the_same_person_gets_one_visitor_id_per_day(): void
    {
        $this->beacon(['name' => 'page_view', 'path' => '/a/', 'ref' => config('app.url').'/b/']);
        $this->beacon(['name' => 'cta_click', 'path' => '/a/', 'detail' => 'WhatsApp']);

        $this->assertNull(AnalyticsEvent::query()->where('name', 'page_view')->value('referrer_host'));
        $this->assertSame(1, AnalyticsEvent::query()->distinct()->count('visitor'));
    }

    public function test_bots_unknown_events_admin_paths_and_logged_in_admins_are_not_recorded(): void
    {
        $this->beacon(['name' => 'page_view', 'path' => '/a/'], 'Googlebot/2.1 (+http://www.google.com/bot.html)')->assertNoContent();
        $this->beacon(['name' => 'made_up', 'path' => '/a/'])->assertNoContent();
        $this->beacon(['name' => 'page_view', 'path' => '/admin/posts'])->assertNoContent();
        $this->beacon(['name' => 'page_view'])->assertNoContent();

        $admin = User::factory()->create();
        $admin->forceFill(['role' => UserRole::Admin])->save();
        $this->actingAs($admin)->beacon(['name' => 'page_view', 'path' => '/a/'])->assertNoContent();

        $this->assertSame(0, AnalyticsEvent::query()->count());
    }

    public function test_only_admins_can_open_the_analytics_page(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['role' => UserRole::Admin])->save();
        AnalyticsEvent::factory()->create();

        $this->actingAs($admin)->get('/admin/analytics')->assertOk()->assertSee('Visitors per day');

        $editor = User::factory()->create();
        $editor->forceFill(['role' => UserRole::Editor])->save();
        $this->actingAs($editor)->get('/admin/analytics')->assertForbidden();
    }

    public function test_the_tracking_script_sends_page_views_to_our_own_endpoint(): void
    {
        $script = file_get_contents(public_path('js/track.js'));

        $this->assertStringContainsString("'/a/e'", $script);
        $this->assertStringContainsString("send('page_view')", $script);
    }

    public function test_scripted_browsers_are_recorded_as_suspect_and_left_out_of_the_numbers(): void
    {
        $this->beacon(['name' => 'page_view', 'path' => '/a/', 'wd' => true])->assertNoContent();
        $this->beacon(['name' => 'page_view', 'path' => '/b/'])->assertNoContent();

        $this->assertSame(1, AnalyticsEvent::query()->where('suspect', true)->count());

        $report = AnalyticsReport::lastDays(7);
        $this->assertSame(1, $report->totals()['page_views']);
        $this->assertSame(1, $report->filteredBotViews());
    }

    public function test_a_visitor_with_more_than_a_hundred_page_views_in_a_day_counts_as_a_bot(): void
    {
        AnalyticsEvent::factory()->count(101)->create(['name' => 'page_view', 'visitor' => 'robotrobotrobot1']);
        AnalyticsEvent::factory()->count(3)->create(['name' => 'page_view']);

        $report = AnalyticsReport::lastDays(7);

        $this->assertSame(3, $report->totals()['page_views']);
        $this->assertSame(3, $report->totals()['visitors']);
        $this->assertSame(101, $report->filteredBotViews());
    }

    public function test_the_report_splits_new_and_returning_visitors_and_lists_countries(): void
    {
        AnalyticsEvent::factory()->create(['name' => 'page_view', 'returning_id' => 'aaaaaaaaaaaaaaaa', 'occurred_at' => now()->subDays(20)]);
        AnalyticsEvent::factory()->create(['name' => 'page_view', 'returning_id' => 'aaaaaaaaaaaaaaaa', 'country' => 'PK']);
        AnalyticsEvent::factory()->create(['name' => 'page_view', 'returning_id' => 'bbbbbbbbbbbbbbbb', 'country' => 'PK']);
        AnalyticsEvent::factory()->create(['name' => 'page_view', 'returning_id' => 'cccccccccccccccc', 'country' => 'IN']);

        $report = AnalyticsReport::lastDays(7);

        $this->assertSame(['new' => 2, 'returning' => 1], $report->newAndReturning());
        $countries = $report->countries();
        $this->assertSame('PK', $countries->first()['code']);
        $this->assertSame(2, $countries->first()['visitors']);
    }

    public function test_the_country_comes_from_the_address_but_the_address_is_never_saved(): void
    {
        if (! is_file(GeoCountry::path())) {
            $this->markTestSkipped('The DB-IP country file is not installed here.');
        }

        $this->assertSame('PK', GeoCountry::lookup('103.255.4.10'));
        $this->assertNull(GeoCountry::lookup('not an ip'));

        $this->withServerVariables(['REMOTE_ADDR' => '103.255.4.10'])->beacon(['name' => 'page_view', 'path' => '/a/'])->assertNoContent();
        $event = AnalyticsEvent::query()->sole();

        $this->assertSame('PK', $event->country);
        $this->assertStringNotContainsString('103.255.4.10', json_encode($event->getAttributes()));
    }

    public function test_the_home_page_address_is_stored_as_a_slash_and_clicks_keep_their_label(): void
    {
        $this->beacon(['name' => 'page_view', 'path' => '/index.html']);
        $this->beacon(['name' => 'cta_click', 'path' => '/contact.html', 'detail' => 'WhatsApp']);

        $this->assertSame('/', AnalyticsEvent::query()->where('name', 'page_view')->value('path'));
        $this->assertSame([['label' => 'WhatsApp', 'clicks' => 1, 'visitors' => 1]], AnalyticsReport::lastDays(1)->clicks()->all());
    }

    public function test_the_tracker_gives_visitors_no_cookie(): void
    {
        $this->beacon(['name' => 'page_view', 'path' => '/'])->assertNoContent()->assertCookieMissing(config('session.cookie'));
        $this->get('/')->assertOk()->assertCookieMissing(config('session.cookie'));
    }
}
