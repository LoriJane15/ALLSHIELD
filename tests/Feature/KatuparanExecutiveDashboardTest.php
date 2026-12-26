<?php

namespace Tests\Feature;

use App\Models\GovAgency;
use App\Models\Municipality;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class KatuparanExecutiveDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_katuparan_admin_dashboard_uses_vertical_shield_shell_and_executive_layout(): void
    {
        $admin = User::factory()->role('admin')->create(['name' => 'Katuparan Admin']);
        Municipality::create(['name' => 'Digos City']);
        GovAgency::create([
            'name' => 'Department of the Interior and Local Government',
            'acronym' => 'DILG',
        ]);

        $response = $this->actingAs($admin)->get(route('admin.dashboard'));

        $response->assertOk()
            ->assertSee('vertical-layout-light/style.css', false)
            ->assertDontSee('horizontal-layout-light/style.css', false)
            ->assertSee('sa-shield-shell', false)
            ->assertSee('sa-dashboard-clean sa-dashboard-shield', false)
            ->assertSee('superadmin-dashboard.css', false)
            ->assertSee('katuparan-dashboard.css', false)
            ->assertSee('Retooled Community Support Program Implementation Progress')
            ->assertSee('Regional Coverage Map')
            ->assertSee('Municipality Overview')
            ->assertSee('rcspProgressChart', false)
            ->assertSee('heroMap', false);
    }

    public function test_katuparan_admin_subpages_use_vertical_shield_shell(): void
    {
        $admin = User::factory()->role('admin')->create();

        foreach ([
            route('admin.clusters.index'),
            route('admin.clusters.show', 'basic-services'),
            route('admin.agencies.index'),
            route('admin.locations.index'),
            route('admin.rcsp.index'),
            route('admin.implan.index'),
            route('admin.users.index'),
            route('chat.index'),
        ] as $uri) {
            $this->actingAs($admin)
                ->get($uri)
                ->assertOk()
                ->assertSee('vertical-layout-light/style.css', false)
                ->assertDontSee('horizontal-layout-light/style.css', false)
                ->assertSee('sa-shield-shell', false);
        }
    }

    public function test_all_user_roles_receive_vertical_shield_side_navigation(): void
    {
        $municipality = Municipality::create(['name' => 'Digos City']);
        $agency = GovAgency::create([
            'name' => 'Department of Social Welfare and Development',
            'acronym' => 'DSWD',
        ]);

        foreach (array_keys(config('shield.roles')) as $role) {
            $user = match ($role) {
                'lgu' => User::factory()->lgu($municipality->id)->create(),
                'gov_agency' => User::factory()->govAgency($agency->id)->create(),
                default => User::factory()->role($role)->create(),
            };

            $this->actingAs($user)
                ->get(route($user->homeRoute()))
                ->assertOk()
                ->assertSee('vertical-layout-light/style.css', false)
                ->assertDontSee('horizontal-layout-light/style.css', false)
                ->assertSee('sa-shield-shell', false);
        }
    }
}
