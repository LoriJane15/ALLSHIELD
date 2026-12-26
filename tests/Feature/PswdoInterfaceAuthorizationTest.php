<?php

namespace Tests\Feature;

use App\Enums\Ib39FrCategory;
use App\Enums\PswdoEnrollmentDocumentType;
use App\Models\JapicCertificationProcessing;
use App\Models\Municipality;
use App\Models\PswdoEnrollment;
use App\Models\User;
use App\Services\Ib39SurfacedFormerRebelService;
use App\Services\PswdoEnrollmentIntakeService;
use DOMDocument;
use DOMXPath;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class PswdoInterfaceAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_enrollment_year_preserves_eligibility_and_existing_status_filters(): void
    {
        [$pending, $pswdo] = $this->enrollment();
        [$completed] = $this->enrollment();
        [$older] = $this->enrollment();
        [$deleted] = $this->enrollment();
        [$ineligible] = $this->enrollment();
        [$cancelled] = $this->enrollment();
        $pending->forceFill(['created_at' => '2026-01-01 00:00:00', 'updated_at' => '2027-01-01'])->save();
        $completed->forceFill(['created_at' => '2026-01-01 00:00:00'])->save();
        $older->forceFill(['created_at' => '2025-12-31 23:59:59'])->save();
        $deleted->forceFill(['created_at' => '2024-01-01'])->save();
        $deleted->surfacedFormerRebel->delete();
        $ineligible->forceFill(['created_at' => '2023-01-01'])->save();
        $ineligible->surfacedFormerRebel->japicCertificationProcessing()->update(['current_final_version_id' => null]);
        $cancelled->forceFill(['created_at' => '2022-01-01'])->save();
        $parent = $cancelled->surfacedFormerRebel;
        $parent->cancellation()->forceCreate([
            'previous_overall_status' => 'JAPIC Certified', 'cancelled_by' => $parent->created_by,
            'cancelled_at' => now(), 'reason' => 'Cancellation filter fixture',
        ]);
        foreach (PswdoEnrollmentDocumentType::cases() as $type) {
            $this->recordFinal($completed, $type, $pswdo, '2027-01-01');
        }

        $route = 'pswdo.enrollments.index';
        $this->actingAs($pswdo)->get(route($route, ['year' => 2026, 'status' => 'pending']))->assertOk()
            ->assertViewHas('years', [2026, 2025])->assertSee('name="status" value="pending"', false)
            ->assertViewHas('enrollments', fn ($page) => $page->getCollection()->modelKeys() === [$pending->id]);
        $this->get(route($route, ['year' => 2026, 'status' => 'completed']))->assertOk()
            ->assertViewHas('years', [2026, 2025])
            ->assertViewHas('enrollments', fn ($page) => $page->getCollection()->modelKeys() === [$completed->id]);
        $this->get(route($route, ['year' => 2025]))->assertOk()
            ->assertViewHas('enrollments', fn ($page) => $page->getCollection()->modelKeys() === [$older->id]);
        $this->get(route($route, ['year' => ['invalid']]))->assertOk()->assertViewHas('year', null)
            ->assertViewHas('enrollments', fn ($page) => $page->total() === 3);
    }

    public function test_pswdo_home_empty_states_and_only_document_upload_and_comment_mutations_are_truthful(): void
    {
        $pswdo = User::factory()->role('pswdo')->create();
        $this->assertSame('pswdo.dashboard', $pswdo->homeRoute());
        $dashboard = $this->actingAs($pswdo)->get(route('pswdo.dashboard'))->assertOk()->assertSee('No surfaced Former Rebel currently')
            ->assertViewHas('reportingYears', [now()->year])
            ->assertViewHas('received', 0)
            ->assertViewHas('requiringCompletion', 0)
            ->assertViewHas('completed', 0)
            ->assertViewHas('documentCompletion', fn ($documents) => $documents->pluck('percentage')->all() === [0, 0, 0, 0]
                && $documents->pluck('expected')->all() === [0, 0, 0, 0]);
        $emptyTrend = array_merge(array_fill(0, now()->month, 0), array_fill(0, 12 - now()->month, null));
        $this->assertSame($emptyTrend, $dashboard->viewData('monthlyTrend')['received']);
        $this->assertSame($emptyTrend, $dashboard->viewData('monthlyTrend')['completed']);
        $this->actingAs($pswdo)->get(route('pswdo.enrollments.index'))->assertOk()->assertSee('No eligible surfaced Former Rebels');

        $mutations = collect(app('router')->getRoutes()->getRoutes())
            ->filter(fn ($route) => str_starts_with($route->getName() ?? '', 'pswdo.') && ! in_array('GET', $route->methods(), true))
            ->mapWithKeys(fn ($route) => [$route->getName() => $route->methods()[0]])->all();
        $this->assertSame([
            'pswdo.enrollments.comments.store' => 'POST',
            'pswdo.enrollments.eclip-draft.update' => 'PUT',
            'pswdo.enrollments.eclip-draft.regenerate-docx' => 'POST',
            'pswdo.enrollments.initial-interview-draft.update' => 'PUT',
            'pswdo.enrollments.profiling-interview-draft.update' => 'PUT',
            'pswdo.enrollments.endorsement-letter-draft.update' => 'PUT',
            'pswdo.enrollments.documents.store' => 'POST',
        ], $mutations);
    }

    public function test_dashboard_reports_intake_and_final_documents_at_the_selected_cutoff(): void
    {
        $this->travelTo(now()->setDate(2026, 4, 15)->setTime(12, 0));
        [$crossYear, $pswdo] = $this->enrollment();
        [$yearEnd] = $this->enrollment();
        [$incomplete] = $this->enrollment();
        [$deleted] = $this->enrollment();
        [$cancelled] = $this->enrollment();
        $crossYear->forceFill(['created_at' => '2025-11-12', 'updated_at' => now()])->save();
        $yearEnd->forceFill(['created_at' => '2025-12-03', 'updated_at' => now()])->save();
        $incomplete->forceFill(['created_at' => '2026-02-01'])->save();
        $deleted->forceFill(['created_at' => '2023-02-01'])->save();
        $deleted->surfacedFormerRebel->delete();
        $cancelled->forceFill(['created_at' => '2024-02-01'])->save();
        $record = $cancelled->surfacedFormerRebel;
        $record->cancellation()->forceCreate([
            'ib39_surfaced_former_rebel_id' => $record->id,
            'previous_overall_status' => 'JAPIC Certified',
            'cancelled_by' => $record->created_by,
            'cancelled_at' => now(),
            'reason' => 'Excluded from reporting',
        ]);
        foreach (PswdoEnrollmentDocumentType::prerequisites() as $type) {
            $this->recordFinal($crossYear, $type, $pswdo, '2025-12-30 08:00:00');
            $this->recordFinal($yearEnd, $type, $pswdo, '2025-12-31 08:00:00');
        }
        $this->recordFinal($crossYear, PswdoEnrollmentDocumentType::EndorsementLetter, $pswdo, '2026-01-08 09:00:00');
        $this->recordFinal($yearEnd, PswdoEnrollmentDocumentType::EndorsementLetter, $pswdo, '2025-12-31 23:59:59');
        $this->recordFinal($incomplete, PswdoEnrollmentDocumentType::EclipEnrollmentForm, $pswdo, '2026-02-05 11:59:59');
        $this->recordFinal($incomplete, PswdoEnrollmentDocumentType::InitialInterviewForm, $pswdo, '2026-04-15 12:00:00');
        $this->recordFinal($incomplete, PswdoEnrollmentDocumentType::ProfilingInterviewForm, $pswdo, '2026-04-15 12:00:01');

        $past = $this->actingAs($pswdo)->get(route('pswdo.dashboard', ['chart_year' => 2025]))->assertOk()
            ->assertSee('value="2025" selected', false)
            ->assertSee(route('pswdo.enrollments.workspace', $incomplete), false)
            ->assertViewHas('reportingYears', [2026, 2025])
            ->assertViewHas('received', 2)
            ->assertViewHas('requiringCompletion', 1)
            ->assertViewHas('completed', 1)
            ->assertViewHas('documentCompletion', fn ($documents) => $documents->pluck('percentage')->all() === [100, 100, 100, 50]
                && $documents->pluck('expected')->all() === [2, 2, 2, 2]);
        $this->assertSame(['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'], $past->viewData('monthlyTrend')['labels']);
        $this->assertSame([...array_fill(0, 10, 0), 1, 1], $past->viewData('monthlyTrend')['received']);
        $this->assertSame([...array_fill(0, 11, 0), 1], $past->viewData('monthlyTrend')['completed']);
        $this->assertDashboardPresentation($past->getContent(), 2025);

        foreach ([[], ['chart_year' => 'invalid'], ['chart_year' => [2025]], ['chart_year' => 2024], ['chart_year' => 2027]] as $query) {
            $current = $this->get(route('pswdo.dashboard', $query))->assertOk()
                ->assertSee('value="2026" selected', false)
                ->assertViewHas('received', 1)
                ->assertViewHas('requiringCompletion', 1)
                ->assertViewHas('completed', 1)
                ->assertViewHas('documentCompletion', fn ($documents) => $documents->pluck('percentage')->all() === [100, 100, 67, 67]
                    && $documents->pluck('expected')->all() === [3, 3, 3, 3]);
            $this->assertSame([0, 1, 0, 0, ...array_fill(0, 8, null)], $current->viewData('monthlyTrend')['received']);
            $this->assertSame([1, 0, 0, 0, ...array_fill(0, 8, null)], $current->viewData('monthlyTrend')['completed']);
            $this->assertDashboardPresentation($current->getContent(), 2026);
        }
    }

    public function test_dashboard_completion_requires_confirmed_final_documents(): void
    {
        [$enrollment, $pswdo] = $this->enrollment();
        foreach (PswdoEnrollmentDocumentType::cases() as $type) {
            $this->recordFinal($enrollment, $type, $pswdo, now()->toDateTimeString(), ! $type->isEndorsementLetter());
        }

        $this->actingAs($pswdo)->get(route('pswdo.dashboard'))->assertOk()
            ->assertViewHas('completed', 0)
            ->assertViewHas('requiringCompletion', 1)
            ->assertViewHas('documentCompletion', fn ($documents) => $documents->pluck('percentage')->all() === [100, 100, 100, 0])
            ->assertSee(route('pswdo.enrollments.workspace', $enrollment), false);
    }

    public function test_guest_inactive_and_other_roles_cannot_enter_pswdo_routes(): void
    {
        foreach ([route('pswdo.dashboard'), route('pswdo.enrollments.index')] as $url) {
            $this->get($url)->assertRedirect(route('login'));
        }
        $inactive = User::factory()->role('pswdo')->create(['is_active' => false]);
        foreach ([route('pswdo.dashboard'), route('pswdo.enrollments.index')] as $url) {
            $this->actingAs($inactive)->get($url)->assertRedirect(route('login'));
        }
        foreach (['39th_ib', 'japic', 'admin', 'super_admin', 'lgu', 'afp', 'mblrc', 'gov_agency'] as $role) {
            $user = User::factory()->role($role)->create();
            $this->actingAs($user)->get(route('pswdo.dashboard'))->assertForbidden();
        }
    }

    public function test_profile_workspace_and_progress_display_only_for_eligible_enrollment(): void
    {
        [$enrollment, $pswdo] = $this->enrollment();
        $this->actingAs($pswdo)->get(route('pswdo.enrollments.show', $enrollment))->assertOk()
            ->assertSee('Interface Subject')
            ->assertSee('Documents/Records')
            ->assertSeeInOrder([
                'Custodial Debriefing Report',
                'Joint Armed Forces of the Philippines–Philippine National Police Intelligence Committee Certification',
                'Provincial Social Welfare and Development Office Enrollment Documents',
                'Firearms, Explosives, and Ammunition Processing Documents',
                'Assistance Records',
            ])
            ->assertSee('href="'.route('pswdo.enrollments.records.pswdo', $enrollment).'"', false)
            ->assertSee('href="'.route('cdr.workspace', $enrollment->surfacedFormerRebel->cdrProcessing).'"', false)
            ->assertSee('href="'.route('japic.certifications.workspace', $enrollment->surfacedFormerRebel->japicCertificationProcessing).'"', false)
            ->assertDontSee('Enhanced Comprehensive Local Integration Program Enrollment Form')
            ->assertDontSee('No documents available')
            ->assertDontSee('type="file"', false)
            ->assertDontSee('Upload Final Signed PDF')
            ->assertDontSee('Replace')->assertDontSee('Delete');
        $this->actingAs($pswdo)->get(route('pswdo.enrollments.records.pswdo', $enrollment))->assertOk()
            ->assertSee('No documents available')
            ->assertDontSee('Enhanced Comprehensive Local Integration Program Enrollment Form')
            ->assertDontSee('Secure preview')
            ->assertDontSee('Secure download');
        $this->actingAs($pswdo)->get(route('pswdo.enrollments.workspace', $enrollment))->assertOk()
            ->assertSee('Upload Final Enhanced Comprehensive Local Integration Program Enrollment Form')
            ->assertSee('Enhanced Comprehensive Local Integration Program Enrollment Form drafting area', false)
            ->assertSee('Preview Draft')
            ->assertSee('Endorsement Letter')
            ->assertDontSee('For Signature');

        $enrollment->surfacedFormerRebel->cdrProcessing->update(['status' => 'Pending', 'completed_at' => null, 'completed_by' => null]);
        $this->actingAs($pswdo)->get(route('pswdo.enrollments.show', $enrollment))->assertForbidden();
    }

    public function test_non_pswdo_user_cannot_update_structured_pswdo_drafts(): void
    {
        [$enrollment] = $this->enrollment();
        $japic = User::factory()->role('japic')->create();

        $this->actingAs($japic)
            ->putJson(route('pswdo.enrollments.eclip-draft.update', $enrollment), [])
            ->assertForbidden();
        $this->actingAs($japic)
            ->putJson(route('pswdo.enrollments.initial-interview-draft.update', $enrollment), [])
            ->assertForbidden();
        $this->actingAs($japic)
            ->putJson(route('pswdo.enrollments.profiling-interview-draft.update', $enrollment), [])
            ->assertForbidden();
        $this->actingAs($japic)
            ->get(route('pswdo.enrollments.profiling-interview-draft.preview', $enrollment))
            ->assertForbidden();
        $this->actingAs($japic)
            ->get(route('pswdo.enrollments.profiling-interview-draft.download', $enrollment))
            ->assertForbidden();
        $this->actingAs($japic)
            ->putJson(route('pswdo.enrollments.endorsement-letter-draft.update', $enrollment), [])
            ->assertForbidden();
        $this->actingAs($japic)
            ->get(route('pswdo.enrollments.endorsement-letter-draft.preview', $enrollment))
            ->assertForbidden();
        $this->actingAs($japic)
            ->get(route('pswdo.enrollments.endorsement-letter-draft.download', $enrollment))
            ->assertForbidden();
    }

    public function test_show_does_not_reload_the_same_surfaced_fr_for_policy_profile_and_fea_status(): void
    {
        [$enrollment, $pswdo] = $this->enrollment();
        $surfacedFrQueries = [];
        DB::listen(function ($query) use (&$surfacedFrQueries): void {
            if (str_starts_with($query->sql, 'select * from "ib39_surfaced_former_rebels" where ')) {
                $surfacedFrQueries[] = $query->sql;
            }
        });

        $this->actingAs($pswdo)->get(route('pswdo.enrollments.show', $enrollment))->assertOk();

        $this->assertCount(1, $surfacedFrQueries, 'The show page should reuse the surfaced FR loaded for authorization.');
    }

    private function assertDashboardPresentation(string $html, int $year): void
    {
        $document = new DOMDocument;
        $document->loadHTML($html, LIBXML_NOERROR | LIBXML_NOWARNING);
        $xpath = new DOMXPath($document);

        $this->assertSame(5, $xpath->query('//p[normalize-space(.)="As of '.$year.'"]')->length);
        $this->assertSame(1, $xpath->query('//form[@method="get"]/label[@for="pswdo-reporting-year"]')->length);
        $this->assertSame(1, $xpath->query('//select[@id="pswdo-reporting-year" and @name="chart_year"]')->length);
        $this->assertSame(2, $xpath->query('//a[normalize-space(.)="See More"]')->length);
        $this->assertSame(0, $xpath->query('//*[@data-allshield-summary-grid]//a[normalize-space(.)="See More"]')->length);
        $this->assertSame(1, $xpath->query('//div[@class="pswdo-dash"]/section[@aria-labelledby="pswdo-attention-heading"]')->length);
        foreach (['doc-completion-heading', 'monthly-trend-heading'] as $heading) {
            $links = $xpath->query('//header[div/h2[@id="'.$heading.'"]]/a[normalize-space(.)="See More"]');
            $this->assertSame(1, $links->length);
            $this->assertSame(route('pswdo.enrollments.index'), $links->item(0)->getAttribute('href'));
            $this->assertFalse($links->item(0)->hasAttribute('target'));
        }
        $this->assertStringNotContainsString('Account Notifications', $html);
        $this->assertStringNotContainsString('Completed This Month', $html);
    }

    private function recordFinal(PswdoEnrollment $enrollment, PswdoEnrollmentDocumentType $type, User $actor, string $uploadedAt, bool $confirmed = true): void
    {
        $enrollment->documents()->create([
            'document_type' => $type,
            'storage_path' => 'test/'.$type->value.'.pdf',
            'original_filename' => 'final.pdf',
            'mime_type' => 'application/pdf',
            'size_bytes' => 20,
            'sha256' => hash('sha256', (string) Str::uuid()),
            'uploaded_by' => $actor->id,
            'correct_document_type_confirmed' => true,
            'belongs_to_fr_confirmed' => true,
            'final_signed_confirmed' => $confirmed,
            'uploaded_at' => $uploadedAt,
        ]);
    }

    private function enrollment(): array
    {
        $pswdo = User::factory()->role('pswdo')->create();
        $ib39 = User::factory()->role('39th_ib')->create();
        $japic = User::factory()->role('japic')->create();
        $municipality = Municipality::query()->firstOrCreate(['name' => 'Interface Municipality']);
        $record = app(Ib39SurfacedFormerRebelService::class)->create(['first_name' => 'Interface', 'last_name' => 'Subject', 'category' => Ib39FrCategory::RegularMember->value, 'municipality_id' => $municipality->id, 'surfaced_at' => '2026-09-01', 'possessed_firearms' => true], $ib39)->load('cdrProcessing');
        $cdr = $record->cdrProcessing;
        $cdrVersion = $cdr->finalDocument()->create(['source_type' => 'uploaded', 'storage_path' => "ib39/cdr/{$cdr->id}/final.pdf", 'original_filename' => 'cdr.pdf', 'mime_type' => 'application/pdf', 'size_bytes' => 20, 'sha256' => str_repeat('a', 64), 'created_by' => $ib39->id, 'finalized_at' => now()]);
        $cdr->update(['status' => 'Completed', 'completed_at' => now(), 'completed_by' => $ib39->id]);
        $processing = JapicCertificationProcessing::query()->forceCreate(['ib39_surfaced_former_rebel_id' => $record->id, 'triggering_cdr_final_document_id' => $cdrVersion->id, 'status' => 'Completed', 'received_at' => now(), 'due_at' => now()->addDays(14), 'completed_at' => now(), 'completed_by' => $japic->id, 'lock_version' => 1]);
        $final = $processing->documentVersions()->create(['version_number' => 1, 'storage_path' => "japic/certifications/{$processing->id}/final-documents/final.pdf", 'original_filename' => 'japic.pdf', 'mime_type' => 'application/pdf', 'size_bytes' => 20, 'sha256' => str_repeat('b', 64), 'uploaded_by' => $japic->id, 'all_signatories_confirmed' => true, 'correct_final_confirmed' => true, 'uploaded_at' => now()]);
        $processing->forceFill(['current_final_version_id' => $final->id])->save();
        $enrollment = DB::transaction(fn () => app(PswdoEnrollmentIntakeService::class)->receiveEligible($record->id));

        return [$enrollment, $pswdo];
    }
}
