<?php

namespace Tests\Feature;

use App\Models\FormerRebel;
use App\Models\FrProgramStatus;
use App\Models\Municipality;
use App\Models\User;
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
            ->assertSeeInOrder(['Registered FRs', 'Ongoing Reintegration', 'Completed 3 Months', 'Not Completed',
                'Program Status Analytics', 'Cases Requiring Attention', 'Former Rebels Location Map'])
            ->assertSee('Current statuses grouped by recorded program month')
            ->assertSee('id="programChart"', false)
            ->assertSee('id="mblrcData" data-analytics=', false)
            ->assertSee('id="frMap" data-locations=', false)
            ->assertSee('id="mapSearch"', false)
            ->assertSeeInOrder(['All Statuses', 'Not-Started', 'On-going', 'Completed'])
            ->assertDontSee('overallChart')
            ->assertDontSee('Left the program')
            ->assertDontSee('new Chart(', false);

        $this->assertSame(4, substr_count($page->getContent(), 'data-summary='));
        $this->assertSame(1, substr_count($page->getContent(), 'id="programChart"'));
    }

    public function test_current_statuses_are_counted_once_in_their_recorded_month(): void
    {
        $this->program('FR-OLD', 'Completed', '2026-07-31');
        $this->program('FR-START', 'Not-Started', '2026-08-01');
        $this->program('FR-ONGOING', 'On-going', '2026-12-31', 'Retained past reason');
        $this->program('FR-COMPLETED', 'Completed', '2027-01-01');
        $updated = $this->program('FR-RECLASSIFIED', 'Completed', '2026-10-01', 'Changed circumstances');
        $updated->update(['reintegration_status' => FrProgramStatus::NOT_COMPLETED, 'reintegration_date' => '2027-02-01']);
        $this->program('FR-DATE-MISSING', FrProgramStatus::NOT_COMPLETED, null, 'Undated reason');
        $this->program('FR-FUTURE', 'On-going', '2027-03-01');

        $this->getJson(route('mblrc.analytics'))->assertOk()->assertExactJson([
            'labels' => ['Aug 2026', 'Sep 2026', 'Oct 2026', 'Nov 2026', 'Dec 2026', 'Jan 2027', 'Feb 2027'],
            'month_names' => ['August 2026', 'September 2026', 'October 2026', 'November 2026', 'December 2026', 'January 2027', 'February 2027'],
            'program' => [
                'not_started' => [1, 0, 0, 0, 0, 0, 0],
                'ongoing' => [0, 0, 0, 0, 1, 0, 0],
                'completed' => [0, 0, 0, 0, 0, 1, 0],
                'not_completed' => [0, 0, 0, 0, 0, 0, 1],
            ],
            'status_labels' => ['not_started' => 'Not-Started', 'ongoing' => 'On-going', 'completed' => 'Completed', 'not_completed' => 'Not Completed'],
            'reasons' => [[], [], [], [], [], [], [['label' => 'Changed circumstances', 'count' => 1]]],
            'empty_message' => null,
        ]);

        $this->get(route('mblrc.dashboard'))->assertViewHas('stats', [
            'registered' => 7, 'ongoing' => 2, 'completed' => 2, 'not_completed' => 2,
        ]);

        $this->travelTo(now()->addMonth());
        $this->getJson(route('mblrc.analytics'))->assertJsonPath('labels.0', 'Sep 2026')->assertJsonPath('labels.6', 'Mar 2027');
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
            ->assertJsonPath('program.not_completed.6', 11)
            ->assertJsonPath('program.ongoing.6', 1)
            ->assertJsonPath('reasons.6', [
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

    public function test_empty_and_undated_programs_keep_seven_zero_months(): void
    {
        $this->formerRebel('FR-REGISTERED');
        $this->getJson(route('mblrc.analytics'))
            ->assertJsonPath('empty_message', 'No reintegration records available for this period.')
            ->assertJsonCount(7, 'labels')
            ->assertJsonPath('program.not_completed', array_fill(0, 7, 0));

        $this->program('FR-UNDATED', 'Not-Started', null);
        $response = $this->getJson(route('mblrc.analytics'))->assertOk()
            ->assertJsonPath('empty_message', 'No program statuses have a recorded date in these months.')
            ->assertJsonPath('reasons', array_fill(0, 7, []));

        foreach ($response->json('program') as $series) {
            $this->assertSame(array_fill(0, 7, 0), $series);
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

        $page = $this->get(route('mblrc.dashboard'))->assertOk()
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

        $this->getJson(route('mblrc.fr.locations'))->assertOk()->assertExactJson([[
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

    private function program(string $reference, string $status, ?string $date, ?string $reason = null): FrProgramStatus
    {
        return $this->formerRebel($reference)->programStatus()->create([
            'reintegration_status' => $status, 'reintegration_date' => $date, 'non_completion_reason' => $reason,
        ]);
    }

    private function formerRebel(string $reference, array $attributes = []): FormerRebel
    {
        return FormerRebel::query()->create($attributes + [
            'classified_id' => $reference, 'firstname' => 'FR', 'lastname' => 'Fixture', 'status' => 'Active',
        ]);
    }
}
