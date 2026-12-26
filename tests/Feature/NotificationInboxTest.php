<?php

namespace Tests\Feature;

use App\Models\GovAgency;
use App\Models\Implementation;
use App\Models\Municipality;
use App\Models\User;
use App\Services\WorkflowNotificationWriter;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class NotificationInboxTest extends TestCase
{
    use RefreshDatabase;

    public function test_independent_cookie_sessions_share_database_state_and_keep_other_accounts_isolated(): void
    {
        $owner = User::factory()->role('japic')->create();
        $other = User::factory()->role('japic')->create();
        $first = $this->insert($owner, ['title' => 'First device fixture']);
        $second = $this->insert($owner, ['title' => 'Second device fixture']);
        $otherId = $this->insert($other, ['title' => 'Separate account fixture']);
        $this->travelTo(Carbon::parse('2026-12-26 15:35:00', 'Asia/Manila'));

        $a = $this->loginCookie($owner);
        $b = $this->loginCookie($owner);
        $unrelated = $this->loginCookie($other);
        $this->assertNotSame($a, $b);
        $snapshot = route('notifications.snapshot');
        $history = route('notifications.index', ['filter' => 'read']);
        $open = route('notifications.open', $first);
        $delete = route('notifications.destroy', $first);
        $read = route('notifications.mark-read', $first);

        foreach ([$a, $b] as $cookie) {
            $this->sessionRequest($cookie, 'GET', $snapshot)->assertOk()->assertJsonPath('unread', 2)
                ->assertSee('First device fixture')->assertSee('Second device fixture')
                ->assertSee('December 26, 2026 at 3:30 PM')->assertSee('2026-12-26T15:30:00+08:00');
        }
        $this->sessionRequest($unrelated, 'GET', $snapshot)->assertOk()->assertJsonPath('unread', 1)
            ->assertDontSee('First device fixture')->assertSee('Separate account fixture');
        foreach ([['POST', $open], ['POST', $read], ['DELETE', $delete]] as [$method, $url]) {
            $this->sessionRequest($unrelated, $method, $url)->assertNotFound();
        }
        foreach ([$snapshot, $history] as $url) {
            $this->sessionRequest($unrelated, 'GET', $url, headers: ['HTTP_X_NOTIFICATION_OWNER' => (string) $owner->id])
                ->assertConflict()->assertDontSee('First device fixture')->assertDontSee('Separate account fixture');
        }

        $this->sessionRequest($a, 'POST', $read)->assertRedirect();
        $this->sessionRequest($b, 'GET', $history)->assertOk()->assertSee('First device fixture')
            ->assertSee('December 26, 2026 at 3:30 PM');
        $this->travel(1)->minute();
        $this->sessionRequest($b, 'POST', $open)->assertRedirect(route('notifications.index'));
        $this->assertDatabaseHas('notifications', [
            'id' => $first, 'created_at' => '2026-12-26 15:30:00', 'read_at' => '2026-12-26 15:35:00',
        ]);
        foreach ([$a, $b] as $cookie) {
            $this->sessionRequest($cookie, 'GET', $snapshot)->assertOk()->assertJsonPath('unread', 1);
        }
        $this->sessionRequest($a, 'POST', route('notifications.mark-all-read'))->assertRedirect();
        $this->sessionRequest($b, 'GET', $snapshot)->assertOk()->assertJsonPath('unread', 0);
        $this->sessionRequest($a, 'DELETE', $delete)->assertRedirect();
        $this->sessionRequest($b, 'GET', $snapshot)->assertOk()->assertDontSee('First device fixture')
            ->assertSee('Second device fixture')->assertJsonPath('unread', 0);
        $this->assertDatabaseMissing('notifications', ['id' => $first]);
        $this->assertDatabaseHas('notifications', ['id' => $second]);
        $this->assertDatabaseHas('notifications', ['id' => $otherId, 'read_at' => null]);
    }

    public function test_workflow_delivery_to_a_signed_out_recipient_persists_after_login_and_logout(): void
    {
        $municipality = Municipality::create(['name' => 'Independent session municipality']);
        $owner = User::factory()->lgu($municipality->id)->create();
        $agency = GovAgency::create(['name' => 'Independent session agency', 'acronym' => 'ISA']);
        $recipient = User::factory()->govAgency($agency->id)->create();
        $plan = Implementation::create([
            'lgu_user_id' => $owner->id, 'issues' => 'Signed-out notification fixture',
            'agencies' => [$agency->id], 'status' => 'not yet started',
        ]);
        $this->travelTo(Carbon::parse('2026-12-26 19:02:00', 'Asia/Manila'));
        $snapshot = route('notifications.snapshot');

        $this->sessionRequest(null, 'GET', $snapshot)->assertUnauthorized();
        $this->sessionRequest($this->loginCookie($owner), 'POST', route('lgu.implan.submit', $plan))->assertRedirect();
        $item = $recipient->notifications()->sole();
        $this->assertSame('2026-12-26 19:02:00', $item->getRawOriginal('created_at'));
        $session = $this->loginCookie($recipient);
        $this->sessionRequest($session, 'GET', $snapshot)->assertOk()->assertJsonPath('unread', 1)
            ->assertSee('Implementation Plan Assigned')->assertSee('December 26, 2026 at 7:02 PM');
        $this->sessionRequest($session, 'POST', route('logout'))->assertRedirect(route('login'))
            ->assertHeaderContains('Cache-Control', 'private')->assertHeaderContains('Cache-Control', 'no-store');
        $this->sessionRequest($session, 'GET', $snapshot)->assertUnauthorized()->assertDontSee('Signed-out notification fixture');

        $fresh = $this->loginCookie($recipient);
        $this->assertNotSame($session, $fresh);
        $this->sessionRequest($fresh, 'GET', $snapshot)->assertOk()->assertJsonPath('unread', 1)
            ->assertSee('2026-12-26T19:02:00+08:00')->assertSee('Signed-out notification fixture');
    }

    public function test_open_does_not_overwrite_a_read_recorded_after_the_notification_was_loaded(): void
    {
        $user = User::factory()->role('japic')->create();
        $id = $this->insert($user);
        $racingRead = '2026-12-26 15:37:00';
        $interleaved = false;
        DB::listen(function ($query) use ($id, $racingRead, &$interleaved): void {
            if (! $interleaved && str_starts_with($query->sql, 'select * from "notifications"')
                && in_array($id, $query->bindings, true)) {
                $interleaved = true;
                DB::table('notifications')->where('id', $id)->update(['read_at' => $racingRead]);
            }
        });

        $this->actingAs($user)->post(route('notifications.open', $id))->assertRedirect(route('notifications.index'));
        $this->assertTrue($interleaved);
        $this->assertDatabaseHas('notifications', ['id' => $id, 'created_at' => '2026-12-26 15:30:00', 'read_at' => $racingRead]);
    }

    public function test_cache_protection_covers_notification_html_and_leaves_public_responses_alone(): void
    {
        $user = User::factory()->role('japic')->create();
        $this->insert($user);

        foreach (['chat.index', 'notifications.index', 'notifications.snapshot'] as $endpoint) {
            $this->actingAs($user)->get(route($endpoint))->assertOk()
                ->assertHeaderContains('Cache-Control', 'private')->assertHeaderContains('Cache-Control', 'no-store')
                ->assertHeader('X-Content-Type-Options', 'nosniff');
        }
        $public = $this->get(route('landing'))->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertStringNotContainsString('no-store', $public->headers->get('Cache-Control', ''));
    }

    public function test_shared_writer_isolates_a_recipient_failure_and_rechecks_access_after_commit(): void
    {
        $municipality = Municipality::create(['name' => 'Notification municipality']);
        $owner = User::factory()->lgu($municipality->id)->create();
        $firstAgency = GovAgency::create(['name' => 'First agency', 'acronym' => 'FA']);
        $otherAgency = GovAgency::create(['name' => 'Other agency', 'acronym' => 'OA']);
        $blocked = User::factory()->govAgency($firstAgency->id)->create();
        $delivered = User::factory()->govAgency($firstAgency->id)->create();
        $disabledBeforeCommit = User::factory()->govAgency($firstAgency->id)->create();
        $reassignedBeforeCommit = User::factory()->govAgency($firstAgency->id)->create();
        $plan = Implementation::create([
            'lgu_user_id' => $owner->id, 'issues' => 'Shared delivery fixture',
            'agencies' => [$firstAgency->id], 'status' => 'not yet started',
        ]);

        DB::unprepared("CREATE TEMP TRIGGER reject_workflow_notification BEFORE INSERT ON notifications
            WHEN NEW.notifiable_id = {$blocked->id}
            BEGIN SELECT RAISE(FAIL, 'Isolated recipient failure'); END");
        try {
            DB::transaction(function () use ($owner, $plan, $disabledBeforeCommit, $reassignedBeforeCommit, $otherAgency): void {
                $this->actingAs($owner)->post(route('lgu.implan.submit', $plan))->assertRedirect();
                $this->assertDatabaseCount('notifications', 0);
                $disabledBeforeCommit->update(['is_active' => false]);
                $reassignedBeforeCommit->update(['gov_agency_id' => $otherAgency->id]);
            });
        } finally {
            DB::unprepared('DROP TRIGGER reject_workflow_notification');
        }

        $this->assertSame('submitted', $plan->fresh()->status);
        $this->assertSame(0, $blocked->notifications()->count());
        $item = $delivered->notifications()->sole();
        $this->assertSame(WorkflowNotificationWriter::ASSIGNMENT, $item->type);
        $this->assertSame(0, $disabledBeforeCommit->notifications()->count());
        $this->assertSame(0, $reassignedBeforeCommit->notifications()->count());

        $this->actingAs($owner)->post(route('lgu.implan.submit', $plan))->assertRedirect();
        $this->assertDatabaseCount('notifications', 1);
        // Repeating the same event identity explicitly can recover the failed recipient without duplicating delivery.
        DB::transaction(fn () => app(WorkflowNotificationWriter::class)->afterCommit(
            WorkflowNotificationWriter::ASSIGNMENT, $plan->id, $plan->id, ['agency_ids' => [$firstAgency->id]],
        ));
        $this->assertSame($item->id, $delivered->notifications()->sole()->id);
        $this->assertSame(1, $blocked->unreadNotifications()->count());

        $plan->delete();
        $this->actingAs($delivered)->get(route('notifications.index', ['search' => 'Shared delivery fixture']),
            ['X-Notification-History' => '1'])->assertOk()->assertSee('No notifications match');
        $this->getJson(route('notifications.snapshot'))->assertOk()->assertSee('Notification details unavailable')
            ->assertDontSee('Shared delivery fixture');
        $this->post(route('notifications.open', $item))->assertRedirect(route('notifications.index'));
    }

    public function test_snapshot_counts_all_unread_and_limits_recent_rows_with_stable_order(): void
    {
        $user = User::factory()->role('lgu')->create();
        $other = User::factory()->role('lgu')->create();
        for ($i = 1; $i <= 103; $i++) {
            $this->insert($user, ['title' => sprintf('Fixture %03d', $i)], id: sprintf('00000000-0000-4000-8000-%012d', $i));
        }
        $this->insert($other, ['title' => 'Other municipality']);

        $this->getJson(route('notifications.snapshot'))->assertUnauthorized();
        $response = $this->actingAs($user)->getJson(route('notifications.snapshot'))
            ->assertOk()->assertJsonPath('unread', 103);
        $menu = $response->json('menu');
        $this->assertSame(8, substr_count($menu, 'class="notif-inbox-row'));
        $this->assertStringNotContainsString('Fixture 095', $menu);
        $this->assertStringNotContainsString('Other municipality', $menu);
        $this->assertLessThan(strpos($menu, 'Fixture 096'), strpos($menu, 'Fixture 103'));
        $this->get(route('notifications.index'))->assertOk()->assertSee('99+');
        $this->getJson(route('notifications.snapshot'), ['X-Notification-Owner' => (string) $other->id])
            ->assertConflict()->assertJsonMissingPath('menu');
        $this->get(route('notifications.index'), [
            'X-Notification-Owner' => (string) $other->id,
            'X-Notification-History' => '1',
        ])->assertConflict()->assertDontSee('Fixture 103');
    }

    public function test_read_mutations_are_owner_scoped_and_keep_the_original_timestamp(): void
    {
        $user = User::factory()->role('pswdo')->create();
        $other = User::factory()->role('pswdo')->create();
        $id = $this->insert($user);
        $second = $this->insert($user);
        $otherId = $this->insert($other);
        $this->actingAs($user);

        $this->get(route('notifications.open', $id))->assertStatus(405);
        $this->getJson(route('notifications.snapshot'))->assertJsonPath('unread', 2);
        foreach (['open', 'mark-read', 'mark-unread'] as $action) {
            $this->post(route('notifications.'.$action, $otherId))->assertNotFound();
        }
        $this->delete(route('notifications.destroy', $otherId))->assertNotFound();
        $this->post(route('notifications.open', $id))->assertRedirect(route('notifications.index'));
        $this->post(route('notifications.mark-read', $id))->assertRedirect();
        $this->getJson(route('notifications.snapshot'))->assertJsonPath('unread', 1);
        $this->post(route('notifications.mark-unread', $id))->assertRedirect();
        $this->getJson(route('notifications.snapshot'))->assertJsonPath('unread', 2);
        $this->post(route('notifications.mark-all-read'))->assertRedirect();
        $this->getJson(route('notifications.snapshot'))->assertJsonPath('unread', 0);
        $this->assertDatabaseHas('notifications', ['id' => $id, 'created_at' => '2026-12-26 15:30:00']);
        $this->assertDatabaseHas('notifications', ['id' => $otherId, 'read_at' => null]);
        $this->get(route('notifications.index', ['filter' => 'read']))->assertOk()->assertSee('Fixture notification');
        $this->delete(route('notifications.destroy', $id))->assertRedirect();
        $this->assertDatabaseMissing('notifications', ['id' => $id]);
        $this->delete(route('notifications.clear-read'))->assertRedirect();
        $this->assertDatabaseMissing('notifications', ['id' => $second]);
        $this->assertDatabaseHas('notifications', ['id' => $otherId]);
    }

    public function test_history_and_snapshot_share_manila_timestamps_and_handle_invalid_values(): void
    {
        $this->travelTo(Carbon::parse('2026-12-26 15:35:00', 'Asia/Manila'));
        $user = User::factory()->role('japic')->create();
        $this->insert($user);
        $this->insert($user, created: '2026-12-25T16:04:00Z');
        $this->insert($user, created: '2026-12-26T15:34:59+08:00');
        $this->insert($user, created: '2026-12-25 23:00:00');
        $this->insert($user, created: 'malformed');
        $this->insert($user, created: null);
        $this->insert($user, created: '2026-02-30 12:00:00');

        $history = $this->actingAs($user)->get(route('notifications.index'))->assertOk();
        $snapshot = $this->getJson(route('notifications.snapshot'))->assertOk()->json('menu');
        foreach (['December 26, 2026 at 3:30 PM', 'December 26, 2026 at 12:04 AM',
            '2026-12-26T15:30:00+08:00', 'Date and time unavailable', 'Philippine Standard Time (UTC+08:00)'] as $label) {
            $history->assertSee($label);
            $this->assertStringContainsString($label, $snapshot);
        }
        foreach (['5 minutes ago', 'Just now', 'Yesterday'] as $relative) {
            $this->assertStringContainsString($relative, $snapshot);
        }
        $this->assertSame(3, substr_count($snapshot, 'Date and time unavailable'));
    }

    public function test_open_and_bulk_read_require_csrf_tokens(): void
    {
        $user = User::factory()->role('japic')->create();
        $id = $this->insert($user);
        $this->actingAs($user);

        // Disable Laravel's unit-test CSRF bypass for these requests only.
        $this->app->instance('env', 'local');
        try {
            $this->post(route('notifications.open', $id))->assertStatus(419);
            $this->post(route('notifications.mark-all-read'))->assertStatus(419);
        } finally {
            $this->app->instance('env', 'testing');
        }
        $this->assertDatabaseHas('notifications', ['id' => $id, 'read_at' => null]);
    }

    public function test_history_filters_safe_visible_content_and_serves_private_fragments(): void
    {
        $user = User::factory()->role('afp')->create();
        $script = '<script>alert("unsafe")</script>';
        $this->insert($user, ['title' => $script]);
        $unsafe = $this->insert($user, ['title' => 'Hidden reference', 'url' => 'https://untrusted.invalid']);
        for ($i = 0; $i < 16; $i++) {
            $this->insert($user, ['title' => 'Workflow notice']);
        }

        $this->actingAs($user)->get(route('notifications.index'))->assertOk()->assertSee('page=2', false);
        $this->get(route('notifications.index', ['search' => 'alert']))
            ->assertOk()->assertSee($script)->assertDontSee($script, false);
        $this->get(route('notifications.index', ['search' => 'Hidden reference']))
            ->assertOk()->assertSee('No notifications match')->assertDontSee('untrusted.invalid');
        $this->post(route('notifications.open', $unsafe))->assertRedirect(route('notifications.index'));
        $this->get(route('notifications.index', ['filter' => 'read']), ['X-Notification-History' => '1'])
            ->assertOk()->assertSee('data-notification-history', false)
            ->assertSee('Notification details unavailable')->assertDontSee('data-notification-inbox', false);
    }

    public function test_database_failure_is_distinct_from_an_empty_inbox(): void
    {
        $user = User::factory()->role('admin')->create();
        Schema::drop('notifications');

        $this->actingAs($user)->getJson(route('notifications.snapshot'))
            ->assertServiceUnavailable()->assertJsonMissingPath('unread');
        $this->get(route('notifications.index'))->assertOk()
            ->assertSee('Notifications could not be loaded')->assertDontSee('No notifications found');
        $this->get(route('notifications.index'), ['X-Notification-History' => '1'])->assertServiceUnavailable();
    }

    private function loginCookie(User $user): string
    {
        $login = $this->sessionRequest(null, 'POST', route('login'), [
            'username' => $user->username, 'password' => 'password',
        ])->assertRedirect(route($user->homeRoute(), absolute: false));

        return $login->getCookie(config('session.cookie'), decrypt: false)->getValue();
    }

    private function sessionRequest(?string $cookie, string $method, string $url, array $data = [], array $headers = []): TestResponse
    {
        // Laravel's HTTP test client reuses the application. Clear its in-memory guard and
        // session attributes so each real session cookie is resolved independently.
        $this->app['auth']->forgetGuards();
        $this->app['session.store']->flush();

        return $this->call($method, $url, $data, $cookie === null ? [] : [config('session.cookie') => $cookie],
            server: $headers + ['HTTP_ACCEPT' => 'application/json']);
    }

    private function insert(User $user, array $data = ['title' => 'Fixture notification'], ?string $created = '2026-12-26 15:30:00', ?string $id = null): string
    {
        $id ??= (string) Str::uuid();
        DB::table('notifications')->insert([
            'id' => $id,
            'type' => 'Tests\\ExampleNotification',
            'notifiable_type' => $user->getMorphClass(),
            'notifiable_id' => $user->id,
            'data' => json_encode($data, JSON_THROW_ON_ERROR),
            'read_at' => null,
            'created_at' => $created,
            'updated_at' => '2026-12-26 16:00:00',
        ]);

        return $id;
    }
}
