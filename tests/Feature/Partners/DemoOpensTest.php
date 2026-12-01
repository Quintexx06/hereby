<?php

namespace Tests\Feature\Partners;

use App\Enums\WeddingTemplate;
use App\Models\Partner;
use App\Models\User;
use App\Support\VenueDemoLinks;
use Carbon\CarbonInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\URL;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Whether a prospect looked at its demo (spec 2026-12-01-demo-opens): the
 * browser reports it after the page has been visible, scanners and the team
 * don't count.
 */
class DemoOpensTest extends TestCase
{
    use RefreshDatabase;

    private const BROWSER = 'Mozilla/5.0 (iPhone; CPU iPhone OS 18_1 like Mac OS X) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/18.1 Mobile/15E148 Safari/604.1';

    private function admin(): User
    {
        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();

        return $admin;
    }

    private function seen(Partner $venue, ?CarbonInterface $until = null): string
    {
        return URL::temporarySignedRoute('venues.demo.seen', $until ?? now()->addDays(90), ['partner' => $venue->slug]);
    }

    public function test_the_demo_page_hands_the_browser_a_signed_beacon(): void
    {
        $venue = Partner::factory()->create();
        $demo = URL::temporarySignedRoute('venues.demo', now()->addDays(90), ['partner' => $venue->slug]);

        $this->withHeader('User-Agent', self::BROWSER)->get($demo)->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('demo.seen', fn (string $url) => str_contains($url, "/demo/{$venue->slug}/gesehen?expires=")));

        $this->assertSame(0, $venue->fresh()?->demo_opens, 'Rendering the page alone is what scanners do.');
    }

    public function test_a_browser_that_shows_the_demo_counts_once_per_session(): void
    {
        $venue = Partner::factory()->create();
        $this->travelTo('2026-12-02 14:05:00');

        $this->withHeader('User-Agent', self::BROWSER)->post($this->seen($venue))->assertNoContent();

        $venue->refresh();
        $this->assertSame(1, $venue->demo_opens);
        $this->assertTrue($venue->demo_first_opened_at?->equalTo(now()));
        $this->assertTrue($venue->demo_last_opened_at?->equalTo(now()));

        $this->travel(10)->minutes();
        $this->withHeader('User-Agent', self::BROWSER)->post($this->seen($venue))->assertNoContent();
        $this->assertSame(1, $venue->fresh()?->demo_opens, 'Switching the template is the same visit.');
        $this->assertTrue($venue->fresh()?->demo_last_opened_at?->equalTo(now()));

        $this->flushSession();
        $this->travel(1)->day();
        $this->withHeader('User-Agent', self::BROWSER)->post($this->seen($venue))->assertNoContent();

        $venue->refresh();
        $this->assertSame(2, $venue->demo_opens);
        $this->assertSame('2026-12-02 14:05:00', $venue->demo_first_opened_at?->toDateTimeString());
        $this->assertTrue($venue->demo_last_opened_at?->equalTo(now()));
    }

    public function test_the_team_opening_its_own_demo_does_not_count(): void
    {
        $venue = Partner::factory()->create();
        $this->actingAs($this->admin());

        $this->withHeader('User-Agent', self::BROWSER)
            ->get(URL::temporarySignedRoute('venues.demo', now()->addDay(), ['partner' => $venue->slug]))
            ->assertInertia(fn (Assert $page) => $page->where('demo.seen', null));
        $this->withHeader('User-Agent', self::BROWSER)->post($this->seen($venue))->assertNoContent();

        $this->assertSame(0, $venue->fresh()?->demo_opens);
        $this->assertNull($venue->fresh()?->demo_first_opened_at);
    }

    /**
     * @return array<string, array{string}>
     */
    public static function scanners(): array
    {
        return [
            'no user agent' => [''],
            'headless browser' => ['Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) HeadlessChrome/131.0.0.0 Safari/537.36'],
            'search bot' => ['Mozilla/5.0 (compatible; bingbot/2.0; +http://www.bing.com/bingbot.htm)'],
            'mail preview' => ['Mozilla/5.0 (compatible; Proofpoint URL Defense)'],
            'office existence check' => ['Microsoft Office Existence Discovery'],
            'http library' => ['python-requests/2.32.3'],
        ];
    }

    #[DataProvider('scanners')]
    public function test_bots_and_link_scanners_do_not_count(string $userAgent): void
    {
        $venue = Partner::factory()->create();

        $this->withHeader('User-Agent', $userAgent)->post($this->seen($venue))->assertNoContent();

        $this->assertSame(0, $venue->fresh()?->demo_opens);
    }

    public function test_fetching_the_mailed_link_without_a_browser_records_nothing(): void
    {
        $venue = Partner::factory()->create();
        $demo = URL::temporarySignedRoute('venues.demo', now()->addDays(90), ['partner' => $venue->slug]);

        $this->withHeader('User-Agent', self::BROWSER)->get($demo)->assertOk();
        $this->call('HEAD', $demo, server: ['HTTP_USER_AGENT' => self::BROWSER])->assertOk();
        $this->withHeader('User-Agent', self::BROWSER)->get($this->seen($venue))->assertClientError();

        $this->assertSame(0, $venue->fresh()?->demo_opens);
    }

    public function test_an_unsigned_expired_or_non_venue_beacon_records_nothing(): void
    {
        $venue = Partner::factory()->create();
        $photographer = Partner::factory()->photographer()->create();
        $browser = $this->withHeader('User-Agent', self::BROWSER);

        $browser->post(route('venues.demo.seen', $venue->slug))->assertForbidden();
        $browser->post($this->seen($venue, now()->subMinute()))->assertForbidden();
        $browser->post($this->seen($venue).'0')->assertForbidden();
        $browser->post($this->seen($photographer))->assertNotFound();

        $this->assertSame(0, $venue->fresh()?->demo_opens);
        $this->assertSame(0, $photographer->fresh()?->demo_opens);
    }

    public function test_a_reply_sent_in_the_demo_is_noted_but_not_the_teams(): void
    {
        [$tried, $team] = Partner::factory()->count(2)->create()->all();
        $update = fn (Partner $venue): string => VenueDemoLinks::for($venue, WeddingTemplate::Salon, now()->addDay()->timestamp)['update'];
        $answers = ['answers' => [['event_id' => 1, 'status' => 'attending']]];

        $this->withHeader('User-Agent', self::BROWSER)->put($update($tried), $answers)->assertRedirect();
        $this->actingAs($this->admin())->put($update($team), $answers)->assertRedirect();

        $this->assertNotNull($tried->fresh()?->demo_replied_at);
        $this->assertNull($team->fresh()?->demo_replied_at);
    }

    public function test_the_team_sees_who_opened_their_demo(): void
    {
        $opened = Partner::factory()->create(['name' => 'Aarehof']);
        $opened->forceFill([
            'demo_opens' => 3,
            'demo_first_opened_at' => '2026-12-01 09:00:00',
            'demo_last_opened_at' => '2026-12-02 14:05:00',
            'demo_replied_at' => '2026-12-02 14:07:00',
        ])->save();
        Partner::factory()->create(['name' => 'Bärengraben']);
        Partner::factory()->photographer()->create(['name' => 'Chris Foto']);

        $this->actingAs($this->admin())->get(route('admin.partners.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('partners.0.demo_seen.opens', 3)
                ->where('partners.0.demo_seen.first', fn (string $at) => str_starts_with($at, '2026-12-01T09:00:00'))
                ->where('partners.0.demo_seen.last', fn (string $at) => str_starts_with($at, '2026-12-02T14:05:00'))
                ->where('partners.0.demo_seen.replied', fn (string $at) => str_starts_with($at, '2026-12-02T14:07:00'))
                ->where('partners.1.demo_seen', ['opens' => 0, 'first' => null, 'last' => null, 'replied' => null])
                ->where('partners.2.demo_seen', null));
    }
}
