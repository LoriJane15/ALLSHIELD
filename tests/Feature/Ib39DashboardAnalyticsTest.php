<?php

namespace Tests\Feature;

use App\Enums\Ib39CdrDocumentSource;
use App\Enums\Ib39CdrStatus;
use App\Enums\Ib39FeaComplianceStatus;
use App\Enums\Ib39FeaDocumentStatus;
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
                'Surfaced FRs', 'CDR Requiring Completion', 'Active FEA', 'Konsolidado Barangays',
                'CDR Status', 'FEA Status', 'Monthly FR Registration Trend', 'Barangay Geographic Classification',
                'Cases and Areas Requiring Attention',
            ])
            ->assertSee('No CDR cases.')
            ->assertSee('No FEA workspaces.')
            ->assertSee('No registrations in the last 12 months.')
            ->assertSee('No barangays with a current classification.')
            ->assertSee('No cases or areas require attention.')
            ->assertDontSee('ib39FullMap')
            ->assertDontSee('Classification Summary')
            ->assertDontSee('Reported Area FRs')
            ->assertDontSee('E-CLIP Case Stage');

        $this->assertSame(4, substr_count($response->getContent(), 'class="ib39-kpi"'));
        $this->assertSame(4, substr_count($response->getContent(), '<canvas data-ib39-chart='));
        $this->assertSame([0, 0, 0, 0], array_values($response->viewData('stats')));

        $charts = $this->payload($response);
        $this->assertSame([0, 0, 0], $charts['cdr']['counts']);
        $this->assertSame(array_fill(0, 6, 0), $charts['fea']['counts']);
        $this->assertSame(array_fill(0, 12, 0), $charts['registrations']['counts']);
        $this->assertSame([0, 0, 0, 0], $charts['geography']['counts']);
        $this->assertSame([0, 0, 0, 0], $charts['geography']['percentages']);
        $this->assertSame(array_column(MapBarangay::legend(), 'color'), $charts['geography']['colors']);
    }

    public function test_case_counts_use_registrations_cdr_status_and_one_overall_fea_status_per_workspace(): void
    {
        app(RcspAreaHistoryService::class)->record($this->barangay, '2026-08-01', 42);
        $this->case('FR-OLD', '2025-12-31');
        $this->case('FR-PENDING', '2026-01-01')->cdrProcessing()->create(['status' => Ib39CdrStatus::Pending]);

        $ongoing = $this->case('FR-ONGOING', '2026-12-01', firearms: true);
        $ongoing->cdrProcessing()->create(['status' => Ib39CdrStatus::Ongoing]);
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
        $this->assertSame(['Pending', 'Ongoing', 'Completed'], $charts['cdr']['labels']);
        $this->assertSame([1, 1, 1], $charts['cdr']['counts']);
        $this->assertSame([33.3, 33.3, 33.3], $charts['cdr']['percentages']);
        $this->assertSame(
            ['Pending' => 1, 'Ready for Processing' => 0, 'Processing' => 1, 'For Compliance' => 0, 'Completed' => 0, 'Not Applicable' => 1],
            array_combine($charts['fea']['labels'], $charts['fea']['counts']),
        );
        $this->assertSame("Jan '26", $charts['registrations']['labels'][0]);
        $this->assertSame("Dec '26", $charts['registrations']['labels'][11]);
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
            ->assertSee('Needs Classification (missing reported FR count)')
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
        InfestationRule::query()->where('status', 'Recovery')->update(['label' => '0–9 FRs </script>']);
        InfestationRule::query()->where('status', 'Expansion')->update(['label' => null]);
        $record = app(RcspAreaHistoryService::class)->record($this->barangay, '2026-09-02', 0);
        $record['area']->update(['geometry' => ['type' => 'Polygon', 'coordinates' => [[[12.345678, 98.765432]]]]]);

        $response = $this->dashboard()->assertDontSee('12.345678')->assertDontSee('98.765432');
        $chart = $this->payload($response)['geography'];
        $this->assertSame('10–14 FRs', $chart['ranges'][2]);
        $this->assertSame('0–9 FRs </script>', $chart['ranges'][3]);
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

        foreach (['pswdo', 'japic', 'mblrc', 'afp', 'lgu', 'gov_agency', 'admin', 'super_admin'] as $role) {
            $this->actingAs(User::factory()->role($role)->create())
                ->get(route('ib39.dashboard'))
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

    private function dashboard(): TestResponse
    {
        return $this->actingAs($this->ib39)->get(route('ib39.dashboard'))->assertOk();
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
