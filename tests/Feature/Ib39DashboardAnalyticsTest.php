<?php

namespace Tests\Feature;

use App\Enums\Ib39CdrDocumentSource;
use App\Enums\Ib39CdrStatus;
use App\Enums\Ib39FeaComplianceStatus;
use App\Enums\Ib39FeaDocumentStatus;
use App\Enums\Ib39FeaDocumentType;
use App\Enums\Ib39FrCategory;
use App\Enums\JapicCertificationStatus;
use App\Models\Barangay;
use App\Models\Ib39SurfacedFormerRebel;
use App\Models\JapicCertificationProcessing;
use App\Models\Municipality;
use App\Models\User;
use App\Services\RcspAreaHistoryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class Ib39DashboardAnalyticsTest extends TestCase
{
    use RefreshDatabase;

    private User $ib39;

    private Municipality $municipality;

    private Barangay $barangayA;

    private Barangay $barangayB;

    protected function setUp(): void
    {
        parent::setUp();

        $this->ib39 = User::factory()->role('39th_ib')->create();

        $this->municipality = Municipality::query()->create(['name' => 'Sulop']);
        $this->barangayA = Barangay::query()->create([
            'municipality_id' => $this->municipality->id,
            'name' => 'Harada Butai',
        ]);
        $this->barangayB = Barangay::query()->create([
            'municipality_id' => $this->municipality->id,
            'name' => 'New Cebu',
        ]);
    }

    public function test_empty_dashboard_renders_safely_with_valid_chart_json(): void
    {
        $response = $this->actingAs($this->ib39)
            ->get(route('ib39.dashboard'))
            ->assertOk()
            ->assertSee('Surfaced FR Profiles')
            ->assertSee('CDR Pending')
            ->assertSee('Active FEA Processing')
            ->assertSee('Konsolidado Barangays')
            ->assertSee('No active cases currently in CDR, JAPIC Certification, or PSWDO Enrollment.')
            ->assertSee('No pending items requiring attention.');

        $stageChartData = $response->viewData('stageChartData');
        $this->assertSame(['CDR', 'JAPIC Certification', 'PSWDO Enrollment'], $stageChartData['labels']);
        $this->assertSame([0, 0, 0], $stageChartData['counts']);
        $this->assertSame(0, $stageChartData['total']);

        preg_match('/<script type="application\/json" id="ib39StageChartData">(.*?)<\/script>/s', $response->getContent(), $matches);
        $this->assertNotEmpty($matches[1] ?? null);
        $decoded = json_decode($matches[1], true);
        $this->assertIsArray($decoded);
        $this->assertSame([0, 0, 0], $decoded['counts']);
    }

    public function test_dashboard_metrics_prevent_double_counting_exclude_fea_from_stages_and_hide_fr_names(): void
    {
        // Geographic records (manually maintained, separate from registered FR count)
        app(RcspAreaHistoryService::class)->record($this->barangayA, '2026-09-01', 6);
        app(RcspAreaHistoryService::class)->record($this->barangayA, '2026-09-05', 22); // Konsolidado
        app(RcspAreaHistoryService::class)->record($this->barangayB, '2026-09-03', 16); // Rekonsilido

        // FR 1: Pending CDR (oldest), with firearms + active FEA for compliance
        $fr1 = $this->createSurfacedFr('FR-DASH-001', 'SecretAlpha', 'HiddenOne', '2026-08-01', true);
        $fr1->cdrProcessing()->create([
            'status' => Ib39CdrStatus::Ongoing,
        ]);
        $fea1 = $fr1->feaProcessing()->create([]);
        $fea1->documents()->create([
            'document_type' => Ib39FeaDocumentType::Cvif,
            'is_required' => true,
            'status' => Ib39FeaDocumentStatus::Processing,
            'compliance_status' => Ib39FeaComplianceStatus::ReturnedForCompliance,
        ]);

        // FR 2: Completed CDR, pending JAPIC Certification
        $fr2 = $this->createSurfacedFr('FR-DASH-002', 'SecretBeta', 'HiddenTwo', '2026-08-10', false);
        $cdr2 = $fr2->cdrProcessing()->create([
            'status' => Ib39CdrStatus::Completed,
            'completed_at' => now(),
            'completed_by' => $this->ib39->id,
        ]);
        $cdrDoc2 = $cdr2->finalDocument()->create([
            'source_type' => Ib39CdrDocumentSource::Uploaded,
            'storage_path' => 'private/cdr/fr2.pdf',
            'original_filename' => 'fr2.pdf',
            'mime_type' => 'application/pdf',
            'size_bytes' => 1024,
            'sha256' => hash('sha256', 'fr2'),
            'created_by' => $this->ib39->id,
            'finalized_at' => now(),
        ]);
        JapicCertificationProcessing::query()->forceCreate([
            'ib39_surfaced_former_rebel_id' => $fr2->id,
            'triggering_cdr_final_document_id' => $cdrDoc2->id,
            'status' => JapicCertificationStatus::Pending,
            'received_at' => now(),
            'due_at' => now()->addDays(14),
            'assigned_to' => $this->ib39->id,
            'lock_version' => 0,
        ]);

        // FR 3: Completed CDR + Completed JAPIC, in PSWDO Enrollment
        $fr3 = $this->createSurfacedFr('FR-DASH-003', 'SecretGamma', 'HiddenThree', '2026-08-15', false);
        $cdr3 = $fr3->cdrProcessing()->create([
            'status' => Ib39CdrStatus::Completed,
            'completed_at' => now(),
            'completed_by' => $this->ib39->id,
        ]);
        $cdrDoc3 = $cdr3->finalDocument()->create([
            'source_type' => Ib39CdrDocumentSource::Uploaded,
            'storage_path' => 'private/cdr/fr3.pdf',
            'original_filename' => 'fr3.pdf',
            'mime_type' => 'application/pdf',
            'size_bytes' => 1024,
            'sha256' => hash('sha256', 'fr3'),
            'created_by' => $this->ib39->id,
            'finalized_at' => now(),
        ]);
        $japic3 = JapicCertificationProcessing::query()->forceCreate([
            'ib39_surfaced_former_rebel_id' => $fr3->id,
            'triggering_cdr_final_document_id' => $cdrDoc3->id,
            'status' => JapicCertificationStatus::Completed,
            'received_at' => now(),
            'due_at' => now()->addDays(14),
            'assigned_to' => $this->ib39->id,
            'lock_version' => 0,
        ]);
        $japicVer3 = $japic3->documentVersions()->create([
            'version_number' => 1,
            'storage_path' => 'private/japic/fr3.pdf',
            'original_filename' => 'japic3.pdf',
            'mime_type' => 'application/pdf',
            'size_bytes' => 1024,
            'sha256' => hash('sha256', 'japic3'),
            'uploaded_by' => $this->ib39->id,
            'uploaded_at' => now(),
            'all_signatories_confirmed' => true,
            'correct_final_confirmed' => true,
        ]);
        $japic3->forceFill(['current_final_version_id' => $japicVer3->id])->save();
        $fr3->pswdoEnrollment()->create([]);

        $response = $this->actingAs($this->ib39)
            ->get(route('ib39.dashboard'))
            ->assertOk()
            ->assertSee('FR-DASH-001')
            ->assertSee('Konsolidado')
            ->assertSee('Rekonsilido')
            ->assertSee('Expansion')
            ->assertSee('Recovery')
            ->assertDontSee('SecretAlpha')
            ->assertDontSee('HiddenOne')
            ->assertDontSee('SecretBeta')
            ->assertDontSee('SecretGamma');

        $stats = $response->viewData('stats');
        $this->assertSame(3, $stats['registered_frs']);
        $this->assertSame(38, $stats['total_frs']); // 22 + 16, separate from registered_frs (3)
        $this->assertSame(1, $stats['cdr_pending']);
        $this->assertSame(1, $stats['active_fea']);
        $this->assertSame(1, $stats['highest_threat_count']);

        $stageChartData = $response->viewData('stageChartData');
        $this->assertSame([1, 1, 1], $stageChartData['counts']);
        $this->assertSame(3, $stageChartData['total']);

        // Attention table is deterministic (oldest first, max 5)
        $attention = $response->viewData('attentionItems');
        $this->assertLessThanOrEqual(5, $attention->count());
        $this->assertSame('FR-DASH-001', $attention->first()['reference']);
        $this->assertSame('CDR', $attention->first()['type']);
    }

    public function test_unrelated_roles_cannot_access_39th_ib_dashboard(): void
    {
        $pswdo = User::factory()->role('pswdo')->create();

        $this->actingAs($pswdo)
            ->get(route('ib39.dashboard'))
            ->assertForbidden();
    }

    public function test_notifications_mark_all_read_works_for_39th_ib_user(): void
    {
        $id = (string) Str::uuid();
        DB::table('notifications')->insert([
            'id' => $id,
            'type' => 'Tests\\Ib39DashboardNotification',
            'notifiable_type' => $this->ib39->getMorphClass(),
            'notifiable_id' => $this->ib39->id,
            'data' => json_encode(['title' => 'CDR Update', 'message' => 'Case updated', 'url' => '/39th-ib']),
            'read_at' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->assertSame(1, $this->ib39->fresh()->unreadNotifications()->count());

        $this->actingAs($this->ib39)
            ->post(route('notifications.mark-all-read'))
            ->assertRedirect();

        $this->assertSame(0, $this->ib39->fresh()->unreadNotifications()->count());
    }

    private function createSurfacedFr(
        string $reference,
        string $firstName,
        string $lastName,
        string $surfacedAt,
        bool $firearms,
    ): Ib39SurfacedFormerRebel {
        $record = new Ib39SurfacedFormerRebel([
            'first_name' => $firstName,
            'last_name' => $lastName,
            'category' => Ib39FrCategory::cases()[0],
            'province' => Ib39SurfacedFormerRebel::DEFAULT_PROVINCE,
            'municipality_id' => $this->municipality->id,
            'barangay_id' => $this->barangayA->id,
            'surfaced_at' => Carbon::parse($surfacedAt),
            'possessed_firearms' => $firearms,
        ]);
        $record->reference_number = $reference;
        $record->created_by = $this->ib39->id;
        $record->save();

        return $record;
    }
}
