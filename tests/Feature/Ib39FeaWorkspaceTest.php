<?php

namespace Tests\Feature;

use App\Enums\Ib39FrCategory;
use App\Models\Barangay;
use App\Models\Municipality;
use App\Models\User;
use App\Services\Ib39SurfacedFormerRebelService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class Ib39FeaWorkspaceTest extends TestCase
{
    use RefreshDatabase;

    public function test_queue_and_workspace_are_limited_to_active_39th_ib_users(): void
    {
        $processing = $this->processing();
        $routes = [route('ib39.fea.index'), route('ib39.fea.show', $processing)];

        foreach ($routes as $url) {
            $this->get($url)->assertRedirect(route('login'));
        }

        $inactive = User::factory()->role('39th_ib')->create(['is_active' => false]);
        foreach ($routes as $url) {
            $this->actingAs($inactive)->get($url)->assertRedirect(route('login'));
        }

        foreach ($this->otherRoles() as $role) {
            $user = User::factory()->role($role)->create();
            foreach ($routes as $url) {
                $this->actingAs($user)->get($url)->assertForbidden();
            }
        }

        $actor = User::factory()->role('39th_ib')->create();
        foreach ($routes as $url) {
            $this->actingAs($actor)->get($url)->assertOk();
        }
    }

    public function test_queue_displays_approved_columns_status_and_navigation_entry(): void
    {
        $processing = $this->processing();
        $actor = User::factory()->role('39th_ib')->create();

        $this->actingAs($actor)->get(route('ib39.fea.index'))
            ->assertOk()
            ->assertSee('Firearms, Explosives, and Ammunition Processing')
            ->assertSee('Former Rebel Reference')
            ->assertSee('Pending')
            ->assertSee('View Firearms, Explosives, and Ammunition Record')
            ->assertSee('Firearms, Explosives, and Ammunition processing is unavailable until the required Provincial Social Welfare and Development Office enrollment forms are completed.')
            ->assertSee(route('ib39.fea.show', $processing));
    }

    public function test_workspace_lists_six_requirements_with_read_only_controls_while_locked(): void
    {
        $processing = $this->processing();
        $actor = User::factory()->role('39th_ib')->create();
        $response = $this->actingAs($actor)->get(route('ib39.fea.show', $processing))->assertOk();

        $response->assertSee('Pending')
            ->assertDontSee('FR Summary')
            ->assertDontSee('Document Requirements')
            ->assertSee('class="doc-nav-list" role="tablist"', false)
            ->assertDontSee('data-form="tir"', false)
            ->assertDontSee('data-form="cvif"', false)
            ->assertDontSee('data-form="ptis-main"', false)
            ->assertDontSee('data-form="justification"', false)
            ->assertSeeInOrder(['Document Checklist', '<main class="process-workspace-main">', 'Preview', 'Comments &amp; Remarks', 'Document History'], false)
            ->assertSee('Technical Inspection Report')
            ->assertSee('Cost Valuation of Inventoried Firearms')
            ->assertSee('Property Turn-In Slip')
            ->assertSee('Justification on the Technical Inspection Report and the Cost Valuation Certificate or Cost Valuation of Inventoried Firearms')
            ->assertSee('Photograph of the firearm')
            ->assertSee('Photograph of the Former Rebel with the firearm')
            ->assertSee('Firearms, Explosives, and Ammunition processing is unavailable until the required Provincial Social Welfare and Development Office enrollment forms are completed.')
            ->assertSee('Preview')
            ->assertDontSee('Preview Saved Draft')
            ->assertDontSee('View Upload History')
            ->assertDontSee('No document history recorded.')
            ->assertDontSee('class="metadata-grid"', false)
            ->assertDontSee('class="document-history"', false)
            ->assertDontSee('Document File')
            ->assertDontSee('Open Official Form Editor')
            ->assertDontSee('Start Preliminary Work')
            ->assertDontSee('Update Preliminary Work')
            ->assertDontSee('Upload Final TIR')
            ->assertDontSee('Upload Final CVIF')
            ->assertDontSee('Upload Final PTIS')
            ->assertDontSee('Upload Final Justification Form')
            ->assertDontSee('Upload Photo — Photograph of the firearm')
            ->assertDontSee('Upload Photo — Photograph of the FR with the firearm')
            ->assertDontSee('Existing Private Draft Versions — DRAFT — NOT FINAL')
            ->assertDontSee('Existing draft uploads and their immutable histories remain available.')
            ->assertDontSee('No private draft file uploaded.')
            ->assertDontSee('This photograph requirement does not have a text-form editor.')
            ->assertDontSee('Private Photo Upload — DRAFT — NOT FINAL')
            ->assertDontSee('JPEG or PNG only. Maximum 20 MiB. Files are stored privately as immutable versions.')
            ->assertDontSee('No private photo uploaded.')
            ->assertDontSee('type="file"', false)
            ->assertDontSee('type="button" disabled', false);
        $this->assertSame(6, $processing->documents()->count());
        foreach ($processing->documents as $document) {
            $response->assertSee('data-fea-tab-target="document-pane-'.$document->id.'"', false)
                ->assertSee('id="document-pane-'.$document->id.'" role="tabpanel"', false);
        }
    }

    public function test_workspace_reuses_eligibility_and_loaded_fr_across_document_controls(): void
    {
        $processing = $this->processing();
        $actor = User::factory()->role('39th_ib')->create();
        $queries = [];
        DB::listen(function ($query) use (&$queries): void {
            $queries[] = $query->sql;
        });

        $this->actingAs($actor)->get(route('ib39.fea.show', $processing))
            ->assertOk()
            ->assertSee('Comments &amp; Remarks', false)
            ->assertSee('Document History');

        $eligibilityQueries = array_filter($queries, fn (string $sql): bool => str_contains($sql, 'ib39_cdr_processings')
            && str_contains($sql, 'japic_certification_processings'));
        $directFrLoads = array_filter($queries, fn (string $sql): bool => str_starts_with($sql, 'select * from "ib39_surfaced_former_rebels" where'));

        $this->assertCount(1, $eligibilityQueries);
        $this->assertLessThanOrEqual(1, count($directFrLoads));
    }

    public function test_soft_deleted_parent_is_absent_from_queue_and_workspace_is_denied(): void
    {
        $processing = $this->processing();
        $processing->surfacedFormerRebel->delete();
        $actor = User::factory()->role('39th_ib')->create();

        $this->actingAs($actor)->get(route('ib39.fea.index'))
            ->assertOk()
            ->assertDontSee($processing->surfacedFormerRebel->reference_number);
        $this->actingAs($actor)->get(route('ib39.fea.show', $processing))->assertForbidden();
    }

    public function test_year_and_search_find_authorized_processing_records_across_pages(): void
    {
        $target = $this->processing();
        $parent = $target->surfacedFormerRebel;
        $target->forceFill(['created_at' => '2025-12-31 23:59:59'])->save();
        $actor = User::factory()->role('39th_ib')->create();
        $route = 'ib39.fea.index';

        foreach (range(1, 21) as $index) {
            $record = $parent->replicate()->forceFill(['reference_number' => 'QUEUE-YEAR-'.$index]);
            $record->save();
            $record->feaProcessing()->create(['created_at' => '2026-01-01 00:00:00']);
        }
        $deleted = $parent->replicate()->forceFill(['reference_number' => 'DELETED-QUEUE-YEAR']);
        $deleted->save();
        $deleted->feaProcessing()->create(['created_at' => '2024-01-01 00:00:00']);
        $deleted->delete();

        $this->actingAs($actor)->get(route($route))->assertOk()
            ->assertViewHas('years', [2026, 2025])->assertDontSee($parent->reference_number);
        $this->get(route($route, ['year' => 2026, 'search' => $parent->barangay->name]))->assertOk()
            ->assertViewHas('years', [2026, 2025])
            ->assertViewHas('processings', fn ($page) => $page->total() === 21)
            ->assertSee('year=2026', false)->assertSee('search=FEA%20Barangay', false)->assertSee('page=2', false);
        foreach ([$parent->reference_number, $parent->category->value, $parent->barangay->name, $parent->municipality->name, $parent->province] as $search) {
            $this->get(route($route, ['year' => 2025, 'search' => strtolower($search)]))->assertOk()
                ->assertViewHas('processings', fn ($page) => $page->getCollection()->modelKeys() === [$target->id]);
        }
        $this->get(route($route, ['year' => ['invalid']]))->assertOk()->assertViewHas('year', null);
        $this->get(route($route, ['year' => 2024]))->assertOk()->assertViewHas('processings', fn ($page) => $page->total() === 0);
    }

    private function processing()
    {
        $municipality = Municipality::query()->create(['name' => 'FEA Municipality']);
        $barangay = Barangay::query()->create(['municipality_id' => $municipality->id, 'name' => 'FEA Barangay']);
        $actor = User::factory()->role('39th_ib')->create();
        $record = app(Ib39SurfacedFormerRebelService::class)->create([
            'first_name' => 'Synthetic',
            'last_name' => 'Workspace',
            'category' => Ib39FrCategory::RegularMember->value,
            'municipality_id' => $municipality->id,
            'barangay_id' => $barangay->id,
            'surfaced_at' => '2026-08-30',
            'possessed_firearms' => true,
        ], $actor);

        return $record->feaProcessing()->firstOrFail();
    }

    private function otherRoles(): array
    {
        return [
            'super_admin', 'admin', 'lgu', 'gov_agency', 'mblrc', 'afp',
        ];
    }
}
