<?php

namespace Tests\Feature;

use App\Models\Barangay;
use App\Models\GovAgency;
use App\Models\Implementation;
use App\Models\ImplementationPlan;
use App\Models\Municipality;
use App\Models\RcspActivity;
use App\Models\RcspBarangay;
use App\Models\RcspPhase;
use App\Models\User;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LguDashboardTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private User $outsider;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(now()->setDate(2026, 6, 15)->setTime(12, 0));
        $this->owner = User::factory()->lgu(Municipality::create(['name' => 'Sulop'])->id)->create();
        $this->outsider = User::factory()->lgu(Municipality::create(['name' => 'Matanao'])->id)->create();
    }

    public function test_current_snapshot_historical_snapshot_and_dated_events_stay_distinct(): void
    {
        $phaseFive = $this->barangay('Phase Five Barangay', '2025-11-01', 'Ongoing', 5);
        $this->recordHistory($phaseFive, '2025-11-02', array_fill(0, 5, '2025-12-31 23:59:59'));
        $completed = $this->barangay('Finished Barangay', '2025-10-01', 'Completed', 6);
        $this->recordHistory($completed, '2025-10-02', [...array_fill(0, 5, '2025-11-01'), '2026-04-05']);
        $prePlanning = $this->barangay('Pre-Planning Barangay', '2026-02-01', 'Ongoing', 0);
        $this->recordHistory($prePlanning, '2026-02-02', []);
        $this->barangay('Never Started Barangay', '2026-03-01', 'Pending', 0);
        $this->barangay('Imported Completed Barangay', '2025-09-01', 'Completed', 6, documented: false);
        $inconsistent = $this->barangay('Unconfirmed Barangay', '2026-04-01', 'Completed', 5);
        $inconsistent->phaseStatus->update(['phase2_completed' => false]);
        $this->barangay('Future Same Day Barangay', '2026-06-15 12:01:00', 'Pending', 0);
        $this->barangay('Other Municipality Barangay', '2022-01-01', 'Completed', 6, $this->outsider);

        $current = $this->actingAs($this->owner)->get(route('lgu.dashboard'))->assertOk()
            ->assertViewHas('stats', [
                'completed_barangays' => 2, 'incomplete_barangays' => 3, 'completed_plans' => null, 'ongoing_plans' => 0,
            ])->assertViewHas('reportingYears', [2026, 2025])
            ->assertSee('5 barangays covered. 1 unavailable.')
            ->assertSee('2 possible completions')
            ->assertDontSee('Other Municipality Barangay');
        $chart = $current->viewData('charts');
        $this->assertSame([2, null, null, null, null, 1], $chart['phases']);
        $this->assertSame([0, 1, 1, 1, 0, 0, ...array_fill(0, 6, null)], $chart['registered']);
        $this->assertSame([null, null, null, 1, ...array_fill(0, 8, null)], $chart['completed']);

        $past = $this->get(route('lgu.dashboard', ['chart_year' => 2025]))->assertOk()
            ->assertViewHas('stats', [
                'completed_barangays' => null, 'incomplete_barangays' => 2, 'completed_plans' => null, 'ongoing_plans' => null,
            ])->assertSee('value="2025" selected', false)
            ->assertSee('2 barangays covered. 1 unavailable.');
        $this->assertSame([null, null, null, null, null, 2], $past->viewData('charts')['phases']);
        $this->assertSame([...array_fill(0, 8, 0), 1, 1, 1, 0], $past->viewData('charts')['registered']);
        $this->assertSame([...array_fill(0, 8, 0), ...array_fill(0, 4, null)], $past->viewData('charts')['completed']);

        foreach (['2022', '2027', 'invalid', ['2025']] as $value) {
            $this->get(route('lgu.dashboard', ['chart_year' => $value]))->assertOk()->assertViewHas('reportingYear', 2026);
        }
    }

    public function test_phase_distribution_counts_each_active_phase_once(): void
    {
        foreach (range(1, 5) as $phase) {
            $active = $this->barangay('Active Phase '.$phase, '2026-03-01', 'Ongoing', $phase, documented: false);
            $active->phaseStatus()->delete();
        }
        $this->barangay('Pre-Planning', '2026-03-01', 'Ongoing', 0, documented: false);
        $this->barangay('Newly Registered', '2026-03-01', 'Pending', 0);
        $this->barangay('All Phases Completed', '2026-03-01', 'Completed', 6, documented: false);

        $page = $this->actingAs($this->owner)->get(route('lgu.dashboard'))->assertOk()
            ->assertViewHas('stats', [
                'completed_barangays' => 1, 'incomplete_barangays' => 7, 'completed_plans' => null, 'ongoing_plans' => 0,
            ]);
        $this->assertSame([2, 1, 1, 1, 1, 1], $page->viewData('charts')['phases']);
    }

    public function test_unknown_history_is_blank_but_a_known_empty_population_is_zero(): void
    {
        $this->barangay('Undocumented Barangay', '2025-02-01', 'Ongoing', 1, documented: false);

        $past = $this->actingAs($this->owner)->get(route('lgu.dashboard', ['chart_year' => 2025]))->assertOk()
            ->assertViewHas('stats', [
                'completed_barangays' => null, 'incomplete_barangays' => null, 'completed_plans' => null, 'ongoing_plans' => null,
            ])->assertSee('Active phase counts are unavailable.');
        $chart = $past->viewData('charts');
        $this->assertSame(array_fill(0, 6, null), $chart['phases']);
        $this->assertSame([0, 1, ...array_fill(0, 10, 0)], $chart['registered']);
        $this->assertSame(array_fill(0, 12, 0), $chart['completed']);
    }

    public function test_barangay_events_are_counted_once_and_can_share_a_month(): void
    {
        $this->travelTo(now()->setDate(2026, 9, 20));
        $registeredInJanuary = [
            'First Barangay' => '2026-03-04',
            'Second Barangay' => '2026-06-15',
            'Third Barangay' => '2026-06-16',
            'Fourth Barangay' => '2026-09-01',
        ];
        foreach ($registeredInJanuary as $name => $completion) {
            $barangay = $this->barangay($name, '2026-01-01', 'Completed', 6);
            $this->recordHistory($barangay, '2026-01-02', [...array_fill(0, 5, '2026-01-17'), $completion]);
        }
        $priorIntake = $this->barangay('Prior Year Intake', '2025-11-01', 'Completed', 6);
        $priorIntake->phaseStatus()->delete();
        $priorIntake->phaseTransitions()->create(['from_phase' => 5, 'to_phase' => null, 'advanced_at' => '2026-01-05']);
        $sameMonth = $this->barangay('Same Month Intake', '2026-07-01', 'Completed', 6);
        $this->recordHistory($sameMonth, '2026-07-01', [...array_fill(0, 5, '2026-07-10'), '2026-07-22']);
        $phaseFive = $this->barangay('Entered Phase Five', '2025-12-01', 'Ongoing', 5);
        $this->recordHistory($phaseFive, '2025-12-02', array_fill(0, 5, '2026-02-02'));

        $chart = $this->actingAs($this->owner)->get(route('lgu.dashboard'))->assertOk()->viewData('charts');
        $this->assertSame([4, 0, 0, 0, 0, 0, 1, 0, 0, null, null, null], $chart['registered']);
        $this->assertSame([1, 0, 1, 0, 0, 2, 1, 0, 1, null, null, null], $chart['completed']);
        $this->assertSame([0, 0, 0, 0, 0, 1], $chart['phases']);
        $this->assertArrayNotHasKey('ongoing', $chart);
    }

    public function test_missing_registration_dates_leave_unconfirmed_months_blank(): void
    {
        $this->barangay('Undated Intake', null, 'Pending', 0, documented: false);
        $this->barangay('Dated Intake', '2026-02-09', 'Pending', 0);

        $page = $this->actingAs($this->owner)->get(route('lgu.dashboard'))->assertOk()
            ->assertSee('Missing reliable dates for 1')
            ->assertSee('registration and');
        $this->assertSame([null, 1, ...array_fill(0, 10, null)], $page->viewData('charts')['registered']);
        $this->assertSame([0, 0, 0, 0, 0, 0, ...array_fill(0, 6, null)], $page->viewData('charts')['completed']);
    }

    public function test_plan_creations_use_implan_records_without_fabricating_completed_plans(): void
    {
        $peer = User::factory()->lgu($this->owner->municipality_id)->create();
        $parent = ImplementationPlan::create(['lgu_user_id' => $this->owner->id, 'status' => 'verified']);
        $plan = $this->plan('Live Implementation Plan', '2026-01-04', 'ongoing', [
            'uploaded_at' => '2025-09-01', 'implementation_plan_id' => $parent->id,
        ]);
        $this->plan('Imported Implementation Plan', null, 'verified', ['uploaded_at' => '2025-07-07']);
        $this->plan('Other Municipality Plan', '2021-04-01', 'ongoing', owner: $this->outsider);
        $this->plan('Future Implementation Plan', '2026-06-15 12:01:00');
        $this->plan('Peer Plan', '2026-03-10', 'ongoing', owner: $peer);
        $this->plan('Undated Implementation Plan', null);
        $this->plan('Deleted Implementation Plan', '2026-04-12')->delete();
        foreach (['First Agency', 'Second Agency'] as $index => $name) {
            $agency = GovAgency::create(['name' => $name, 'acronym' => 'AG'.$index]);
            $plan->responses()->create(['gov_agency_id' => $agency->id, 'response_status' => 'accepted']);
        }

        $page = $this->actingAs($this->owner)->get(route('lgu.dashboard'))->assertOk()
            ->assertViewHas('stats', [
                'completed_barangays' => 0, 'incomplete_barangays' => 0, 'completed_plans' => null, 'ongoing_plans' => 2,
            ])->assertViewHas('reportingYears', [2026, 2025])
            ->assertSee('Implementation Plan Creations')
            ->assertSeeInOrder(['Total Created Implementation Plans', '>2</dd>'], false)
            ->assertDontSee('Completed Implementation Plans')
            ->assertDontSee('Completion data is unavailable.')
            ->assertDontSee('Other Municipality Plan');
        $this->assertSame([1, 0, 1, 0, 0, 0, ...array_fill(0, 6, null)], $page->viewData('charts')['created']);
        $past = $this->get(route('lgu.dashboard', ['chart_year' => 2025]))->assertOk()
            ->assertSeeInOrder(['Total Created Implementation Plans', '>1</dd>'], false)
            ->assertDontSee('Completed Implementation Plans')
            ->assertDontSee('Completion data is unavailable.');
        $this->assertSame([0, 0, 0, 0, 0, 0, 1, 0, 0, 0, 0, 0], $past->viewData('charts')['created']);
        $this->assertNull($past->viewData('stats')['ongoing_plans']);
        $this->assertNull($past->viewData('stats')['completed_plans']);
    }

    public function test_attention_uses_latest_current_phase_submissions_and_owned_plan_actions(): void
    {
        $agency = GovAgency::create(['name' => 'Responsible Agency', 'acronym' => 'RA']);
        $returned = $this->barangay('Returned Barangay', '2025-01-01', 'Ongoing', 0);
        $activity = $this->activity($returned, 'Returned');
        $this->submit($returned, $activity, '2026-05-01', 'disapproved', 1);
        $this->submit($returned, $activity, '2026-05-02', 'to be complied', 2);
        $this->submit($returned, $this->activity($returned, 'Replacement'), '2026-05-03', 'to be conducted', 1);
        $replaced = $this->barangay('Resubmitted Barangay', '2025-01-01', 'Ongoing', 0);
        $corrected = $this->activity($replaced, 'Corrected');
        $this->submit($replaced, $corrected, '2026-05-01', 'disapproved', 1);
        $this->submit($replaced, $corrected, '2026-05-03', 'submitted', 2);
        $missing = $this->barangay('Missing Activity Barangay', '2025-01-01', 'Ongoing', 0);
        $this->activity($missing, 'Still required');
        $pending = $this->barangay('Not Started Barangay', '2025-01-01', 'Pending', 0);
        $this->activity($pending, 'Future work');
        $rejected = $this->plan('Rejected Plan', '2026-03-01', 'submitted', ['agencies' => [$agency->id]]);
        $rejected->responses()->create(['gov_agency_id' => $agency->id, 'response_status' => 'rejected']);
        $draft = $this->plan('Draft Plan', '2026-06-01');
        $unassigned = $this->plan('Unassigned Rejection Plan', '2026-03-01', 'submitted');
        $unassigned->responses()->create(['gov_agency_id' => $agency->id, 'response_status' => 'rejected']);
        $peer = User::factory()->lgu($this->owner->municipality_id)->create();
        $this->plan('Peer Draft', '2026-06-01', owner: $peer);
        $this->plan('Foreign Draft', '2026-06-01', owner: $this->outsider);

        $page = $this->actingAs($this->owner)->get(route('lgu.dashboard', ['chart_year' => 2025]))->assertOk();
        $this->assertSame(['Returned Barangay', 'Rejected Plan', 'Missing Activity Barangay', 'Draft Plan'], $page->viewData('attention')->pluck('name')->all());
        $page->assertSee('Conduct the returned activity')
            ->assertSee(route('lgu.monitoring.show', $returned), false)
            ->assertSee(route('lgu.implan.show', $draft), false)
            ->assertDontSee('Resubmitted Barangay')
            ->assertDontSee('Peer Draft')
            ->assertDontSee('Foreign Draft');
    }

    public function test_dashboard_preserves_navigation_and_denies_accounts_without_a_municipality(): void
    {
        $page = $this->actingAs($this->owner)->get(route('lgu.dashboard'))->assertOk()
            ->assertSeeInOrder(['Reporting Year', 'Completed Retooled Community Support Program Barangays',
                'Retooled Community Support Program Barangay Progress Distribution', 'Registered versus Completed Retooled Community Support Program Barangays',
                'Implementation Plan Creations', 'Cases Requiring Attention'])
            ->assertSee('No barangays are assigned to an active phase at the reporting cutoff.')
            ->assertDontSee('Monthly')
            ->assertDontSee('Recent Activity')
            ->assertDontSee('Recent Document Submissions')
            ->assertSee('id="notificationDropdown"', false)
            ->assertSee('No cases currently require attention.');
        $document = new DOMDocument;
        $document->loadHTML($page->getContent(), LIBXML_NOERROR | LIBXML_NOWARNING);
        $xpath = new DOMXPath($document);
        $cards = $xpath->query('//*[@data-allshield-summary-grid]/*[@data-allshield-summary]');
        $icons = ['mdi-map-marker-check', 'mdi-map-marker-radius', 'mdi-clipboard-text-outline'];
        $tones = ['green', 'amber', 'purple'];
        $iconStyles = file_get_contents(public_path('assets/vendors/mdi/css/materialdesignicons.min.css'));
        $this->assertSame(3, $cards->length);
        foreach ($cards as $index => $card) {
            $icon = $xpath->query('./*[@data-summary-header]//*[@data-summary-icon]/i', $card)->item(0);
            $this->assertNotNull($icon);
            $this->assertSame('mdi '.$icons[$index], $icon->getAttribute('class'));
            $this->assertStringContainsString('.'.$icons[$index].'::before{content:', $iconStyles);
            $this->assertSame($tones[$index], $card->getAttribute('data-allshield-summary'));
            $this->assertSame(1, $xpath->query('./*[@data-summary-value]/following-sibling::*[1][normalize-space(.)="As of 2026"]', $card)->length);
            $this->assertSame(1, $xpath->query('./p[@data-summary-note]/following-sibling::div[@data-summary-note]', $card)->length);
            $this->assertSame('0', trim($xpath->query('./*[@data-summary-value]', $card)->item(0)->textContent));
        }
        $this->assertSame(6, $xpath->query('//p[normalize-space(.)="As of 2026"]')->length);
        $this->assertSame(1, $xpath->query('//form[@method="get"]/label[@for="lgu-reporting-year"]')->length);
        $this->assertSame(3, $xpath->query('//a[normalize-space(.)="See More"]')->length);
        $this->assertSame(0, $xpath->query('//*[@data-allshield-summary-grid]//a[normalize-space(.)="See More"]')->length);
        foreach (['phases' => 'lgu.rcsp.index', 'barangays' => 'lgu.rcsp.index', 'plans' => 'lgu.implan.index'] as $key => $route) {
            $links = $xpath->query('//section[@data-chart-card="'.$key.'"]/header/a[normalize-space(.)="See More"]');
            $this->assertSame(1, $links->length);
            $this->assertSame(route($route), $links->item(0)->getAttribute('href'));
            $this->assertFalse($links->item(0)->hasAttribute('target'));
        }
        $this->get(route('lgu.rcsp.index'))->assertOk();
        $this->get(route('lgu.implan.index'))->assertOk();

        $this->actingAs(User::factory()->role('lgu')->create())->get(route('lgu.dashboard'))->assertForbidden();
        $this->actingAs(User::factory()->role('japic')->create())->get(route('lgu.dashboard'))->assertForbidden();
    }

    private function barangay(string $name, ?string $date, string $status, int $phase, ?User $owner = null, bool $documented = true): RcspBarangay
    {
        $owner ??= $this->owner;
        $barangay = Barangay::create(['name' => $name, 'municipality_id' => $owner->municipality_id]);
        $record = RcspBarangay::query()->forceCreate([
            'barangay_id' => $barangay->id, 'municipality_id' => $owner->municipality_id, 'status' => $status,
            'current_phase' => min($phase, 5), 'catalog_key' => $documented ? RcspPhase::CONFIGURABLE_CATALOG_KEY : null,
            'created_at' => $date,
        ]);
        $record->phaseStatus()->create(collect(range(0, 5))->mapWithKeys(fn (int $number) => ["phase{$number}_completed" => $number < $phase])->all());

        return $record;
    }

    private function recordHistory(RcspBarangay $barangay, string $start, array $dates): void
    {
        $this->submit($barangay, $this->activity($barangay, 'First activity'), $start, 'approved', 1);
        foreach ($dates as $number => $date) {
            $barangay->phaseTransitions()->create([
                'from_phase' => $number,
                'to_phase' => $number === 5 ? null : $number + 1,
                'advanced_at' => $date,
            ]);
        }
    }

    private function activity(RcspBarangay $barangay, string $description): RcspActivity
    {
        $phase = RcspPhase::where('catalog_key', RcspPhase::CONFIGURABLE_CATALOG_KEY)->where('number', 0)->sole();

        return $barangay->activities()->create([
            'rcsp_phase_id' => $phase->id, 'description' => $description, 'normalized_title' => RcspActivity::normalizeTitle($description),
        ]);
    }

    private function submit(RcspBarangay $barangay, RcspActivity $activity, string $date, string $status, int $version): void
    {
        $barangay->forms()->create([
            'lgu_user_id' => $this->owner->id, 'rcsp_phase_id' => $activity->rcsp_phase_id, 'rcsp_activity_id' => $activity->id,
            'submitted_at' => $date, 'reviewed_at' => $date, 'status' => $status, 'submission_version' => $version,
        ]);
    }

    private function plan(string $issues, ?string $created, string $status = 'not yet started', array $attributes = [], ?User $owner = null): Implementation
    {
        return Implementation::query()->forceCreate($attributes + [
            'lgu_user_id' => ($owner ?? $this->owner)->id, 'issues' => $issues, 'status' => $status, 'created_at' => $created,
        ]);
    }
}
