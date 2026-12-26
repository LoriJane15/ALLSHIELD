<?php

namespace Tests\Feature;

use App\Enums\Ib39CdrDocumentSource;
use App\Enums\Ib39CdrStatus;
use App\Enums\Ib39FeaComplianceStatus;
use App\Enums\Ib39FeaDocumentStatus;
use App\Enums\Ib39FeaUploadSlot;
use App\Enums\Ib39FrCategory;
use App\Enums\JapicCertificationStatus;
use App\Enums\PswdoEnrollmentDocumentType;
use App\Models\Barangay;
use App\Models\Ib39CdrFinalDocument;
use App\Models\Ib39CdrProcessing;
use App\Models\Ib39SurfacedFormerRebel;
use App\Models\InfestationRule;
use App\Models\JapicCertificationProcessing;
use App\Models\MapBarangay;
use App\Models\Municipality;
use App\Models\User;
use App\Services\Ib39FeaSynchronizationService;
use App\Services\Ib39SurfacedFormerRebelCancellationService;
use App\Services\RcspAreaHistoryService;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class Ib39DashboardAnalyticsTest extends TestCase
{
    use RefreshDatabase;

    private User $ib39;

    private Municipality $municipality;

    private Barangay $barangay;

    protected function setUp(): void
    {
        parent::setUp();

        $this->ib39 = User::factory()->role('39th_ib')->create();
        $this->municipality = Municipality::query()->create(['name' => 'Example Municipality']);
        $this->barangay = $this->barangay('Example Barangay');
        $this->travelTo(Carbon::parse('2026-12-10 12:00:00'));
        MapBarangay::forgetRuleCache();
    }

    protected function tearDown(): void
    {
        MapBarangay::forgetRuleCache();

        parent::tearDown();
    }

    public function test_empty_dashboard_renders_four_cards_and_four_charts_with_valid_json(): void
    {
        $response = $this->dashboard()
            ->assertSeeInOrder([
                'Reporting Year', 'Surfaced Former Rebels', 'Custodial Debriefing Reports Requiring Completion',
                'Currently Active Firearms, Explosives, and Ammunition Cases Opened in 2026', 'Konsolidado Barangays',
                'Monthly Former Rebel Registration Trend', 'Custodial Debriefing Report Status', 'Firearms, Explosives, and Ammunition Status',
                'Barangay Geographic Classification', 'Cases and Areas Requiring Attention',
            ])
            ->assertSee('No Custodial Debriefing Report records are available for 2026.')
            ->assertSee('No Firearms, Explosives, and Ammunition processing records are available for 2026.')
            ->assertSee('No registrations in 2026.')
            ->assertSee('No barangay classifications are available as of 2026.')
            ->assertSee('No cases or areas require attention.')
            ->assertSee('class="nav-link" href="'.route('ib39.map').'" title="Area Map"', false)
            ->assertDontSee('Current status of cases opened in this year')
            ->assertDontSee('Latest recorded classifications')
            ->assertDontSee('Open Area Map')
            ->assertDontSee('ib39-fea-status-note', false)
            ->assertDontSee('ib39FullMap')
            ->assertDontSee('Classification Summary')
            ->assertDontSee('Reported Area FRs')
            ->assertDontSee('E-CLIP Case Stage');

        $this->assertSame(4, substr_count($response->getContent(), 'class="ib39-kpi"'));
        $this->assertSame(4, substr_count($response->getContent(), '<canvas data-ib39-chart='));
        $this->assertSame(1, substr_count($response->getContent(), 'href="'.route('ib39.map').'"'));
        $this->assertSame([0, 0, 0, 0], array_values($response->viewData('stats')));
        $filter = $response->viewData('reportingFilter');
        $this->assertSame([2026], $filter['years']);
        $this->assertSame(2026, $filter['year']);
        $response->assertSee('<form method="get" action="'.route('ib39.dashboard.reporting').'" class="ib39-reporting-filter"', false)
            ->assertSee('<label for="ib39-reporting-year">Reporting Year</label>', false)
            ->assertSee('id="ib39-reporting-year" name="chart_year"', false)
            ->assertSee('value="2026" selected', false)
            ->assertDontSee('name="month"', false);
        $this->assertSame(1, substr_count($response->getContent(), 'name="chart_year"'));
        $this->assertSame(1, substr_count($response->getContent(), '>Apply</button>'));
        $this->assertYearIndicators($response, 2026);

        $charts = $this->payload($response);
        $this->assertSame(array_fill_keys(['Pending', 'Ongoing', 'Completed'], array_fill(0, 12, 0)), $charts['cdr']['series']);
        $this->assertSame(array_fill(0, 6, 0), $charts['fea']['counts']);
        $this->assertSame(array_fill(0, 12, 0), $charts['registrations']['counts']);
        $this->assertSame(['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'], $charts['registrations']['labels']);
        $this->assertSame([0, 0, 0, 0], $charts['geography']['counts']);
        $this->assertSame([0, 0, 0, 0], $charts['geography']['percentages']);
        $this->assertSame(array_column(MapBarangay::legend(), 'color'), $charts['geography']['colors']);
    }

    public function test_chart_actions_link_to_the_existing_listings_in_the_same_tab(): void
    {
        $this->case('FR-CHART-ACTIONS', '2025-12-31');
        $response = $this->dashboard(['chart_year' => 2025])
            ->assertSee('value="2025" selected', false)
            ->assertDontSee('Current status of cases opened in this year')
            ->assertDontSee('Latest recorded classifications')
            ->assertDontSee('Open Area Map');
        $this->assertYearIndicators($response, 2025);

        $document = new DOMDocument;
        $document->loadHTML($response->getContent(), LIBXML_NOERROR | LIBXML_NOWARNING);
        $xpath = new DOMXPath($document);
        $this->assertCount(3, $xpath->query('//a[normalize-space(.)="See More"]'));

        foreach ([
            'cdr' => ['ib39.fr-profiles.index', 'Former Rebel Profiles'],
            'fea' => ['ib39.fea.index', 'Firearms, Explosives, and Ammunition Processing'],
            'geography' => ['ib39.areas.index', 'Area Management'],
        ] as $chart => [$destination, $label]) {
            $links = $xpath->query('//section[@aria-labelledby="ib39-'.$chart.'-heading"]/header/a[normalize-space(.)="See More"]');
            $this->assertCount(1, $links);
            $link = $links->item(0);
            $this->assertSame(route($destination), $link->getAttribute('href'));
            $this->assertSame('See More: '.$label, $link->getAttribute('aria-label'));
            $this->assertFalse($link->hasAttribute('target'));
        }
    }

    public function test_chart_action_destinations_require_an_active_39th_ib_account(): void
    {
        $destinations = ['ib39.fr-profiles.index', 'ib39.fea.index', 'ib39.areas.index'];
        foreach ($destinations as $destination) {
            $this->get(route($destination))->assertRedirect(route('login'));
        }

        $inactive = User::factory()->role('39th_ib')->create(['is_active' => false]);
        $otherRole = User::factory()->role('mblrc')->create();
        foreach ($destinations as $destination) {
            $this->actingAs($inactive)->get(route($destination))->assertRedirect(route('login'));
            $this->actingAs($otherRole)->get(route($destination))->assertForbidden();
            $this->actingAs($this->ib39)->get(route($destination))->assertOk();
        }
    }

    public function test_case_counts_use_registrations_cdr_status_and_one_overall_fea_status_per_workspace(): void
    {
        app(RcspAreaHistoryService::class)->record($this->barangay, '2026-08-01', 42);
        $this->case('FR-OLD', '2025-12-31');
        $this->case('FR-PENDING', '2026-01-01')->cdrProcessing()->create(['status' => Ib39CdrStatus::Pending]);

        $ongoing = $this->case('FR-ONGOING', '2026-12-01', firearms: true);
        $ongoing->cdrProcessing()->create(['status' => Ib39CdrStatus::Ongoing, 'started_at' => now()]);
        $lockedFea = app(Ib39FeaSynchronizationService::class)->ensureForSurfacedFormerRebel($ongoing);
        $lockedFea->documents()->update(['status' => Ib39FeaDocumentStatus::Completed->value]);
        $this->assertSame(6, $lockedFea->documents()->count());

        $active = $this->case('FR-ACTIVE', '2026-12-02', firearms: true);
        $cdr = $active->cdrProcessing()->create([
            'status' => Ib39CdrStatus::Completed, 'completed_by' => $this->ib39->id, 'completed_at' => now(),
        ]);
        $firstFinal = $this->cdrFinal($cdr, 'first');
        $this->cdrFinal($cdr, 'second');
        $this->assertSame(2, $cdr->finalDocuments()->count());
        $this->completeEnrollment($active, $firstFinal);

        $activeFea = app(Ib39FeaSynchronizationService::class)->ensureForSurfacedFormerRebel($active);
        $this->assertSame(6, $activeFea->documents()->count());

        $notApplicable = $this->case('FR-NOT-APPLICABLE', '2026-08-01');
        $notApplicable->feaProcessing()->create([]);

        $cancelled = $this->case('FR-CANCELLED', '2026-12-01');
        $cancelled->cdrProcessing()->create(['status' => Ib39CdrStatus::Pending]);
        $cancelled->feaProcessing()->create([]);
        app(Ib39SurfacedFormerRebelCancellationService::class)->cancel($cancelled, 'Private cancellation reason', $this->ib39);

        $deleted = $this->case('FR-DELETED', '2026-12-01');
        $deleted->cdrProcessing()->create(['status' => Ib39CdrStatus::Pending]);
        $deleted->delete();

        $response = $this->dashboard()
            ->assertDontSee('PrivateFirstName')
            ->assertDontSee('PrivateLastName')
            ->assertDontSee('Private cancellation reason')
            ->assertDontSee('FR-CANCELLED')
            ->assertDontSee('FR-DELETED');

        $this->assertSame([
            'registered_frs' => 5,
            'cdr_requiring_completion' => 2,
            'active_fea' => 1,
            'konsolidado_barangays' => 1,
        ], $response->viewData('stats'));

        $charts = $this->payload($response);
        $this->assertSame(['Pending', 'Ongoing', 'Completed'], array_keys($charts['cdr']['series']));
        $this->assertSame([1, 1, 1], array_column($charts['cdr']['series'], 11));
        $this->assertSame(
            ['Pending' => 1, 'Ready for Processing' => 0, 'Processing' => 1, 'For Compliance' => 0, 'Completed' => 0, 'Not Applicable' => 1],
            array_combine($charts['fea']['labels'], $charts['fea']['counts']),
        );
        $this->assertSame('Jan', $charts['registrations']['labels'][0]);
        $this->assertSame('Dec', $charts['registrations']['labels'][11]);
        $this->assertSame([1, 0, 0, 0, 0, 0, 0, 1, 0, 0, 0, 2], $charts['registrations']['counts']);
        $this->assertSame([1, 0, 0, 0], $charts['geography']['counts']);
        $this->assertStringNotContainsString('FR-ACTIVE', json_encode($charts, JSON_THROW_ON_ERROR));
        $this->assertStringNotContainsString('private/cdr', json_encode($charts, JSON_THROW_ON_ERROR));

        $activeFea->documents()->update(['status' => Ib39FeaDocumentStatus::Completed->value]);
        $completed = $this->dashboard();
        $this->assertSame(0, $completed->viewData('stats')['active_fea']);
        $feaChart = $this->payload($completed)['fea'];
        $this->assertSame(1, array_combine($feaChart['labels'], $feaChart['counts'])['Completed']);
    }

    public function test_cdr_reports_are_counted_once_at_their_historical_status_for_the_selected_period(): void
    {
        $this->travelTo(Carbon::parse('2027-01-10 12:00:00'));
        $report = $this->case('FR-CDR-HISTORY', '2024-07-01')->cdrProcessing()->create([
            'status' => Ib39CdrStatus::Completed,
            'started_at' => '2026-11-01 00:00:00',
            'completed_at' => '2026-12-31 23:59:59',
            'completed_by' => $this->ib39->id,
        ]);
        $report->forceFill(['created_at' => '2026-10-01 00:00:00'])->save();
        $this->cdrTransition($report, 'surfaced_fr_created', null, Ib39CdrStatus::Pending, '2026-10-01 00:00:00');
        $this->cdrTransition($report, 'processing_started', Ib39CdrStatus::Pending, Ib39CdrStatus::Ongoing, '2026-11-01 00:00:00');
        $this->cdrTransition($report, 'final_document_uploaded', Ib39CdrStatus::Ongoing, Ib39CdrStatus::Completed, '2026-12-31 23:59:59');
        $this->cdrTransition($report, 'final_document_replaced', Ib39CdrStatus::Completed, Ib39CdrStatus::Completed, '2027-01-01 00:00:00');
        $this->cdrFinal($report, 'history-1');
        $this->cdrFinal($report, 'history-2');

        $january = $this->case('FR-CDR-JANUARY', '2026-12-01')->cdrProcessing()->create(['status' => Ib39CdrStatus::Pending]);
        $january->forceFill(['created_at' => '2027-01-01 00:00:00', 'updated_at' => '2026-12-10 00:00:00'])->save();

        $carryover = $this->case('FR-CDR-CARRYOVER', '2025-12-01')->cdrProcessing()->create([
            'status' => Ib39CdrStatus::Completed,
            'started_at' => '2026-12-01 00:00:00',
            'completed_at' => '2027-01-01 00:00:00',
            'completed_by' => $this->ib39->id,
        ]);
        $carryover->forceFill(['created_at' => '2025-12-31 00:00:00'])->save();
        $this->cdrTransition($carryover, 'processing_started', Ib39CdrStatus::Pending, Ib39CdrStatus::Ongoing, '2026-12-01 00:00:00');
        $this->cdrTransition($carryover, 'final_document_uploaded', Ib39CdrStatus::Ongoing, Ib39CdrStatus::Completed, '2027-01-01 00:00:00');

        $alreadyComplete = $this->case('FR-CDR-CLOSED', '2025-01-01')->cdrProcessing()->create([
            'status' => Ib39CdrStatus::Completed, 'completed_at' => '2025-12-31 23:59:59',
            'completed_by' => $this->ib39->id,
        ]);
        $alreadyComplete->forceFill(['created_at' => '2025-01-01 00:00:00'])->save();

        foreach ([2024 => [0, 0, 0], 2025 => [1, 0, 1], 2026 => [0, 1, 2], 2027 => [1, 0, 3]] as $year => $expected) {
            $response = $this->dashboard(['chart_year' => $year]);
            $chart = $this->payload($response)['cdr'];
            $currentYear = $year === 2027;
            $this->assertSame($expected, array_column($chart['series'], $currentYear ? 0 : 11));
            $this->assertSame($currentYear ? 1 : 12, $chart['reportedMonths']);
            foreach ($chart['series'] as $counts) {
                $this->assertCount(12, $counts);
                if (! $currentYear) {
                    $this->assertNotContains(null, $counts);
                }
            }
            $this->assertSame($expected[0] + $expected[1], $response->viewData('stats')['cdr_requiring_completion']);
        }

        $past = $this->dashboard(['chart_year' => 2026]);
        $current = $this->dashboard(['chart_year' => 2027]);
        $this->assertSame([2027, 2026, 2025, 2024], $past->viewData('reportingFilter')['years']);
        $this->assertSame($current->viewData('attentionItems')->all(), $past->viewData('attentionItems')->all());
    }

    public function test_monthly_cdr_uses_cutoffs_and_falls_back_only_for_missing_transitions(): void
    {
        $this->travelTo(Carbon::parse('2026-03-20 12:00:00'));

        $pending = $this->case('FR-PENDING-MONTHLY', '2026-01-04')->cdrProcessing()->create(['status' => Ib39CdrStatus::Pending]);
        $pending->forceFill(['created_at' => '2026-01-04 00:00:00'])->save();

        $pendingSeries = $this->payload($this->dashboard(['chart_year' => 2026]))['cdr']['series'];
        $this->assertSame([1, 1, 1, ...array_fill(0, 9, null)], $pendingSeries['Pending']);

        $completed = $this->case('FR-COMPLETED-MONTHLY', '2026-01-01')->cdrProcessing()->create([
            'status' => Ib39CdrStatus::Completed, 'completed_at' => '2026-02-01 00:00:00',
        ]);
        $completed->forceFill(['created_at' => '2026-01-01 00:00:00'])->save();
        $this->cdrTransition($completed, 'surfaced_fr_created', null, Ib39CdrStatus::Pending, '2026-01-01 00:00:00');
        $this->cdrTransition($completed, 'final_document_uploaded', Ib39CdrStatus::Pending, Ib39CdrStatus::Completed, '2026-03-15 08:00:00');

        $fallback = $this->case('FR-CDR-MILESTONES', '2026-02-01')->cdrProcessing()->create([
            'status' => Ib39CdrStatus::Completed,
            'started_at' => '2026-02-10 00:00:00',
            'completed_at' => '2026-03-20 23:59:59',
        ]);
        $fallback->forceFill(['created_at' => '2026-02-01 00:00:00'])->save();
        $this->cdrTransition($fallback, 'surfaced_fr_created', null, Ib39CdrStatus::Pending, '2026-02-01 00:00:00');
        $this->cdrTransition($fallback, 'final_document_replaced', Ib39CdrStatus::Completed, Ib39CdrStatus::Completed, '2026-03-20 23:59:59');

        $laterCompletion = $this->case('FR-CDR-FUTURE-TRANSITION', '2026-01-08')->cdrProcessing()->create([
            'status' => Ib39CdrStatus::Completed,
            'started_at' => '2026-01-10 00:00:00',
            'completed_at' => '2026-02-20 00:00:00',
        ]);
        $laterCompletion->forceFill(['created_at' => '2026-01-08 00:00:00'])->save();
        $this->cdrTransition($laterCompletion, 'processing_started', Ib39CdrStatus::Pending, Ib39CdrStatus::Ongoing, '2026-02-15 00:00:00');
        $this->cdrTransition($laterCompletion, 'final_document_uploaded', Ib39CdrStatus::Ongoing, Ib39CdrStatus::Completed, '2026-04-01 00:00:00');

        foreach (['2026-03-21', '2027-01-01'] as $openedAt) {
            $report = $this->case('FR-CDR-'.$openedAt, '2026-03-01')->cdrProcessing()->create(['status' => Ib39CdrStatus::Pending]);
            $report->forceFill(['created_at' => $openedAt.' 00:00:00'])->save();
        }

        $response = $this->dashboard(['chart_year' => 2026]);
        $chart = $this->payload($response)['cdr'];
        $this->assertSame(['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'], $chart['labels']);
        $this->assertSame('January 2026', $chart['monthLabels'][0]);
        $this->assertSame('December 2026', $chart['monthLabels'][11]);
        $this->assertSame(3, $chart['reportedMonths']);
        $this->assertSame([
            'Pending' => [3, 2, 1, ...array_fill(0, 9, null)],
            'Ongoing' => [0, 2, 1, ...array_fill(0, 9, null)],
            'Completed' => [0, 0, 2, ...array_fill(0, 9, null)],
        ], $chart['series']);
        $this->assertSame([3, 4, 4], array_map(fn (int $index) => array_sum(array_column($chart['series'], $index)), [0, 1, 2]));
    }

    public function test_fea_uses_workspace_opening_dates_and_current_status_within_the_year(): void
    {
        $this->travelTo(Carbon::parse('2027-01-10 12:00:00'));
        $december = $this->case('FR-FEA-DECEMBER', '2024-01-01', firearms: true);
        $processing = app(Ib39FeaSynchronizationService::class)->ensureForSurfacedFormerRebel($december);
        DB::table('ib39_fea_processings')->where('id', $processing->id)->update([
            'created_at' => '2026-12-31 23:59:59.999',
            'updated_at' => '2027-01-20 00:00:00',
        ]);
        $document = $processing->documents()->firstOrFail();
        $document->update([
            'status' => Ib39FeaDocumentStatus::Processing,
            'started_at' => '2027-01-04 00:00:00',
        ]);
        for ($version = 1; $version <= 2; $version++) {
            $document->versions()->create([
                'fea_processing_id' => $processing->id,
                'slot' => Ib39FeaUploadSlot::Primary,
                'version_number' => $version,
                'storage_path' => "private/fea/version-{$version}.pdf",
                'original_filename' => "version-{$version}.pdf",
                'mime_type' => 'application/pdf',
                'size_bytes' => 20,
                'sha256' => hash('sha256', (string) $version),
                'uploaded_by' => $this->ib39->id,
            ]);
        }
        $processing->histories()->create([
            'event' => 'overall_status_changed',
            'from_status' => 'Pending',
            'to_status' => 'Processing',
        ]);

        foreach ([
            'NOVEMBER' => '2026-11-30 23:59:59',
            'JANUARY' => '2027-01-01 00:00:00',
            'PRIOR-YEAR' => '2025-12-31 23:59:59',
        ] as $reference => $openedAt) {
            $this->case('FR-FEA-'.$reference, '2026-12-01')->feaProcessing()->create([
                'created_at' => $openedAt,
                'updated_at' => '2026-12-10 00:00:00',
            ]);
        }

        $annual = $this->dashboard(['chart_year' => 2026]);
        $chart = $this->payload($annual)['fea'];
        $this->assertSame(['Pending', 'Ready for Processing', 'Processing', 'For Compliance', 'Completed', 'Not Applicable'], $chart['labels']);
        $this->assertSame([0, 0, 1, 0, 0, 1], $chart['counts']);
        $this->assertSame('As of 2026', $chart['period']);
        $this->assertArrayNotHasKey('series', $chart);
        $this->assertArrayNotHasKey('monthLabels', $chart);
        $this->assertSame([0, 0, 0, 0, 0, 1], $this->payload($this->dashboard(['chart_year' => 2027]))['fea']['counts']);
    }

    public function test_reporting_filter_uses_authorized_years_and_falls_back_for_invalid_values(): void
    {
        $this->case('FR-AUTHORIZED', '2022-01-01')->feaProcessing()->create(['created_at' => '2024-01-01 00:00:00']);
        $deleted = $this->case('FR-DELETED-YEAR', '2023-01-01');
        $deleted->feaProcessing()->create(['created_at' => '2023-02-01 00:00:00']);
        $deleted->delete();
        $cancelled = $this->case('FR-CANCELLED-YEAR', '2025-01-01');
        $cancelled->cdrProcessing()->create(['status' => Ib39CdrStatus::Pending])
            ->forceFill(['created_at' => '2025-01-01 00:00:00'])->save();
        $cancelled->feaProcessing()->create(['created_at' => '2025-01-01 00:00:00']);
        app(Ib39SurfacedFormerRebelCancellationService::class)->cancel($cancelled, 'Excluded', $this->ib39);

        app(RcspAreaHistoryService::class)->record($this->barangay, '2021-03-01', 5);
        MapBarangay::query()->create(['barangay' => 'Unverified', 'status' => 'Konsolidado'])
            ->colorHistories()->create(['frs' => 99, 'status' => 'Konsolidado', 'effective_date' => '2020-09-02']);

        $parameters = ['chart_year' => 2024, 'display' => ['mode' => 'compact']];
        $url = route('ib39.dashboard.reporting', $parameters);
        $this->assertStringContainsString('/39th-ib/dashboard?chart_year=2024', $url);
        $response = $this->dashboard($parameters)
            ->assertSee('value="2024" selected', false)
            ->assertSee('name="display[mode]" value="compact"', false);
        $this->assertYearIndicators($response, 2024);
        $this->assertMatchesRegularExpression('/<li class="nav-item active">\s*<a class="nav-link"[^>]*title="Dashboard"/', $response->getContent());
        $this->assertSame([2026, 2024, 2022, 2021], $response->viewData('reportingFilter')['years']);
        $this->assertSame([0, 0, 0, 0, 0, 1], $this->payload($response)['fea']['counts']);

        foreach (['2025', '2023', '2020', '2027', ['2024'], '2024junk', ''] as $invalid) {
            $fallback = $this->dashboard(['chart_year' => $invalid, 'display' => 'compact']);
            $fallback->assertSee('value="2026" selected', false);
            $this->assertSame(2026, $fallback->viewData('reportingFilter')['year']);
        }
        $this->assertYearIndicators($fallback, 2026);
    }

    public function test_a_shared_year_updates_every_card_and_chart_without_filtering_attention_or_the_area_map(): void
    {
        $old = $this->case('FR-PAST-YEAR', '2025-12-31', firearms: true);
        $cdr = $old->cdrProcessing()->create([
            'status' => Ib39CdrStatus::Completed, 'completed_at' => '2025-12-31 23:59:59',
            'completed_by' => $this->ib39->id,
        ]);
        $cdr->forceFill(['created_at' => '2025-12-31 00:00:00'])->save();
        $this->completeEnrollment($old, $this->cdrFinal($cdr, 'reporting-year'));
        app(Ib39FeaSynchronizationService::class)->ensureForSurfacedFormerRebel($old)
            ->forceFill(['created_at' => '2025-12-31 23:59:59'])->save();

        $carryover = $this->case('FR-CARRYOVER', '2024-06-01')->cdrProcessing()->create([
            'status' => Ib39CdrStatus::Completed, 'started_at' => '2025-06-01 00:00:00',
            'completed_at' => now(), 'completed_by' => $this->ib39->id,
        ]);
        $carryover->forceFill(['created_at' => '2024-06-01 00:00:00'])->save();
        $this->cdrTransition($carryover, 'processing_started', Ib39CdrStatus::Pending, Ib39CdrStatus::Ongoing, '2025-06-01 00:00:00');
        $this->cdrTransition($carryover, 'final_document_uploaded', Ib39CdrStatus::Ongoing, Ib39CdrStatus::Completed, '2026-12-10 12:00:00');
        $this->case('FR-CURRENT-YEAR', '2026-03-01');
        $this->case('FR-AFTER-CUTOFF', '2026-12-11');

        $history = app(RcspAreaHistoryService::class);
        $history->record($this->barangay, '2025-12-31', 20);
        $history->record($this->barangay, '2026-01-01', 15);
        $history->record($this->barangay, '2026-12-10', 10);
        $history->record($this->barangay, '2026-12-11', 0);
        $removed = $history->record($this->barangay('Removed Area'), '2025-12-31', 15);
        $removed['area']->update(['status' => null]);
        $history->record($this->barangay('Future Area'), '2026-12-11', 20);

        $past = $this->dashboard(['chart_year' => 2025]);
        $past->assertSee('value="2025" selected', false)
            ->assertSee('Currently Active Firearms, Explosives, and Ammunition Cases Opened in 2025')
            ->assertSeeInOrder(['ib39-registrations-period', 'ib39-cdr-period', 'ib39-fea-period', 'ib39-geography-period'])
            ->assertDontSee('As of 2026')
            ->assertDontSee('Open Area Map');
        $this->assertYearIndicators($past, 2025);
        $this->assertSame([2, 1, 1, 1], array_values($past->viewData('stats')));
        $pastCharts = $this->payload($past);
        $this->assertSame([...array_fill(0, 11, 0), 1], $pastCharts['registrations']['counts']);
        $this->assertSame([0, 1, 1], array_column($pastCharts['cdr']['series'], 11));
        $this->assertSame([1, 0, 0, 0, 0, 0], $pastCharts['fea']['counts']);
        $this->assertSame([1, 1, 0, 0], $pastCharts['geography']['counts']);

        $current = $this->dashboard(['chart_year' => 2026]);
        $this->assertYearIndicators($current, 2026);
        $this->assertSame([3, 0, 0, 0], array_values($current->viewData('stats')));
        $currentCharts = $this->payload($current);
        $this->assertSame([0, 0, 1, ...array_fill(0, 9, 0)], $currentCharts['registrations']['counts']);
        $this->assertSame([0, 0, 2], array_column($currentCharts['cdr']['series'], 11));
        $this->assertSame(array_fill(0, 6, 0), $currentCharts['fea']['counts']);
        $this->assertSame([0, 0, 1, 0], $currentCharts['geography']['counts']);
        $this->assertSame($current->viewData('attentionItems')->all(), $past->viewData('attentionItems')->all());

        $this->assertSame('/39th-ib/map', route('ib39.map', absolute: false));
        $this->get(route('ib39.map'))->assertOk()->assertSee('ib39FullMap')->assertDontSee('chart_year');
    }

    public function test_geography_uses_one_latest_effective_history_per_verified_barangay_and_distinguishes_zero_from_missing(): void
    {
        $history = app(RcspAreaHistoryService::class);

        $history->record($this->barangay, '2026-09-02', 20);
        $tie = $history->record($this->barangay, '2026-09-02', 10);
        $history->record($this->barangay, '2026-09-01', 0);
        $this->assertSame($tie['history']->id, $tie['area']->latestColorHistory()->firstOrFail()->id);

        $history->record($this->barangay('Highest'), '2026-09-02', 20);
        $history->record($this->barangay('Next'), '2026-09-02', 15);
        $history->record($this->barangay('Verified zero'), '2026-09-02', 0);
        $missing = $history->record($this->barangay('Missing count'), '2026-09-02', 5);
        $missing['history']->update(['frs' => null]);

        $inactive = $history->record($this->barangay('Inactive'), '2026-09-02', 20);
        $inactive['area']->update(['frs' => 0, 'status' => null, 'infestation_color' => MapBarangay::NEUTRAL_COLOR]);

        MapBarangay::query()->create(['barangay' => 'Unverified', 'status' => 'Konsolidado', 'frs' => 99])
            ->colorHistories()->create(['frs' => 99, 'status' => 'Konsolidado', 'effective_date' => '2026-09-02']);

        $response = $this->dashboard()
            ->assertSee('Missing count')
            ->assertSee('Needs Classification (missing reported Former Rebel count)')
            ->assertSee('Unresolved barangay');

        $this->assertSame(0, $response->viewData('stats')['registered_frs']);
        $this->assertSame(1, $response->viewData('stats')['konsolidado_barangays']);

        $geography = $this->payload($response)['geography'];
        $this->assertSame(['Konsolidado', 'Rekonsilido', 'Expansion', 'Recovery'], $geography['labels']);
        $this->assertSame([20, 15, 10, 0], array_column(MapBarangay::legend(), 'minimum'));
        $this->assertSame(array_column(MapBarangay::legend(), 'label'), $geography['ranges']);
        $this->assertSame(array_column(MapBarangay::legend(), 'color'), $geography['colors']);
        $this->assertSame([1, 1, 1, 1], $geography['counts']);
        $this->assertSame([25, 25, 25, 25], $geography['percentages']);
        $this->assertStringNotContainsString('Missing count', json_encode($geography, JSON_THROW_ON_ERROR));
    }

    public function test_geographic_chart_uses_the_editable_rule_range_and_escapes_chart_json(): void
    {
        InfestationRule::query()->where('status', 'Recovery')->update(['label' => '0–9 Former Rebels </script>']);
        InfestationRule::query()->where('status', 'Expansion')->update(['label' => null]);
        $record = app(RcspAreaHistoryService::class)->record($this->barangay, '2026-09-02', 0);
        $record['area']->update(['geometry' => ['type' => 'Polygon', 'coordinates' => [[[12.345678, 98.765432]]]]]);

        $response = $this->dashboard()->assertDontSee('12.345678')->assertDontSee('98.765432');
        $chart = $this->payload($response)['geography'];
        $this->assertSame('10–14 Former Rebels', $chart['ranges'][2]);
        $this->assertSame('0–9 Former Rebels </script>', $chart['ranges'][3]);
        $this->assertSame([0, 0, 0, 1], $chart['counts']);
    }

    public function test_geographic_chart_reflects_an_edited_rule_color_without_changing_analytics(): void
    {
        app(RcspAreaHistoryService::class)->record($this->barangay, '2026-09-02', 0);
        $original = $this->payload($this->dashboard());

        $color = 'rgba(12, 34, 56, 0.5)';
        InfestationRule::query()->where('status', 'Recovery')->update(['color' => $color]);
        MapBarangay::forgetRuleCache();

        $updated = $this->payload($this->dashboard());
        $this->assertSame($color, $updated['geography']['colors'][3]);
        $this->assertSame(array_column(MapBarangay::legend(), 'color'), $updated['geography']['colors']);
        $original['geography']['colors'][3] = $color;
        $this->assertSame($original, $updated);
    }

    public function test_attention_prioritizes_compliance_then_cdr_then_actionable_fea_then_incomplete_geography(): void
    {
        foreach (['FR-CDR-FIRST', 'FR-CDR-SECOND'] as $reference) {
            $this->case($reference, '2026-01-01')->cdrProcessing()->create([
                'status' => Ib39CdrStatus::Pending,
            ])->forceFill(['created_at' => '2026-01-01 00:00:00'])->save();
        }

        $compliance = $this->case('FR-COMPLIANCE', '2026-12-01', firearms: true);
        $fea = app(Ib39FeaSynchronizationService::class)->ensureForSurfacedFormerRebel($compliance);
        $fea->documents()->oldest('id')->firstOrFail()->update([
            'compliance_status' => Ib39FeaComplianceStatus::HasIssue,
            'compliance_reason' => 'Private compliance reason',
        ]);

        $ready = $this->case('FR-READY', '2026-12-01', firearms: true);
        $cdr = $ready->cdrProcessing()->create([
            'status' => Ib39CdrStatus::Completed, 'completed_by' => $this->ib39->id, 'completed_at' => now(),
        ]);
        $this->completeEnrollment($ready, $this->cdrFinal($cdr, 'ready'));
        app(Ib39FeaSynchronizationService::class)->ensureForSurfacedFormerRebel($ready);

        $history = app(RcspAreaHistoryService::class);
        $area = $history->record($this->barangay('Incomplete History'), '2026-09-02', 15);
        $area['history']->update(['status' => null]);
        $history->record($this->barangay('Boundary Missing'), '2026-09-01', 0);

        $response = $this->dashboard()->assertDontSee('Private compliance reason')->assertDontSee('Boundary Missing');
        $this->assertSame([
            'FR-COMPLIANCE', 'FR-CDR-FIRST', 'FR-CDR-SECOND', 'FR-READY', 'Incomplete History, Example Municipality',
        ], $response->viewData('attentionItems')->pluck('reference')->all());
        $this->assertSame(['For Compliance', 'Pending', 'Pending', 'Pending', 'Needs Classification'],
            $response->viewData('attentionItems')->pluck('concern')->all());

        $this->assertSame($response->viewData('attentionItems')->all(), $this->dashboard()->viewData('attentionItems')->all());
    }

    public function test_classified_area_with_no_published_geometry_appears_in_attention(): void
    {
        app(RcspAreaHistoryService::class)->record($this->barangay, '2026-09-02', 0);

        $response = $this->dashboard()->assertSee('Example Barangay')->assertSee('Missing boundary');
        $this->assertSame([0, 0, 0, 1], $this->payload($response)['geography']['counts']);
    }

    public function test_unrelated_roles_cannot_access_39th_ib_dashboard(): void
    {
        $this->get(route('ib39.dashboard'))->assertRedirect(route('login'));
        $this->get(route('ib39.dashboard.reporting', ['chart_year' => 2026]))->assertRedirect(route('login'));
        $this->actingAs(User::factory()->role('39th_ib')->create(['is_active' => false]))
            ->get(route('ib39.dashboard.reporting', ['chart_year' => 2026]))
            ->assertRedirect(route('login'));

        foreach (['pswdo', 'japic', 'mblrc', 'afp', 'lgu', 'gov_agency', 'admin', 'super_admin'] as $role) {
            $this->actingAs(User::factory()->role($role)->create())
                ->get(route('ib39.dashboard.reporting', ['chart_year' => 2026]))
                ->assertForbidden();
        }
    }

    public function test_notifications_mark_all_read_works_for_39th_ib_user(): void
    {
        DB::table('notifications')->insert([
            'id' => (string) Str::uuid(),
            'type' => 'Tests\\Ib39DashboardNotification',
            'notifiable_type' => $this->ib39->getMorphClass(),
            'notifiable_id' => $this->ib39->id,
            'data' => json_encode(['title' => 'CDR Update', 'message' => 'Case updated', 'url' => '/39th-ib']),
            'read_at' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->assertSame(1, $this->ib39->fresh()->unreadNotifications()->count());

        $this->actingAs($this->ib39)->post(route('notifications.mark-all-read'))->assertRedirect();

        $this->assertSame(0, $this->ib39->fresh()->unreadNotifications()->count());
    }

    private function dashboard(array $query = []): TestResponse
    {
        $route = $query === [] ? 'ib39.dashboard' : 'ib39.dashboard.reporting';

        return $this->actingAs($this->ib39)->get(route($route, $query))->assertOk();
    }

    private function assertYearIndicators(TestResponse $response, int $year): void
    {
        $response->assertDontSee('Reporting Year:')->assertDontSee('Opening cutoff');
        $html = $response->getContent();
        $this->assertDoesNotMatchRegularExpression('/As of [A-Z][a-z]+ \d/', $html);

        $document = new DOMDocument;
        $document->loadHTML($html, LIBXML_NOERROR | LIBXML_NOWARNING);
        $xpath = new DOMXPath($document);
        $cards = $xpath->query('//div[@class="ib39-kpi"]/p');
        $this->assertCount(4, $cards);

        $expected = 'As of '.$year;
        foreach ($cards as $card) {
            $this->assertSame($expected, trim($card->textContent));
        }
        foreach ($this->payload($response) as $key => $chart) {
            $this->assertSame($expected, $xpath->evaluate('normalize-space(//p[@id="ib39-'.$key.'-period"])'));
            $this->assertSame($expected, $chart['period']);
        }
    }

    private function payload(TestResponse $response): array
    {
        $this->assertSame(1, preg_match('/<script type="application\/json" id="ib39ChartData">(.*?)<\/script>/s', $response->getContent(), $matches));

        return json_decode($matches[1], true, flags: JSON_THROW_ON_ERROR);
    }

    private function barangay(string $name): Barangay
    {
        return Barangay::query()->create(['name' => $name, 'municipality_id' => $this->municipality->id]);
    }

    private function case(string $reference, string $registeredAt, bool $firearms = false): Ib39SurfacedFormerRebel
    {
        return Ib39SurfacedFormerRebel::query()->forceCreate([
            'reference_number' => $reference,
            'created_by' => $this->ib39->id,
            'first_name' => 'PrivateFirstName',
            'last_name' => 'PrivateLastName',
            'category' => Ib39FrCategory::RegularMember,
            'province' => Ib39SurfacedFormerRebel::DEFAULT_PROVINCE,
            'municipality_id' => $this->municipality->id,
            'barangay_id' => $this->barangay->id,
            'surfaced_at' => '2025-01-01',
            'created_at' => $registeredAt.' 00:00:00',
            'possessed_firearms' => $firearms,
        ]);
    }

    private function cdrFinal(Ib39CdrProcessing $cdr, string $name): Ib39CdrFinalDocument
    {
        return $cdr->finalDocuments()->create([
            'source_type' => Ib39CdrDocumentSource::Uploaded,
            'storage_path' => "private/cdr/{$name}.pdf",
            'original_filename' => "{$name}.pdf",
            'mime_type' => 'application/pdf',
            'size_bytes' => 20,
            'sha256' => hash('sha256', $name),
            'created_by' => $this->ib39->id,
            'finalized_at' => now(),
        ]);
    }

    private function cdrTransition(Ib39CdrProcessing $cdr, string $event, ?Ib39CdrStatus $from, Ib39CdrStatus $to, string $date): void
    {
        $cdr->statusHistories()->make([
            'event' => $event, 'from_status' => $from, 'to_status' => $to, 'user_id' => $this->ib39->id,
        ])->forceFill(['created_at' => $date])->save();
    }

    private function completeEnrollment(Ib39SurfacedFormerRebel $case, Ib39CdrFinalDocument $final): void
    {
        $japic = JapicCertificationProcessing::query()->forceCreate([
            'ib39_surfaced_former_rebel_id' => $case->id,
            'triggering_cdr_final_document_id' => $final->id,
            'status' => JapicCertificationStatus::Completed,
            'received_at' => now(), 'due_at' => now()->addDays(14),
            'completed_at' => now(), 'completed_by' => $this->ib39->id,
            'lock_version' => 1,
        ]);
        $version = $japic->documentVersions()->create([
            'version_number' => 1, 'storage_path' => 'japic/fixture.pdf', 'original_filename' => 'fixture.pdf',
            'mime_type' => 'application/pdf', 'size_bytes' => 20, 'sha256' => hash('sha256', 'japic'),
            'uploaded_by' => $this->ib39->id, 'all_signatories_confirmed' => true,
            'correct_final_confirmed' => true, 'uploaded_at' => now(),
        ]);
        $japic->forceFill(['current_final_version_id' => $version->id])->save();

        $enrollment = $case->pswdoEnrollment()->create(['lock_version' => 0]);
        foreach (PswdoEnrollmentDocumentType::cases() as $type) {
            $enrollment->documents()->create([
                'document_type' => $type, 'storage_path' => 'pswdo/fixture.pdf', 'original_filename' => 'fixture.pdf',
                'mime_type' => 'application/pdf', 'size_bytes' => 20, 'sha256' => hash('sha256', $type->value),
                'uploaded_by' => $this->ib39->id, 'correct_document_type_confirmed' => true,
                'belongs_to_fr_confirmed' => true, 'final_signed_confirmed' => true, 'uploaded_at' => now(),
            ]);
        }
    }
}
