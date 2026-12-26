<?php

namespace Tests\Feature;

use App\Models\FormerRebel;
use App\Models\FrProgramStatus;
use App\Models\Municipality;
use App\Models\User;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MblrcDashboardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(now()->setDate(2027, 2, 12)->startOfDay());
        $this->actingAs(User::factory()->role('mblrc')->create());
    }

    public function test_dashboard_renders_four_cards_the_original_chart_and_the_map(): void
    {
        $this->program('FR-ONGOING', 'On-going', '2027-01-25');
        $this->program('FR-COMPLETED', 'Completed', '2027-02-01');
        $this->program('FR-NONCOMPLETION', FrProgramStatus::NOT_COMPLETED, '2027-02-01', 'Left the program');
        $this->program('FR-START', 'Not-Started', '2027-02-01');
        $this->formerRebel('FR-NO-PROGRAM');

        $page = $this->get(route('mblrc.dashboard'))->assertOk()
            ->assertViewHas('stats', ['registered' => 5, 'ongoing' => 1, 'completed' => 1, 'not_completed' => 1])
            ->assertViewHas('reportingYears', [2027])
            ->assertSeeInOrder(['Former Rebels', 'Reporting Year', 'Registered Former Rebels', 'Ongoing Reintegration',
                'Completed 3 Months', 'Not Completed', 'Program Status Analytics', 'Former Rebels Location Map', 'Cases Requiring Attention'])
            ->assertSee('MBRLC — Mindanao Baptist Rural Learning Center Dashboard')
            ->assertDontSee('Municipal Balik-Loob Reintegration Center')
            ->assertSee('Latest recorded program statuses by month.')
            ->assertSee('Latest recorded outcomes')
            ->assertSee('id="programChart"', false)
            ->assertSee('id="mblrcData" data-analytics="'.route('mblrc.analytics', ['chart_year' => 2027]).'"', false)
            ->assertSee('id="frMap" data-locations="'.route('mblrc.fr.locations').'"', false)
            ->assertSee('id="mapSearch"', false)
            ->assertSeeInOrder(['All Statuses', 'Not-Started', 'On-going', 'Completed'])
            ->assertDontSee('overallChart')
            ->assertDontSee('Left the program')
            ->assertDontSee('new Chart(', false);

        $this->assertSame(4, substr_count($page->getContent(), 'data-summary='));
        $this->assertSame(1, substr_count($page->getContent(), 'id="programChart"'));
        $this->assertSame(5, substr_count($page->getContent(), '>As of 2027</p>'));

        $document = new DOMDocument;
        $document->loadHTML($page->getContent(), LIBXML_NOERROR | LIBXML_NOWARNING);
        $xpath = new DOMXPath($document);
        $this->assertSame(1, $xpath->query('//form[@method="get"]/label[@for="mblrc-reporting-year"]')->length);
        $this->assertSame(1, $xpath->query('//select[@id="mblrc-reporting-year" and @name="chart_year"]')->length);
        $this->assertSame(1, $xpath->query('//a[normalize-space(.)="See More"]')->length);
        $links = $xpath->query('//header[div/h2[@id="program-analytics-heading"]]/a[normalize-space(.)="See More"]');
        $this->assertSame(1, $links->length);
        $this->assertSame(route('mblrc.fr.index'), $links->item(0)->getAttribute('href'));
        $this->assertFalse($links->item(0)->hasAttribute('target'));
        $this->assertSame(1, $xpath->query('//section[@aria-labelledby="former-rebels-map-heading"]/following-sibling::*[1][self::section[@aria-labelledby="program-attention-heading"]]')->length);
        $this->get(route('mblrc.fr.index'))->assertOk();
    }

    public function test_current_statuses_are_counted_once_in_their_recorded_month(): void
    {
        $this->program('FR-OLD', 'Completed', '2026-07-31', registeredAt: '2025-12-31');
        $this->program('FR-START', 'Not-Started', '2026-08-01', registeredAt: '2026-08-01');
        $this->program('FR-ONGOING', 'On-going', '2026-12-31', 'Retained past reason', '2026-11-12');
        $this->program('FR-COMPLETED', 'Completed', '2027-01-01', registeredAt: '2026-12-31');
        $updated = $this->program('FR-RECLASSIFIED', 'Completed', '2026-10-01', 'Changed circumstances', '2026-06-01');
        $updated->update(['reintegration_status' => FrProgramStatus::NOT_COMPLETED, 'reintegration_date' => '2027-02-01']);
        $this->program('FR-DATE-MISSING', FrProgramStatus::NOT_COMPLETED, null, 'Undated reason', registeredAt: null);
        $this->program('FR-FUTURE', 'On-going', '2027-03-01', registeredAt: '2027-02-12');
        $this->program('FR-TOMORROW', 'Completed', '2027-02-13', registeredAt: '2027-02-13');
        $this->program('FR-PROGRAM-DATE-ONLY', 'Not-Started', '2024-03-31', registeredAt: null);

        $future = array_fill(0, 10, null);
        $this->getJson(route('mblrc.analytics'))->assertOk()->assertExactJson([
            'labels' => ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'],
            'month_names' => ['January 2027', 'February 2027', 'March 2027', 'April 2027', 'May 2027', 'June 2027',
                'July 2027', 'August 2027', 'September 2027', 'October 2027', 'November 2027', 'December 2027'],
            'program' => [
                'not_started' => [0, 0, ...$future],
                'ongoing' => [0, 0, ...$future],
                'completed' => [1, 0, ...$future],
                'not_completed' => [0, 1, ...$future],
            ],
            'status_labels' => ['not_started' => 'Not-Started', 'ongoing' => 'On-going', 'completed' => 'Completed', 'not_completed' => 'Not Completed'],
            'reasons' => [[], [['label' => 'Changed circumstances', 'count' => 1]], ...array_fill(0, 10, [])],
            'empty_message' => null,
        ]);

        $this->get(route('mblrc.dashboard'))->assertViewHas('stats', [
            'registered' => 1, 'ongoing' => 2, 'completed' => 1, 'not_completed' => 1,
        ])->assertViewHas('reportingYears', [2027, 2026, 2025, 2024]);

        $query = ['chart_year' => 2026];
        $past = $this->get(route('mblrc.dashboard', $query))->assertOk()
            ->assertViewHas('stats', ['registered' => 4, 'ongoing' => null, 'completed' => 1, 'not_completed' => 0])
            ->assertSee('value="2026" selected', false)
            ->assertSee('Unavailable')
            ->assertSee('Historical statuses were not retained.')
            ->assertSee(route('mblrc.analytics', $query), false);
        $this->assertSame(5, substr_count($past->getContent(), '>As of 2026</p>'));
        $this->getJson(route('mblrc.analytics', $query))->assertOk()
            ->assertJsonPath('program.not_started', [...array_fill(0, 7, 0), 1, 0, 0, 0, 0])
            ->assertJsonPath('program.ongoing', [...array_fill(0, 11, 0), 1])
            ->assertJsonPath('program.completed', [...array_fill(0, 6, 0), 1, 0, 0, 0, 0, 0])
            ->assertJsonPath('program.not_completed', array_fill(0, 12, 0));

        foreach (['wrong', '2023', '2028', ['2026']] as $invalid) {
            $this->get(route('mblrc.dashboard', ['chart_year' => $invalid]))->assertOk()->assertViewHas('reportingYear', 2027);
            $this->getJson(route('mblrc.analytics', ['chart_year' => $invalid]))->assertOk()
                ->assertJsonPath('month_names.0', 'January 2027');
        }
    }

    public function test_shared_account_displays_use_the_official_institution_name(): void
    {
        $label = 'MBRLC — Mindanao Baptist Rural Learning Center';
        $this->get(route('profile.edit'))->assertOk()
            ->assertSee($label)
            ->assertSee('href="'.route('mblrc.dashboard').'"', false)
            ->assertDontSee('Municipal Balik-Loob Reintegration Center');

        $administrator = User::factory()->role('super_admin')->create();
        $this->actingAs($administrator)->get(route('super_admin.users.index', ['role' => 'mblrc']))->assertOk()
            ->assertSee($label)
            ->assertDontSee('Municipal Balik-Loob Reintegration Center');
        $this->get(route('chat.index'))->assertOk()
            ->assertSee('Mindanao Baptist Rural Learning Center')
            ->assertDontSee('Municipal Balik-Loob Reintegration Center');
    }

    public function test_tooltip_payload_groups_saved_reasons_and_limits_detail(): void
    {
        $reasons = ['Withdrew', '  Withdrew  ', 'Withdrew', '<b>Moved</b>', ' <b>Moved</b> ', 'Family responsibilities',
            'Family responsibilities', 'Relocated', 'Schedule conflict', " \t ", null];
        foreach ($reasons as $i => $reason) {
            $this->program('FR-'.$i, FrProgramStatus::NOT_COMPLETED, '2027-02-01', $reason);
        }
        $this->program('FR-LONG', FrProgramStatus::NOT_COMPLETED, '2027-01-07', str_repeat('a', 140).' Sensitive ending');
        $this->program('FR-ONGOING', 'On-going', '2027-02-01', 'Retained reason');

        $response = $this->getJson(route('mblrc.analytics'))->assertOk()
            ->assertJsonPath('program.not_completed.1', 11)
            ->assertJsonPath('program.ongoing.1', 1)
            ->assertJsonPath('reasons.1', [
                ['label' => 'Withdrew', 'count' => 3],
                ['label' => '<b>Moved</b>', 'count' => 2],
                ['label' => 'Family responsibilities', 'count' => 2],
                ['label' => 'Reason not recorded', 'count' => 2],
                ['label' => 'Other recorded reasons', 'count' => 2],
            ])
            ->assertDontSee('<b>Moved</b>', false)
            ->assertDontSee('Retained reason', false)
            ->assertDontSee('Sensitive ending', false)
            ->assertDontSee('FR-ONGOING', false)
            ->assertDontSee('former_rebel_id', false);
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
    }

    public function test_empty_and_undated_programs_keep_elapsed_months_at_zero(): void
    {
        $this->formerRebel('FR-REGISTERED');
        $this->getJson(route('mblrc.analytics'))
            ->assertJsonPath('empty_message', 'No reintegration records available for this period.')
            ->assertJsonCount(12, 'labels')
            ->assertJsonPath('program.not_completed', [0, 0, ...array_fill(0, 10, null)]);

        $this->program('FR-UNDATED', 'Not-Started', null);
        $response = $this->getJson(route('mblrc.analytics'))->assertOk()
            ->assertJsonPath('empty_message', 'No program statuses have a recorded date in this reporting period.')
            ->assertJsonPath('reasons', array_fill(0, 12, []));

        foreach ($response->json('program') as $series) {
            $this->assertSame([0, 0, ...array_fill(0, 10, null)], $series);
        }
    }

    public function test_attention_is_prioritized_limited_and_read_only(): void
    {
        $this->program('FR-NOT-STARTED', 'Not-Started', null);
        $this->program('FR-MISSING-REASON', FrProgramStatus::NOT_COMPLETED, '2027-02-10');
        $this->program('FR-NEAR', 'On-going', '2026-11-26');
        $this->program('FR-DUE-TODAY', 'On-going', '2026-11-12');
        $overdue = $this->program('FR-LATEST-OVERDUE', 'On-going', '2026-11-11');
        $this->program('FR-EARLIEST-OVERDUE', 'On-going', '2026-10-31');
        $this->program('FR-TOO-EARLY', 'On-going', '2026-11-27');
        $this->program('FR-HAS-REASON', FrProgramStatus::NOT_COMPLETED, '2027-02-10', 'Confidential reason');

        $page = $this->get(route('mblrc.dashboard', ['chart_year' => 2026]))->assertOk()
            ->assertViewHas('reportingYear', 2026)
            ->assertSeeInOrder(['FR-EARLIEST-OVERDUE', 'FR-LATEST-OVERDUE', 'FR-DUE-TODAY', 'FR-NEAR', 'FR-MISSING-REASON'])
            ->assertSee('Estimated due Jan 31, 2027')
            ->assertSee('Nearing estimated completion')
            ->assertSee('Reason not recorded')
            ->assertDontSee('FR-TOO-EARLY')
            ->assertDontSee('FR-NOT-STARTED')
            ->assertDontSee('Confidential reason');

        $this->assertSame(5, substr_count($page->getContent(), 'data-attention-case'));
        $this->assertSame('On-going', $overdue->fresh()->reintegration_status);
        $this->assertDatabaseCount('fr_program_statuses', 8);

        $overdue->delete();
        $this->get(route('mblrc.dashboard'))->assertSeeInOrder(['FR-MISSING-REASON', 'FR-NOT-STARTED', 'Program date missing', 'Review program start']);
    }

    public function test_map_payload_preserves_markers_filters_and_profile_links(): void
    {
        $marker = $this->formerRebel('FR-MAPPED', [
            'firstname' => 'Map', 'lastname' => 'Fixture', 'placement_address' => 'Example Street',
            'latitude' => 6.6, 'longitude' => 125.3, 'status' => 'Active', 'batch_year' => '2026', 'occupation' => 'Farmer',
        ]);
        $marker->programStatus()->create(['reintegration_status' => FrProgramStatus::NOT_COMPLETED, 'non_completion_reason' => 'Private']);
        $this->formerRebel('FR-UNMAPPED', ['latitude' => 6.8]);

        $this->getJson(route('mblrc.fr.locations', ['chart_year' => 2024]))->assertOk()->assertExactJson([[
            'id' => $marker->id, 'name' => 'Map Fixture', 'address' => 'Example Street',
            'lat' => 6.6, 'lng' => 125.3, 'status' => 'Active', 'batch' => '2026', 'occupation' => 'Farmer',
            'url' => route('mblrc.fr.show', $marker),
        ]]);
    }

    public function test_other_roles_and_guests_cannot_access_analytics_or_locations(): void
    {
        $municipality = Municipality::query()->create(['name' => 'Fixture Municipality']);
        $this->program('FR-RESTRICTED', FrProgramStatus::NOT_COMPLETED, '2027-02-02', 'Confidential reason');

        $this->actingAs(User::factory()->role('lgu')->create(['municipality_id' => $municipality->id]));
        foreach (['mblrc.dashboard', 'mblrc.analytics', 'mblrc.fr.locations'] as $route) {
            $this->getJson(route($route))->assertForbidden()->assertDontSee('Confidential reason');
        }

        auth()->forgetGuards();
        foreach (['mblrc.dashboard', 'mblrc.analytics', 'mblrc.fr.locations'] as $route) {
            $this->getJson(route($route))->assertUnauthorized();
        }
    }

    private function program(string $reference, string $status, ?string $date, ?string $reason = null, ?string $registeredAt = '2027-02-12'): FrProgramStatus
    {
        return $this->formerRebel($reference, ['registered_at' => $registeredAt])->programStatus()->create([
            'reintegration_status' => $status, 'reintegration_date' => $date, 'non_completion_reason' => $reason,
        ]);
    }

    private function formerRebel(string $reference, array $attributes = []): FormerRebel
    {
        return FormerRebel::query()->create($attributes + [
            'classified_id' => $reference, 'firstname' => 'FR', 'lastname' => 'Fixture', 'status' => 'Active',
            'registered_at' => now()->toDateString(),
        ]);
    }
}
