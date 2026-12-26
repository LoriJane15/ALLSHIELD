<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\GovAgency;
use App\Models\Municipality;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SuperAdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_dashboard_renders_all_report_sections_cleanly(): void
    {
        $superAdmin = User::factory()->role('super_admin')->create(['name' => 'Super Admin User']);
        $municipality = Municipality::create(['name' => 'Digos City']);
        User::factory()->role('lgu')->create(['municipality_id' => $municipality->id, 'is_active' => true]);

        $agency = GovAgency::create([
            'name' => 'Department of Social Welfare and Development',
            'acronym' => 'DSWD',
        ]);

        AuditLog::create([
            'user_id' => $superAdmin->id,
            'action' => 'updated',
            'entity_type' => GovAgency::class,
            'entity_id' => $agency->id,
        ]);

        $response = $this->actingAs($superAdmin)->get(route('super_admin.dashboard'));

        $response->assertOk()
            ->assertSee('Municipal Retooled Community Support Program Progress Report')
            ->assertSee('Cross-Workflow Pending Queue')
            ->assertSee('Role Distribution &amp; Coverage Gaps', false)
            ->assertSee('System Audit Trail')
            ->assertSee('No active user: Department of Social Welfare and Development')
            ->assertSee('AUD-00000001')
            ->assertDontSee('Implementation Breakdown')
            ->assertDontSee('Agency Engagement &amp; IMPLAN Fulfillment', false)
            ->assertDontSee('Document Overview &amp; Verification Log', false);
    }

    public function test_non_super_admin_cannot_access_super_admin_dashboard(): void
    {
        $lguUser = User::factory()->role('lgu')->create();

        $this->actingAs($lguUser)
            ->get(route('super_admin.dashboard'))
            ->assertForbidden();
    }

    public function test_agency_registry_pagination_defaults_to_ten_and_preserves_search_and_per_page(): void
    {
        $superAdmin = User::factory()->role('super_admin')->create();

        foreach (range(1, 16) as $index) {
            $suffix = str_pad((string) $index, 2, '0', STR_PAD_LEFT);
            GovAgency::create([
                'name' => "Pagination Agency {$suffix}",
                'acronym' => "PAG{$suffix}",
            ]);
        }

        $this->actingAs($superAdmin)
            ->get(route('super_admin.agencies.index', ['search' => 'PAG']))
            ->assertOk()
            ->assertSee('Agency registry pagination')
            ->assertSee('Showing')
            ->assertSee('PAG01')
            ->assertDontSee('PAG11')
            ->assertSee('search=PAG', false);

        $this->actingAs($superAdmin)
            ->get(route('super_admin.agencies.index', ['search' => 'PAG', 'per_page' => 15, 'page' => 1]))
            ->assertOk()
            ->assertSee('PAG15')
            ->assertDontSee('PAG16')
            ->assertSee('per_page=15', false);
    }
}
