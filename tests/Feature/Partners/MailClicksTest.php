<?php

namespace Tests\Feature\Partners;

use App\Models\LinkVisit;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;
use PHPUnit\Framework\Attributes\DataProvider;
use Tests\TestCase;

/**
 * Clicks on plain hereby.ch links from pitch mails, «?von=<ref>» (spec
 * 2026-12-01-demo-opens): the browser reports them like a demo open, after
 * the page was on screen; scanners and the team don't count.
 */
class MailClicksTest extends TestCase
{
    use RefreshDatabase;

    private const BROWSER = 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/605.1.15 (KHTML, like Gecko) Version/18.1 Safari/605.1.15';

    private function visit(string $ref, string $userAgent = self::BROWSER): TestResponse
    {
        return $this->withHeader('User-Agent', $userAgent)->postJson(route('visits.store', ['von' => $ref]));
    }

    private function opens(string $ref): int
    {
        return (int) LinkVisit::query()->where('ref', $ref)->value('opens');
    }

    public function test_the_thirty_pitch_links_are_expected_and_unopened(): void
    {
        $this->assertSame(30, LinkVisit::query()->count());
        $this->assertSame(0, (int) LinkVisit::query()->sum('opens'));
        $this->assertTrue(LinkVisit::query()->where('ref', 'schloss-roggwil')->exists());
    }

    public function test_a_browser_that_shows_the_page_counts_once_per_session(): void
    {
        $this->travelTo('2026-12-02 09:30:00');

        $this->visit('wartegg')->assertNoContent();
        $this->travel(5)->minutes();
        $this->visit('wartegg')->assertNoContent();

        $visit = LinkVisit::query()->where('ref', 'wartegg')->sole();
        $this->assertSame(1, $visit->opens);
        $this->assertSame('2026-12-02 09:30:00', $visit->first_opened_at?->toDateTimeString());
        $this->assertSame('2026-12-02 09:35:00', $visit->last_opened_at?->toDateTimeString());

        $this->flushSession();
        $this->visit('wartegg')->assertNoContent();
        $this->assertSame(2, $this->opens('wartegg'));
    }

    public function test_a_ref_we_did_not_expect_is_still_noted(): void
    {
        $this->visit('newsletter-2027')->assertNoContent();

        $this->assertSame(1, $this->opens('newsletter-2027'));
    }

    public function test_the_team_and_machines_do_not_count(): void
    {
        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();

        $this->visit('seeburg', 'Mozilla/5.0 (X11; Linux x86_64) AppleWebKit/537.36 (KHTML, like Gecko) HeadlessChrome/131.0.0.0 Safari/537.36')->assertNoContent();
        $this->visit('seeburg', 'Microsoft Office Existence Discovery')->assertNoContent();
        $this->visit('seeburg', '')->assertNoContent();
        $this->actingAs($admin);
        $this->visit('seeburg')->assertNoContent();

        $this->assertSame(0, $this->opens('seeburg'));
    }

    public function test_opening_the_link_itself_records_nothing(): void
    {
        $this->withHeader('User-Agent', self::BROWSER)->get('/?von=habsburg')->assertOk();
        $this->call('HEAD', '/?von=habsburg', server: ['HTTP_USER_AGENT' => self::BROWSER])->assertOk();

        $this->assertSame(0, $this->opens('habsburg'));
    }

    /**
     * @return array<string, array{string}>
     */
    public static function badRefs(): array
    {
        return [
            'too short' => ['a'],
            'capitals' => ['Wartegg'],
            'a path' => ['../admin'],
            'spaces' => ['bad horn'],
            'too long' => [str_repeat('a', 61)],
        ];
    }

    #[DataProvider('badRefs')]
    public function test_only_plain_short_refs_are_taken(string $ref): void
    {
        $this->visit($ref)->assertUnprocessable();

        $this->assertSame(30, LinkVisit::query()->count());
    }

    public function test_the_team_sees_which_links_were_opened_newest_first(): void
    {
        LinkVisit::query()->where('ref', 'seerose')->update(['opens' => 1, 'first_opened_at' => '2026-12-01 10:00:00', 'last_opened_at' => '2026-12-01 10:00:00']);
        LinkVisit::query()->where('ref', 'guetsch')->update(['opens' => 2, 'first_opened_at' => '2026-12-01 08:00:00', 'last_opened_at' => '2026-12-02 11:00:00']);
        $admin = User::factory()->create();
        $admin->forceFill(['is_admin' => true])->save();

        $this->actingAs($admin)->get(route('admin.partners.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->has('link_visits', 30)
                ->where('link_visits.0.ref', 'guetsch')
                ->where('link_visits.0.opens', 2)
                ->where('link_visits.0.last', fn (string $at) => str_starts_with($at, '2026-12-02T11:00:00'))
                ->where('link_visits.1.ref', 'seerose')
                ->where('link_visits.2.opens', 0)
                ->where('link_visits.2.last', null));
    }
}
