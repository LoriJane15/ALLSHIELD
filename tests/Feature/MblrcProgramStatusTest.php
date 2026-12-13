<?php

namespace Tests\Feature;

use App\Models\FormerRebel;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MblrcProgramStatusTest extends TestCase
{
    use RefreshDatabase;

    private FormerRebel $formerRebel;

    protected function setUp(): void
    {
        parent::setUp();

        $this->formerRebel = FormerRebel::query()->create([
            'classified_id' => 'FR-#0001',
            'firstname' => 'Juan',
            'lastname' => 'Dela Cruz',
            'status' => 'Active',
        ]);
    }

    public function test_mblrc_can_record_and_update_a_non_completion_reason(): void
    {
        $user = User::factory()->role('mblrc')->create();
        $url = route('mblrc.fr.program-status.update', $this->formerRebel);
        $reason = 'Left early to attend to family responsibilities.';

        $this->actingAs($user)->putJson($url, [
            'reintegration_status' => 'not_completed',
            'non_completion_reason' => "  {$reason}  ",
        ])->assertOk()->assertJson(['success' => true]);

        $this->assertDatabaseHas('fr_program_statuses', [
            'former_rebel_id' => $this->formerRebel->id,
            'reintegration_status' => 'not_completed',
            'non_completion_reason' => $reason,
            'updated_by' => $user->name,
        ]);
        $this->assertDatabaseMissing('fr_program_statuses', [
            'former_rebel_id' => $this->formerRebel->id,
            'reintegration_status' => 'Completed',
        ]);
        $this->assertSame('Active', $this->formerRebel->fresh()->status);

        $updatedReason = 'Moved out of the province before the program ended.';
        $this->putJson($url, [
            'reintegration_status' => 'not_completed',
            'non_completion_reason' => $updatedReason,
        ])->assertOk();
        $this->assertDatabaseCount('fr_program_statuses', 1);

        $this->get(route('mblrc.fr.show', $this->formerRebel))
            ->assertOk()
            ->assertSee('value="not_completed" selected', false)
            ->assertSee('Not Completed')
            ->assertSee('Reason for Not Completing the Three-Month Reintegration Program')
            ->assertSee($updatedReason);

        foreach (['Not-Started', 'On-going', 'Completed'] as $existingStatus) {
            $this->putJson($url, [
                'reintegration_status' => $existingStatus,
                'non_completion_reason' => 'This reason should be ignored.',
            ])->assertOk();

            $this->assertDatabaseHas('fr_program_statuses', [
                'former_rebel_id' => $this->formerRebel->id,
                'reintegration_status' => $existingStatus,
                'non_completion_reason' => $updatedReason,
            ]);
        }

        $this->get(route('mblrc.fr.show', $this->formerRebel))
            ->assertOk()
            ->assertSee('Last Recorded Reason for Non-Completion')
            ->assertSee($updatedReason);
    }

    public function test_not_completed_requires_a_reason_with_letters_or_numbers(): void
    {
        $this->actingAs(User::factory()->role('mblrc')->create());
        $url = route('mblrc.fr.program-status.update', $this->formerRebel);
        $payload = ['reintegration_status' => 'not_completed'];

        $this->putJson($url, $payload)->assertUnprocessable()->assertJsonValidationErrors('non_completion_reason');

        foreach (['', " \t\n ", "\u{00A0}", '...'] as $invalidReason) {
            $this->putJson($url, $payload + ['non_completion_reason' => $invalidReason])
                ->assertUnprocessable()
                ->assertJsonValidationErrors('non_completion_reason');
        }

        $this->assertDatabaseCount('fr_program_statuses', 0);
    }

    public function test_other_roles_cannot_record_a_program_status(): void
    {
        $this->actingAs(User::factory()->role('lgu')->create())
            ->putJson(route('mblrc.fr.program-status.update', $this->formerRebel), [
                'reintegration_status' => 'not_completed',
                'non_completion_reason' => 'Moved out of the province.',
            ])->assertForbidden();

        $this->assertDatabaseCount('fr_program_statuses', 0);
    }
}
