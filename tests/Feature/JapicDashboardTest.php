<?php

namespace Tests\Feature;

use App\Enums\Ib39FrCategory;
use App\Enums\JapicCertificationEvent;
use App\Enums\JapicCertificationStatus;
use App\Models\Ib39SurfacedFormerRebel;
use App\Models\JapicCertificationProcessing;
use App\Models\User;
use Carbon\Carbon;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class JapicDashboardTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(Carbon::parse('2026-09-20 12:00:00'));
    }

    public function test_dashboard_has_honest_empty_state_and_single_aggregate_overview(): void
    {
        $user = User::factory()->role('japic')->create();
        $response = $this->actingAs($user)->get(route('japic.dashboard'))->assertOk()
            ->assertSeeInOrder(['Certification Dashboard', 'Former Rebels for Certification', 'Reporting Year', 'Received for Certification',
                'Requiring Action', 'Overdue', 'Completed Certifications', 'Monthly Certification-Stage Distribution',
                'Monthly Received vs. Completed Trend', 'Cases Requiring Attention (0)'])
            ->assertSee('method="get" action="'.route('japic.dashboard').'"', false)
            ->assertSee('id="japic-reporting-year" name="chart_year"', false)
            ->assertSee('value="2026" selected', false)
            ->assertSee('No certification records available')
            ->assertDontSee('<canvas id="japicStageChart"', false)
            ->assertSee('No active cases currently requiring attention.')
            ->assertDontSee('id="notifications-heading"', false)
            ->assertDontSee('Intake Notifications')
            ->assertDontSee('japic-notif-grid', false);
        $this->assertYearIndicators($response->getContent(), 2026);
        $this->assertSame([2026], $response->viewData('reportingYears'));
        $this->assertSame([0, 0, 0, 0, 0, 0, 0, 0, 0, null, null, null], $response->viewData('stageChartData')['series']['Pending']);
        $this->assertSame([0, 0, 0, 0, 0, 0, 0, 0, 0, null, null, null], $response->viewData('monthlyTrendData')['received']);
        $this->assertChartLinks($response->getContent());
    }

    public function test_one_drafting_record_renders_its_stage_using_the_blade_and_chart_dataset(): void
    {
        $user = User::factory()->role('japic')->create();
        $drafting = $this->processing('Drafting', JapicCertificationStatus::Drafting, '2026-09-20');
        $this->transition($drafting, JapicCertificationEvent::Started, JapicCertificationStatus::Pending, JapicCertificationStatus::Drafting, '2026-09-10');

        $response = $this->actingAs($user)->get(route('japic.dashboard'));

        $response->assertOk()
            ->assertSee('<canvas id="japicStageChart"', false)
            ->assertDontSee('japic-stage-pills', false)
            ->assertSee('Object.entries(stage.series)', false)
            ->assertSee('labels: stage.labels', false)
            ->assertSee("stageCanvas.dataset.chartInitialized !== 'true'", false)
            ->assertSee("trendCanvas.dataset.chartInitialized !== 'true'", false)
            ->assertSee("labelString: 'Month'", false)
            ->assertSee("labelString: 'Number of Certification Cases'", false)
            ->assertSee('stacked: true', false)
            ->assertSee("Pending: '#64748b'", false)
            ->assertSee("Drafting: '#1a6fc4'", false)
            ->assertSee("'For Signing': '#d98200'", false)
            ->assertSee("'Awaiting Final Upload': '#0b4da2'", false)
            ->assertSee("Completed: '#059669'", false)
            ->assertSee('labels: { boxWidth: 12, fontSize: 11, padding: 8 }', false)
            ->assertSee('stage.monthLabels[item.index]', false)
            ->assertSee("count === 1 ? ' case' : ' cases'", false)
            ->assertDontSee('No certification records available');

        $this->assertSame(1, preg_match('/<script type="application\/json" id="japicStageChartData">(.*?)<\/script>/s', $response->getContent(), $matches));
        $payload = json_decode($matches[1], true, flags: JSON_THROW_ON_ERROR);
        $this->assertEquals($response->viewData('stageChartData'), $payload);
        $this->assertSame('Sep', $payload['labels'][8]);
        $this->assertSame([0, 1, 0, 0, 0], array_column($payload['series'], 8));
        $this->assertSame(1, $payload['total']);
    }

    public function test_all_chart_stages_count_processings_once_regardless_of_document_versions(): void
    {
        $user = User::factory()->role('japic')->create();
        $statuses = collect(JapicCertificationStatus::cases())
            ->reject(fn (JapicCertificationStatus $status) => $status === JapicCertificationStatus::Cancelled);
        foreach ($statuses as $status) {
            $processing = $this->processing($status->value, $status, '2026-09-20', $status === JapicCertificationStatus::Completed ? '2026-09-17' : null);
            if ($status !== JapicCertificationStatus::Pending) {
                $event = match ($status) {
                    JapicCertificationStatus::Drafting => JapicCertificationEvent::Started,
                    JapicCertificationStatus::ForSigning => JapicCertificationEvent::MarkedForSigning,
                    JapicCertificationStatus::AwaitingFinalUpload => JapicCertificationEvent::SignaturesSecured,
                    JapicCertificationStatus::Completed => JapicCertificationEvent::FinalUploaded,
                };
                $this->transition($processing, $event, JapicCertificationStatus::Pending, $status, '2026-09-17');
            }
            if ($status === JapicCertificationStatus::Completed) {
                foreach ([1, 2] as $version) {
                    $processing->documentVersions()->create([
                        'version_number' => $version,
                        'storage_path' => 'japic/test-'.$version.'.pdf',
                        'original_filename' => 'signed.pdf',
                        'mime_type' => 'application/pdf',
                        'size_bytes' => 1,
                        'sha256' => str_repeat('a', 64),
                        'uploaded_by' => $user->id,
                        'all_signatories_confirmed' => true,
                        'correct_final_confirmed' => true,
                        'uploaded_at' => now(),
                    ]);
                }
                $this->assertSame(2, $processing->documentVersions()->count());
            }
        }

        $this->actingAs($user)->get(route('japic.dashboard'))->assertOk()
            ->assertViewHas('stageChartData', fn (array $data) => array_keys($data['series']) === $statuses->pluck('value')->all()
                && array_column($data['series'], 8) === [1, 1, 1, 1, 1]
                && $data['total'] === 5);
    }

    public function test_cancelled_deleted_and_other_users_records_do_not_create_stage_bars(): void
    {
        $user = User::factory()->role('japic')->create();
        $otherUser = User::factory()->role('japic')->create();
        $this->processing('Cancelled', JapicCertificationStatus::Cancelled, '2026-09-20');
        $deleted = $this->processing('Deleted', JapicCertificationStatus::Drafting, '2023-09-20');
        $deleted->surfacedFormerRebel->delete();
        $this->processing('Assigned elsewhere', JapicCertificationStatus::Drafting, '2024-09-20')
            ->update(['assigned_to' => $otherUser->id]);

        $this->actingAs($user)->get(route('japic.dashboard'))->assertOk()
            ->assertViewHas('stageChartData', fn (array $data) => array_column($data['series'], 8) === [0, 0, 0, 0, 0] && $data['total'] === 0)
            ->assertViewHas('reportingYears', [2026])
            ->assertViewHas('stats', fn (object $stats) => $stats->total === 1 && $stats->requiring_action === 0)
            ->assertSee('Cancelled: 1')
            ->assertSee('No certification records available')
            ->assertDontSee('<canvas id="japicStageChart"', false);
    }

    public function test_dashboard_and_deadline_accessors_cover_calendar_day_boundaries(): void
    {
        $user = User::factory()->role('japic')->create();
        $onTime = $this->processing('Due Today', JapicCertificationStatus::Pending, '2026-09-20');
        $overdue = $this->processing('Overdue', JapicCertificationStatus::Pending, '2026-09-19');
        $completed = $this->processing('Completed Late', JapicCertificationStatus::Completed, '2026-09-18', '2026-09-19');
        $cancelled = $this->processing('Cancelled Early', JapicCertificationStatus::Cancelled, '2026-09-21');
        DB::table('ib39_fr_cancellations')->insert(['ib39_surfaced_former_rebel_id' => $cancelled->ib39_surfaced_former_rebel_id,
            'previous_overall_status' => 'CDR Completed', 'reason' => encrypt('Safe cancellation'), 'cancelled_by' => $user->id,
            'cancelled_at' => '2026-09-20 10:00:00', 'created_at' => now(), 'updated_at' => now()]);

        $this->assertSame('Due today', $onTime->fresh()->deadline_label);
        $this->assertSame('1 day overdue', $overdue->fresh()->deadline_label);
        $this->assertSame('1 day overdue', $completed->fresh()->deadline_label);
        $this->assertSame('1 day remaining', $cancelled->fresh()->load('surfacedFormerRebel.cancellation')->deadline_label);
        $this->assertSame(2, JapicCertificationProcessing::withTiming('overdue')->count());

        $this->actingAs($user)->get(route('japic.dashboard'))->assertOk()
            ->assertViewHas('stats', fn (object $stats) => $stats->total === 4 && $stats->requiring_action === 2
                && $stats->overdue === 1 && $stats->completed === 1 && $stats->cancelled === 1);
    }

    public function test_reporting_year_uses_month_end_stages_and_counts_each_flow_event_once(): void
    {
        $user = User::factory()->role('japic')->create();
        $case = $this->processing('Progressed', JapicCertificationStatus::Completed, '2025-01-20', '2025-05-15 12:00:00');
        $this->transition($case, JapicCertificationEvent::Started, JapicCertificationStatus::Pending, JapicCertificationStatus::Drafting, '2025-03-01');
        $this->transition($case, JapicCertificationEvent::MarkedForSigning, JapicCertificationStatus::Drafting, JapicCertificationStatus::ForSigning, '2025-04-01');
        $this->transition($case, JapicCertificationEvent::SignaturesSecured, JapicCertificationStatus::ForSigning, JapicCertificationStatus::AwaitingFinalUpload, '2025-04-30 23:59:59');
        $this->transition($case, JapicCertificationEvent::FinalUploaded, JapicCertificationStatus::AwaitingFinalUpload, JapicCertificationStatus::Completed, '2025-05-15 12:00:00');
        $this->processing('Received December', JapicCertificationStatus::Completed, '2026-01-04', '2026-01-03 08:00:00');
        $this->processing('Overdue at Year End', JapicCertificationStatus::Completed, '2025-12-10', '2026-01-05 08:00:00');
        $this->processing('Still Open', JapicCertificationStatus::Pending, '2026-01-10')->update(['assigned_to' => $user->id]);
        $this->processing('Received After Today', JapicCertificationStatus::Pending, '2026-10-05');

        $past = $this->actingAs($user)->get(route('japic.dashboard', ['chart_year' => 2025]))->assertOk()
            ->assertSee('value="2025" selected', false);
        $this->assertYearIndicators($past->getContent(), 2025);
        $this->assertChartLinks($past->getContent());
        $this->assertSame([2026, 2025], $past->viewData('reportingYears'));
        $this->assertEquals(['requiring_action' => 3, 'overdue' => 1, 'cancelled' => 0, 'total' => 4, 'completed' => 1], (array) $past->viewData('stats'));
        $stages = $past->viewData('stageChartData');
        $this->assertSame(['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'], $stages['labels']);
        $this->assertSame([1, 1, 0, 0, 0, 0, 0, 0, 0, 0, 1, 3], $stages['series']['Pending']);
        $this->assertSame([0, 0, 1, 0, 0, 0, 0, 0, 0, 0, 0, 0], $stages['series']['Drafting']);
        $this->assertSame([0, 0, 0, 1, 0, 0, 0, 0, 0, 0, 0, 0], $stages['series']['Awaiting Final Upload']);
        $this->assertSame([0, 0, 0, 0, ...array_fill(0, 8, 1)], $stages['series']['Completed']);
        $this->assertSame([1, 1, 1, 1, 1, 1, 1, 1, 1, 1, 2, 4], array_map(fn ($index) => array_sum(array_column($stages['series'], $index)), range(0, 11)));
        $this->assertSame([1, ...array_fill(0, 9, 0), 1, 2], $past->viewData('monthlyTrendData')['received']);
        $this->assertSame([0, 0, 0, 0, 1, ...array_fill(0, 7, 0)], $past->viewData('monthlyTrendData')['completed']);

        foreach ([[], ['chart_year' => 'invalid'], ['chart_year' => 2024], ['chart_year' => [2025]]] as $query) {
            $current = $this->get(route('japic.dashboard', $query))->assertOk()->assertSee('value="2026" selected', false);
            $this->assertYearIndicators($current->getContent(), 2026);
            $this->assertEquals(['requiring_action' => 1, 'overdue' => 1, 'cancelled' => 0, 'total' => 0, 'completed' => 2], (array) $current->viewData('stats'));
            $this->assertSame([2, ...array_fill(0, 8, 0), null, null, null], $current->viewData('monthlyTrendData')['completed']);
            $this->assertSame([...array_fill(0, 9, 0), null, null, null], $current->viewData('monthlyTrendData')['received']);
            $this->assertSame([...array_fill(0, 9, 3), null, null, null], $current->viewData('stageChartData')['series']['Completed']);
        }
    }

    public function test_malformed_notification_route_data_cannot_create_an_arbitrary_link_or_crash_dashboard(): void
    {
        $user = User::factory()->role('japic')->create();
        $processing = $this->processing('Notification', JapicCertificationStatus::Pending, '2026-09-20');
        $notificationId = (string) Str::uuid();
        DB::table('notifications')->insert([
            'id' => $notificationId,
            'type' => 'malformed',
            'notifiable_type' => $user->getMorphClass(),
            'notifiable_id' => $user->id,
            'data' => json_encode([
                'processing_id' => $processing->id,
                'route' => 'super_admin.users.index',
                'route_parameter' => 999,
                'fr_reference' => 'Safe reference',
            ], JSON_THROW_ON_ERROR),
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->actingAs($user)->get(route('japic.dashboard'))->assertOk()
            ->assertSee(route('japic.certifications.show', $processing), false)
            ->assertSee(route('notifications.open', $notificationId), false)
            ->assertDontSee('Intake Notifications')
            ->assertDontSee(route('super_admin.users.index'), false);
    }

    private function assertYearIndicators(string $html, int $year): void
    {
        $this->assertSame(6, substr_count($html, '>As of '.$year.'</p>'));
        $this->assertStringNotContainsString('Last 12 months', $html);
        $this->assertStringNotContainsString('Completed This Month', $html);
        $this->assertStringNotContainsString('FRs for Certification', $html);
    }

    private function assertChartLinks(string $html): void
    {
        $document = new DOMDocument;
        $document->loadHTML($html, LIBXML_NOERROR | LIBXML_NOWARNING);
        $xpath = new DOMXPath($document);
        $links = '//a[normalize-space(.)="See More"]';

        $this->assertSame(2, $xpath->query($links)->length);
        $this->assertSame(0, $xpath->query('//*[@data-allshield-summary-grid]'.$links)->length);
        foreach (['status-heading', 'trend-heading'] as $heading) {
            $chartLinks = $xpath->query('//header[div/h2[@id="'.$heading.'"]]/a[normalize-space(.)="See More"]');
            $this->assertSame(1, $chartLinks->length);
            $link = $chartLinks->item(0);
            $this->assertSame(route('japic.certifications.index'), $link->getAttribute('href'));
            $this->assertSame('See More: Former Rebels for Certification', $link->getAttribute('aria-label'));
            $this->assertFalse($link->hasAttribute('target'));
        }
    }

    private function transition(JapicCertificationProcessing $case, JapicCertificationEvent $event, JapicCertificationStatus $from, JapicCertificationStatus $to, string $date): void
    {
        $case->histories()->create(['event' => $event, 'from_status' => $from, 'to_status' => $to, 'occurred_at' => $date]);
    }

    private function processing(string $lastName, JapicCertificationStatus $status, string $due, ?string $completed = null): JapicCertificationProcessing
    {
        $actor = User::factory()->role('39th_ib')->create();
        $municipality = DB::table('municipalities')->insertGetId(['name' => 'Dashboard '.uniqid(), 'created_at' => now(), 'updated_at' => now()]);
        $fr = DB::table('ib39_surfaced_former_rebels')->insertGetId(['reference_number' => 'JAP-'.uniqid(), 'first_name' => 'Test', 'last_name' => $lastName,
            'category' => Ib39FrCategory::RegularMember->value, 'province' => Ib39SurfacedFormerRebel::DEFAULT_PROVINCE,
            'municipality_id' => $municipality, 'surfaced_at' => '2026-09-01', 'possessed_firearms' => 0, 'created_by' => $actor->id,
            'created_at' => now(), 'updated_at' => now()]);
        $cdr = DB::table('ib39_cdr_processings')->insertGetId(['ib39_surfaced_former_rebel_id' => $fr, 'status' => 'Completed', 'completed_at' => '2026-09-01', 'completed_by' => $actor->id, 'created_at' => now(), 'updated_at' => now()]);
        $version = DB::table('ib39_cdr_final_documents')->insertGetId(['cdr_processing_id' => $cdr, 'source_type' => 'generated', 'storage_path' => 'private/test.pdf', 'original_filename' => 'final.pdf', 'mime_type' => 'application/pdf', 'size_bytes' => 1, 'sha256' => str_repeat('a', 64), 'created_by' => $actor->id, 'finalized_at' => '2026-09-01', 'created_at' => now(), 'updated_at' => now()]);

        return JapicCertificationProcessing::query()->forceCreate(['ib39_surfaced_former_rebel_id' => $fr, 'triggering_cdr_final_document_id' => $version,
            'status' => $status, 'received_at' => Carbon::parse($due)->subDays(14), 'due_at' => $due, 'completed_at' => $completed, 'lock_version' => 0]);
    }
}
