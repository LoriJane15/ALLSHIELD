<?php

namespace Tests\Feature;

use App\Enums\Ib39FrCategory;
use App\Enums\JapicCertificationStatus;
use App\Models\Ib39SurfacedFormerRebel;
use App\Models\JapicCertificationDocumentVersion;
use App\Models\JapicCertificationProcessing;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class JapicCertificationListTest extends TestCase
{
    use RefreshDatabase;

    public function test_intake_year_keeps_assignment_parent_and_existing_filter_scopes(): void
    {
        $japic = User::factory()->role('japic')->create();
        $other = User::factory()->role('japic')->create();
        $older = $this->processing('YEAR-OLDER', 'Older');
        $target = $this->processing('YEAR-TARGET', 'Selected');
        $cancelled = $this->processing('YEAR-CANCELLED', 'Cancelled');
        $outside = $this->processing('YEAR-ASSIGNED-ELSEWHERE', 'Restricted');
        $deleted = $this->processing('YEAR-DELETED-PARENT', 'Deleted');
        foreach ([[$older, '2025-12-31 23:59:59'], [$target, '2026-01-01'], [$cancelled, '2026-01-01'],
            [$outside, '2024-01-01'], [$deleted, '2023-01-01']] as [$case, $intakeDate]) {
            $intake = Carbon::parse($intakeDate);
            $case->forceFill(['received_at' => $intake, 'due_at' => $intake->copy()->addDays(14)])->save();
        }
        $target->forceFill(['assigned_to' => $japic->id, 'updated_at' => '2027-01-01'])->save();
        $outside->forceFill(['assigned_to' => $other->id])->save();
        $deleted->surfacedFormerRebel->delete();
        $parent = $cancelled->surfacedFormerRebel;
        $parent->cancellation()->forceCreate([
            'previous_overall_status' => Ib39SurfacedFormerRebel::OVERALL_CASE_STATUS_CDR_COMPLETED,
            'cancelled_by' => $parent->created_by,
            'cancelled_at' => now(),
            'reason' => 'Cancellation filter fixture',
        ]);

        $route = 'japic.certifications.index';
        $this->actingAs($japic)->get(route($route, [
            'year' => 2026, 'search' => 'YEAR-', 'status' => 'Pending', 'received_from' => '2026-01-01',
            'received_to' => '2026-01-01', 'due_to' => '2026-12-31', 'cancelled' => '0',
        ]))->assertOk()->assertViewHas('years', [2026, 2025])
            ->assertSee('name="received_from" value="2026-01-01"', false)
            ->assertSee('name="received_to" value="2026-01-01"', false)
            ->assertSee('name="due_to" value="2026-12-31"', false)
            ->assertSee('name="cancelled" value="0"', false)
            ->assertViewHas('records', fn ($page) => $page->getCollection()->modelKeys() === [$target->id]);
        $this->get(route($route, ['year' => 2026, 'cancelled' => '1']))->assertOk()
            ->assertViewHas('records', fn ($page) => $page->getCollection()->modelKeys() === [$cancelled->id]);
        $this->get(route($route, ['year' => ['invalid']]))->assertOk()->assertViewHas('year', null)
            ->assertViewHas('records', fn ($page) => $page->total() === 3);
        $this->get(route($route, ['year' => 2024]))->assertOk()
            ->assertViewHas('records', fn ($page) => $page->total() === 0);

        $missing = $this->processing('YEAR-MISSING-PARENT', 'Missing');
        $parentId = $missing->ib39_surfaced_former_rebel_id;
        // Defer fixture integrity on the isolated SQLite connection to simulate a legacy orphan.
        DB::statement('PRAGMA defer_foreign_keys = ON');
        try {
            $missing->forceFill(['ib39_surfaced_former_rebel_id' => 999999, 'received_at' => '2022-01-01', 'due_at' => '2022-01-15'])->save();
            $this->get(route($route))->assertOk()->assertViewHas('years', [2026, 2025])
                ->assertViewHas('records', fn ($page) => $page->total() === 3);
        } finally {
            $missing->forceFill(['ib39_surfaced_former_rebel_id' => $parentId])->save();
            DB::statement('PRAGMA defer_foreign_keys = OFF');
        }
    }

    public function test_list_displays_only_certification_tasks_and_escapes_like_wildcards(): void
    {
        Carbon::setTestNow('2026-09-20');
        $japic = User::factory()->role('japic')->create();
        $literal = $this->processing('REF%_LITERAL', 'Wildcard');
        $this->processing('REF-OTHER', 'Other');

        $this->actingAs($japic)->get(route('japic.certifications.index', ['search' => '%_']))
            ->assertOk()->assertSee($literal->surfacedFormerRebel->reference_number)->assertDontSee('REF-OTHER')
            ->assertSee('Overall Former Rebel status')->assertSee('Custodial Debriefing Report Completed')->assertSee('Joint Armed Forces of the Philippines–Philippine National Police Intelligence Committee certification status')
            ->assertSee('Delayed')->assertDontSee('CDR completed</th>', false)->assertDontSee('Timing')->assertDontSee('Cancellation');
        $this->actingAs($japic)->get(route('japic.certifications.index', ['timing' => 'overdue']))->assertOk();
    }

    public function test_delayed_is_strictly_after_the_due_instant_and_never_applies_to_completed_or_cancelled_records(): void
    {
        $processing = $this->processing('DELAY-BOUNDARY', 'Boundary');
        Carbon::setTestNow($processing->due_at);
        $this->assertFalse($processing->fresh()->load('surfacedFormerRebel.cancellation')->delayed);

        Carbon::setTestNow($processing->due_at->addSecond());
        $this->assertTrue($processing->fresh()->load('surfacedFormerRebel.cancellation')->delayed);
        $processing->forceFill(['status' => JapicCertificationStatus::Completed])->save();
        $this->assertFalse($processing->fresh()->load('surfacedFormerRebel.cancellation')->delayed);

        $processing->forceFill(['status' => JapicCertificationStatus::Pending])->save();
        DB::table('ib39_fr_cancellations')->insert([
            'ib39_surfaced_former_rebel_id' => $processing->ib39_surfaced_former_rebel_id,
            'previous_overall_status' => 'CDR Completed',
            'reason' => encrypt('Cancelled at boundary'),
            'cancelled_by' => User::factory()->role('39th_ib')->create()->id,
            'cancelled_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        $this->assertFalse($processing->fresh()->load('surfacedFormerRebel.cancellation')->delayed);
    }

    public function test_filters_are_allowlisted_validated_and_pagination_keeps_only_validated_values(): void
    {
        $japic = User::factory()->role('japic')->create();
        $records = collect(range(1, 16))->map(fn (int $number) => $this->processing('LIST-'.$number, 'Person '.$number));
        $latest = $records->first();
        $latest->forceFill([
            'received_at' => $latest->received_at->addDay(),
            'due_at' => $latest->due_at->addDay(),
        ])->save();
        $filters = ['status' => JapicCertificationStatus::Pending->value];

        $this->actingAs($japic)->get(route('japic.certifications.index', [...$filters, 'page' => 1]))
            ->assertOk()->assertSee('page=2')
            ->assertViewHas('records', fn ($page) => $page->getCollection()->modelKeys() === [
                $latest->id, ...$records->slice(2)->reverse()->pluck('id')->all(),
            ]);
        $this->actingAs($japic)->get(route('japic.certifications.index', [...$filters, 'page' => 2]))
            ->assertOk()->assertViewHas('records', fn ($page) => $page->getCollection()->modelKeys() === [$records[1]->id]);
        foreach ([['status' => 'Delayed'], ['timing' => 'late'], ['received_from' => '09/01/2026'], ['unknown' => 'x']] as $filters) {
            $this->actingAs($japic)->get(route('japic.certifications.index', $filters))->assertSessionHasErrors();
        }
    }

    public function test_list_derives_japic_certified_from_valid_final_pointers_without_n_plus_one_queries(): void
    {
        $japic = User::factory()->role('japic')->create();
        $records = collect(range(1, 3))->map(fn (int $number) => $this->processing('CERTIFIED-'.$number, 'Person '.$number));
        foreach ($records as $processing) {
            $final = JapicCertificationDocumentVersion::query()->forceCreate([
                'processing_id' => $processing->id, 'version_number' => 1,
                'storage_path' => "japic/certifications/{$processing->id}/final-documents/final.pdf",
                'original_filename' => 'final.pdf', 'mime_type' => 'application/pdf', 'size_bytes' => 1,
                'sha256' => hash('sha256', (string) $processing->id), 'uploaded_by' => $japic->id,
                'all_signatories_confirmed' => true, 'correct_final_confirmed' => true, 'uploaded_at' => now(),
            ]);
            $processing->forceFill([
                'status' => JapicCertificationStatus::Completed,
                'current_final_version_id' => $final->id,
                'completed_at' => now(),
                'completed_by' => $japic->id,
            ])->save();
        }

        DB::flushQueryLog();
        DB::enableQueryLog();
        $response = $this->actingAs($japic)->get(route('japic.certifications.index'))->assertOk();
        foreach ($records as $processing) {
            $response->assertSee($processing->surfacedFormerRebel->reference_number);
        }
        $response->assertSee('title="Certified by the Joint Armed Forces of the Philippines–Philippine National Police Intelligence Committee">JAPIC Certified</span>', false);

        $queries = collect(DB::getQueryLog())->pluck('query')->map('strtolower');
        foreach (['ib39_cdr_processings', 'ib39_cdr_final_documents', 'ib39_fr_cancellations', 'japic_certification_document_versions'] as $table) {
            $this->assertLessThanOrEqual(1, $queries->filter(fn (string $sql): bool => str_contains($sql, 'from "'.$table.'"'))->count(), "{$table} was queried per row.");
        }
        $this->assertFalse($queries->contains(fn (string $sql): bool => str_contains($sql, 'fr_government_assistances')));
    }

    private function processing(string $reference, string $lastName): JapicCertificationProcessing
    {
        $actor = User::factory()->role('39th_ib')->create();
        $municipality = DB::table('municipalities')->insertGetId(['name' => 'List '.uniqid(), 'created_at' => now(), 'updated_at' => now()]);
        $fr = DB::table('ib39_surfaced_former_rebels')->insertGetId(['reference_number' => $reference, 'first_name' => 'List', 'last_name' => $lastName,
            'category' => Ib39FrCategory::RegularMember->value, 'province' => Ib39SurfacedFormerRebel::DEFAULT_PROVINCE, 'municipality_id' => $municipality,
            'surfaced_at' => '2026-09-01', 'possessed_firearms' => 0, 'created_by' => $actor->id, 'created_at' => now(), 'updated_at' => now()]);
        $cdr = DB::table('ib39_cdr_processings')->insertGetId(['ib39_surfaced_former_rebel_id' => $fr, 'status' => 'Completed', 'completed_at' => '2026-09-02', 'completed_by' => $actor->id, 'created_at' => now(), 'updated_at' => now()]);
        $version = DB::table('ib39_cdr_final_documents')->insertGetId(['cdr_processing_id' => $cdr, 'source_type' => 'generated', 'storage_path' => 'private/final.pdf', 'original_filename' => 'final.pdf', 'mime_type' => 'application/pdf', 'size_bytes' => 1, 'sha256' => str_repeat('b', 64), 'created_by' => $actor->id, 'finalized_at' => '2026-09-02', 'created_at' => now(), 'updated_at' => now()]);

        return JapicCertificationProcessing::query()->forceCreate(['ib39_surfaced_former_rebel_id' => $fr, 'triggering_cdr_final_document_id' => $version,
            'status' => JapicCertificationStatus::Pending, 'received_at' => '2026-09-02', 'due_at' => '2026-09-16', 'lock_version' => 0])->load('surfacedFormerRebel');
    }
}
