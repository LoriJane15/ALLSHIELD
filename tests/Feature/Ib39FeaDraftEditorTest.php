<?php

namespace Tests\Feature;

use App\Contracts\Ib39FeaReadiness;
use App\Enums\Ib39FeaDocumentType;
use App\Enums\Ib39FrCategory;
use App\Models\AuditLog;
use App\Models\Barangay;
use App\Models\Ib39FeaDocument;
use App\Models\Ib39SurfacedFormerRebel;
use App\Models\Municipality;
use App\Models\User;
use App\Services\Ib39FeaDraftSchema;
use App\Services\Ib39SurfacedFormerRebelService;
use App\Services\OnlyOfficeDraftService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
use ZipArchive;

class Ib39FeaDraftEditorTest extends TestCase
{
    use RefreshDatabase;

    private User $actor;

    private Ib39SurfacedFormerRebel $record;

    protected function setUp(): void
    {
        parent::setUp();
        $this->actor = User::factory()->role('39th_ib')->create();
        $municipality = Municipality::query()->create(['name' => 'Draft Municipality']);
        $barangay = Barangay::query()->create(['municipality_id' => $municipality->id, 'name' => 'Draft Barangay']);
        $this->record = app(Ib39SurfacedFormerRebelService::class)->create([
            'first_name' => 'Synthetic', 'last_name' => 'Draft Subject',
            'category' => Ib39FrCategory::RegularMember->value,
            'municipality_id' => $municipality->id, 'barangay_id' => $barangay->id,
            'surfaced_at' => '2026-08-30', 'possessed_firearms' => true,
        ], $this->actor);
    }

    public function test_all_official_editors_and_saves_are_unavailable_while_locked(): void
    {
        $auditCount = AuditLog::query()->count();

        foreach ($this->editableTypes() as $type) {
            $document = $this->document($type);
            $this->actingAs($this->actor)->get($this->editUrl($document))->assertForbidden();
            $this->actingAs($this->actor)->put($this->updateUrl($document), [
                'revision' => 0,
                'draft' => app(Ib39FeaDraftSchema::class)->initial($type, 'Locked Subject'),
            ])->assertForbidden();
        }

        $this->assertDatabaseCount('ib39_fea_draft_histories', 0);
        $this->assertDatabaseCount('ib39_fea_processing_histories', 0);
        $this->assertDatabaseCount('audit_logs', $auditCount);
        $this->assertTrue($this->record->feaProcessing->documents->every(
            fn (Ib39FeaDocument $document): bool => $document->draft_data === null && $document->draft_revision === 0
        ));
    }

    public function test_cross_record_editor_and_crafted_save_cannot_bypass_lock(): void
    {
        $document = $this->document(Ib39FeaDocumentType::Tir);
        $other = $this->createOtherRecord()->feaProcessing;

        $this->actingAs($this->actor)
            ->get(route('ib39.fea.documents.draft.edit', [$other, $document]))
            ->assertForbidden();
        $this->actingAs($this->actor)
            ->put(route('ib39.fea.documents.draft.update', [$other, $document]), [
                'revision' => 0,
                'draft' => ['server_owned' => 'crafted'],
            ])->assertForbidden();

        $this->assertNull($document->fresh()->draft_data);
        $this->assertDatabaseCount('ib39_fea_draft_histories', 0);
    }

    public function test_tir_workspace_saves_official_fields_and_renders_a_native_word_report(): void
    {
        $this->mock(Ib39FeaReadiness::class, function ($mock): void {
            $mock->shouldReceive('isReady')->andReturn(true);
            $mock->shouldReceive('assertReady');
        });
        Storage::fake('local');
        Http::preventStrayRequests();
        $document = $this->document(Ib39FeaDocumentType::Tir);
        $workspace = route('ib39.fea.show', ['fea' => $document->processing, 'document' => $document->id]);

        $this->actingAs($this->actor)->get($workspace)->assertOk()
            ->assertSeeInOrder(['Inspection details', 'Item identification', 'Inspection findings', 'Signatories'])
            ->assertSee('name="draft[parts][4][unserviceable]"', false)
            ->assertSee('name="draft[inspector_printed_name]"', false)
            ->assertSee('name="draft[commanding_officer_printed_name]"', false);

        $draft = [
            'date' => '2026-12-11', 'time' => '09:30', 'fr_name' => 'Synthetic Report Subject',
            'kind' => 'Recorded Kind', 'caliber' => 'Recorded Caliber', 'make' => 'Recorded Make', 'serial_number' => 'TIR-SAMPLE-101',
            'parts' => [
                ['part' => 'Sample Part A', 'serviceable' => 'Recorded A', 'unserviceable' => null],
                ['part' => null, 'serviceable' => null, 'unserviceable' => null],
                ['part' => 'Sample Part B', 'serviceable' => null, 'unserviceable' => 'Recorded B'],
            ],
            'condition' => 'FAIR', 'remarks' => "First draft note\nSecond draft note",
            'inspector_printed_name' => 'Sample Inspecting Officer',
            'commanding_officer_printed_name' => 'Sample Commanding Officer',
        ];
        $this->from($workspace)->put($this->updateUrl($document), ['revision' => 0, 'draft' => $draft])
            ->assertRedirect($workspace)->assertSessionHasNoErrors();
        $this->assertCount(2, $document->fresh()->draft_data['parts']);
        $this->get($workspace)->assertOk()->assertSee('value="Sample Inspecting Officer"', false)
            ->assertSee('value="Sample Commanding Officer"', false);

        config()->set('onlyoffice.enabled', true);
        config()->set('onlyoffice.jwt_secret', 'test-secret');
        config()->set('onlyoffice.document_server_url', 'http://localhost:8082');
        $scope = 'ib39-fea';
        $drafts = app(OnlyOfficeDraftService::class);
        Storage::disk('local')->put($drafts->storagePath($scope, $document->id), 'Obsolete preview');
        Storage::disk('local')->put($drafts->metaPath($scope, $document->id), '{"source_hash":"old-layout","docx_version":1}');

        $preview = $this->get(route('ib39.fea.documents.draft.preview', [$document->processing, $document]))
            ->assertOk()->assertSee('DocsAPI.DocEditor', false);
        $query = parse_url($preview->viewData('editorConfig')['document']['url'], PHP_URL_QUERY);
        $download = $this->get(route('onlyoffice.drafts.file', [$scope, $document->id]).'?'.$query)->assertOk();
        $temp = tmpfile();
        fwrite($temp, $download->streamedContent());
        $zip = new ZipArchive;
        $this->assertTrue($zip->open(stream_get_meta_data($temp)['uri']));
        try {
            $xml = $zip->getFromName('word/document.xml');
            $this->assertStringContainsString('<w:tblHeader', $xml);
            $this->assertStringContainsString('w:left="1080"', $xml);
            $this->assertStringContainsString('<w:sz w:val="22"', $zip->getFromName('word/styles.xml'));
            $this->assertStringNotContainsString('<w:drawing', $xml);
            foreach (['2026-12-11', '09:30', 'Synthetic Report Subject', 'Recorded Kind', 'Recorded Caliber', 'Recorded Make',
                'TIR-SAMPLE-101', 'Sample Part A', 'Recorded A', 'Sample Part B', 'Recorded B', 'First draft note', 'Second draft note',
                'Sample Inspecting Officer', 'Sample Commanding Officer', 'INSPECTED BY:', 'NOTED BY:', '☒', 'FAIR',
            ] as $value) {
                $this->assertStringContainsString($value, $xml);
            }
        } finally {
            $zip->close();
            fclose($temp);
        }
    }

    private function editableTypes(): array
    {
        return [Ib39FeaDocumentType::Tir, Ib39FeaDocumentType::Cvif, Ib39FeaDocumentType::Ptis, Ib39FeaDocumentType::Justification];
    }

    private function document(Ib39FeaDocumentType $type): Ib39FeaDocument
    {
        return $this->record->feaProcessing->documents()->where('document_type', $type)->firstOrFail();
    }

    private function editUrl(Ib39FeaDocument $document): string
    {
        return route('ib39.fea.documents.draft.edit', [$document->processing, $document]);
    }

    private function updateUrl(Ib39FeaDocument $document): string
    {
        return route('ib39.fea.documents.draft.update', [$document->processing, $document]);
    }

    private function createOtherRecord(): Ib39SurfacedFormerRebel
    {
        return app(Ib39SurfacedFormerRebelService::class)->create([
            'first_name' => 'Other', 'last_name' => 'Draft Record',
            'category' => Ib39FrCategory::RegularMember->value,
            'municipality_id' => $this->record->municipality_id,
            'barangay_id' => $this->record->barangay_id,
            'surfaced_at' => '2026-08-30', 'possessed_firearms' => true,
        ], $this->actor);
    }
}
