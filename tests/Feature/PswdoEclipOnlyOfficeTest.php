<?php

namespace Tests\Feature;

use App\Enums\Ib39FrCategory;
use App\Enums\PswdoEnrollmentDocumentType;
use App\Models\JapicCertificationProcessing;
use App\Models\Municipality;
use App\Models\PswdoEnrollment;
use App\Models\User;
use App\Services\EclipDraftDocxService;
use App\Services\Ib39SurfacedFormerRebelService;
use App\Services\OnlyOfficeDraftService;
use App\Services\OnlyOfficeService;
use App\Services\PswdoEnrollmentIntakeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\PhpWord;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;
use ZipArchive;

class PswdoEclipOnlyOfficeTest extends TestCase
{
    use RefreshDatabase;

    private User $pswdo;

    private PswdoEnrollment $enrollment;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('local');
        $this->pswdo = User::factory()->role('pswdo')->create();
        $this->enrollment = $this->eligibleEnrollment();
        $this->seedEclipDraft();
    }

    public function test_preview_falls_back_to_html_and_downloads_valid_docx_when_onlyoffice_disabled(): void
    {
        config()->set('onlyoffice.enabled', false);

        $this->actingAs($this->pswdo)
            ->get(route('pswdo.enrollments.eclip-draft.preview', $this->enrollment))
            ->assertOk()
            ->assertSee('ECLIP ENROLMENT FORM')
            ->assertSee('Download Word (.docx)');

        $response = $this->actingAs($this->pswdo)
            ->get(route('pswdo.enrollments.eclip-draft.download-docx', $this->enrollment))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/vnd.openxmlformats-officedocument.wordprocessingml.document');

        $binary = $response->streamedContent();
        $this->assertTrue(str_starts_with($binary, "PK\x03\x04"));
        $this->assertStringContainsString('Reyd, James Padilla', $this->extractDocxXml($binary));
        $this->assertStringContainsString('Demo RM no', $this->extractDocxXml($binary));
    }

    public function test_preview_renders_onlyoffice_editor_and_serves_docx_with_valid_token(): void
    {
        config()->set('onlyoffice.enabled', true);
        config()->set('onlyoffice.document_server_url', 'http://localhost:8082');
        config()->set('onlyoffice.internal_app_url', 'http://host.docker.internal:8000');
        config()->set('onlyoffice.jwt_secret', 'test-secret-key-123');

        $this->actingAs($this->pswdo)
            ->get(route('pswdo.enrollments.eclip-draft.preview', $this->enrollment))
            ->assertOk()
            ->assertSee('DocsAPI.DocEditor', false)
            ->assertSee('http://localhost:8082/web-apps/apps/api/documents/api.js', false)
            ->assertSee('Regenerate from Form');

        $docxService = app(EclipDraftDocxService::class);
        $onlyOffice = app(OnlyOfficeService::class);
        $meta = $docxService->readMeta($this->enrollment);
        $token = $onlyOffice->createFileAccessToken(
            $this->enrollment->id,
            $docxService->documentKey($this->enrollment, $meta)
        );

        // Missing or invalid token is rejected.
        $this->get(route('onlyoffice.pswdo.eclip-draft.file', $this->enrollment))
            ->assertForbidden();
        $this->get(route('onlyoffice.pswdo.eclip-draft.file', ['pswdoEnrollment' => $this->enrollment, 'token' => 'invalid.jwt.token']))
            ->assertForbidden();

        // Valid token streams the generated .docx.
        $fileResponse = $this->get(route('onlyoffice.pswdo.eclip-draft.file', [
            'pswdoEnrollment' => $this->enrollment,
            'token' => $token,
        ]))->assertOk();

        $this->assertTrue(str_starts_with($fileResponse->streamedContent(), "PK\x03\x04"));
    }

    public function test_onlyoffice_callback_saves_edited_docx_and_regenerate_resets_it(): void
    {
        config()->set('onlyoffice.enabled', true);
        config()->set('onlyoffice.document_server_url', 'http://localhost:8082');
        config()->set('onlyoffice.jwt_secret', 'test-secret-key-123');

        $docxService = app(EclipDraftDocxService::class);
        $onlyOffice = app(OnlyOfficeService::class);
        $editedBinary = $docxService->buildDocxBinary([
            'last_name' => 'EditedLast',
            'first_name' => 'EditedFirst',
            'middle_name' => '',
            'address' => 'Edited Address',
        ]);

        Http::fake([
            'http://localhost:8082/cache/files/edited.docx' => Http::response($editedBinary, 200),
        ]);

        // Unauthenticated callback without JWT is rejected.
        $this->postJson(route('onlyoffice.pswdo.eclip-draft.callback', $this->enrollment), [
            'status' => 2,
            'url' => 'http://localhost:8082/cache/files/edited.docx',
        ])->assertForbidden();

        // Valid JWT callback saves the edited document.
        $callbackPayload = [
            'status' => 2,
            'url' => 'http://localhost:8082/cache/files/edited.docx',
        ];
        $callbackPayload['token'] = $onlyOffice->signJwt($callbackPayload);

        $this->postJson(route('onlyoffice.pswdo.eclip-draft.callback', $this->enrollment), $callbackPayload)
            ->assertOk()
            ->assertExactJson(['error' => 0]);

        $meta = $docxService->readMeta($this->enrollment);
        $this->assertTrue((bool) ($meta['custom_edited'] ?? false));

        $storedBinary = (string) Storage::disk('local')->get($docxService->storagePath($this->enrollment));
        $this->assertStringContainsString('EditedLast, EditedFirst', $this->extractDocxXml($storedBinary));

        // SSRF check: unexpected host in callback URL is rejected.
        $ssrfPayload = [
            'status' => 2,
            'url' => 'http://169.254.169.254/latest/meta-data/',
        ];
        $ssrfPayload['token'] = $onlyOffice->signJwt($ssrfPayload);
        $this->postJson(route('onlyoffice.pswdo.eclip-draft.callback', $this->enrollment), $ssrfPayload)
            ->assertStatus(500)
            ->assertExactJson(['error' => 1]);

        // Regenerate resets custom_edited and rebuilds from the structured form payload.
        $this->actingAs($this->pswdo)
            ->post(route('pswdo.enrollments.eclip-draft.regenerate-docx', $this->enrollment))
            ->assertRedirect(route('pswdo.enrollments.eclip-draft.preview', $this->enrollment));

        $resetMeta = $docxService->readMeta($this->enrollment);
        $this->assertFalse((bool) ($resetMeta['custom_edited'] ?? true));
        $regeneratedBinary = (string) Storage::disk('local')->get($docxService->storagePath($this->enrollment));
        $this->assertStringContainsString('Reyd, James Padilla', $this->extractDocxXml($regeneratedBinary));
    }

    #[TestWith(['s3'])]
    #[TestWith(['local'])]
    public function test_initial_interview_onlyoffice_versions_drafts_and_rejects_stale_saves(string $disk): void
    {
        if ($disk === 's3') {
            Storage::fake('s3');
            config()->set('filesystems.disks.s3.bucket', 'shared-iif-test');
        } else {
            config()->set('app.env', 'local');
            config()->set('filesystems.disks.s3.bucket', null);
        }
        config()->set('onlyoffice.enabled', true);
        config()->set('onlyoffice.document_server_url', 'http://localhost:8082');
        config()->set('onlyoffice.internal_app_url', 'http://host.docker.internal:8000');
        config()->set('onlyoffice.jwt_secret', 'test-secret-key-123');

        $draft = $this->enrollment->documentDrafts()->updateOrCreate(
            ['document_type' => PswdoEnrollmentDocumentType::InitialInterviewForm],
            [
                'schema_version' => 1,
                'revision' => 1,
                'payload' => ['last_name' => 'Reyd', 'first_name' => 'James', 'consent_printed_name' => 'Legacy Printed Name'],
                'saved_by' => $this->pswdo->id,
                'saved_at' => now(),
            ]
        );

        $docxService = app(EclipDraftDocxService::class);
        $word = new PhpWord;
        $section = $word->addSection();
        foreach ([2, 3, 4, 5] as $page) {
            $section->addText('__IIF_PAGE_'.$page.'__');
            $section->addText('Official content '.$page);
        }
        $section->addText('☒');
        $section->addText('☐');
        ob_start();
        try {
            IOFactory::createWriter($word, 'Word2007')->save('php://output');
            $convertedBinary = ob_get_contents();
        } finally {
            ob_end_clean();
        }
        $legacyPath = 'onlyoffice/drafts/pswdo-initial-interview/legacy.docx';
        Storage::disk($disk)->put($legacyPath, $convertedBinary);
        $legacyVersion = ['path' => $legacyPath, 'source_hash' => 'iif-v3-rev-1', 'docx_version' => 1, 'sha256' => hash('sha256', $convertedBinary)];
        if ($disk === 'local') {
            $legacyVersion['disk'] = 'local';
        }
        $draft->update(['payload' => [...$draft->payload, '_onlyoffice' => [...$legacyVersion, 'versions' => [1 => $legacyVersion]]]]);
        $editedBinary = $docxService->buildDocxBinary([
            'last_name' => 'EditedScoped',
            'first_name' => 'Initial',
            'middle_name' => '',
            'address' => 'Edited Address',
        ]);

        $sources = [];
        Http::fake([
            'http://localhost:8082/ConvertService.ashx' => function () use (&$sources) {
                $paths = Storage::disk('local')->allFiles('onlyoffice/convert-temp');
                $sources[] = Storage::disk('local')->get(end($paths));

                return Http::response([
                    'endConvert' => true,
                    'fileUrl' => 'http://localhost:8082/cache/files/converted.docx',
                ], 200);
            },
            'http://localhost:8082/cache/files/converted.docx' => Http::response($convertedBinary, 200),
            'http://localhost:8082/cache/files/edited-scoped.docx' => Http::response($editedBinary, 200),
        ]);

        // Preview converts HTML -> .docx and renders the shared ONLYOFFICE editor.
        $preview = $this->actingAs($this->pswdo)
            ->get(route('pswdo.enrollments.initial-interview-draft.preview', $this->enrollment))
            ->assertOk()
            ->assertSee('Initial Interview Form Draft')
            ->assertSee('Download PDF')
            ->assertSee('Download .docx')
            ->assertSee('DocsAPI.DocEditor', false);

        // Authenticated officer can download the .docx.
        $download = $this->actingAs($this->pswdo)
            ->get(route('onlyoffice.drafts.download-docx', ['pswdo-initial-interview', $this->enrollment->id]))
            ->assertOk();
        $binary = $download->streamedContent();
        $this->assertTrue(str_starts_with($binary, "PK\x03\x04"));
        $tmp = tmpfile();
        fwrite($tmp, $binary);
        $zip = new ZipArchive;
        $this->assertTrue($zip->open(stream_get_meta_data($tmp)['uri']));
        $xml = $zip->getFromName('word/document.xml');
        $this->assertStringContainsString('w:w="11906" w:h="16838"', $xml);
        $this->assertSame(4, substr_count($xml, 'w:type="page"'));
        $this->assertStringContainsString('<w14:checked w14:val="1"', $xml);
        $this->assertStringContainsString('<w14:checked w14:val="0"', $xml);
        $this->assertStringNotContainsString('__IIF_PAGE_', $xml);
        $zip->close();
        fclose($tmp);
        $this->assertStringContainsString('Reyd', $sources[0]);
        $this->assertSame(2, substr_count($sources[0], '<div class="signature-value">&nbsp;</div><div class="signature-line" style="border-top:.65pt solid #000;">Signature over Printed Name</div>'));
        $this->assertSame(2, substr_count($sources[0], '<div class="signature-value">&nbsp;</div><div class="signature-line" style="border-top:.65pt solid #000;">Date</div>'));
        $this->assertStringNotContainsString('Legacy Printed Name', $sources[0]);
        Storage::disk($disk)->assertExists($legacyPath);
        $previewRoute = route('pswdo.enrollments.initial-interview-draft.preview', $this->enrollment);
        $this->get($previewRoute)->assertOk();
        $this->assertCount(1, $sources);
        $this->assertDatabaseMissing('audit_logs', ['action' => 'pswdo_iif_workspace_saved']);
        Http::fake(['http://localhost:8082/cache/files/iif-unchanged.docx' => Http::response($binary)]);

        $fileQuery = parse_url($preview->viewData('editorConfig')['document']['url'], PHP_URL_QUERY);
        $file = $this->get(route('onlyoffice.drafts.file', ['pswdo-initial-interview', $this->enrollment->id]).'?'.$fileQuery)
            ->assertOk();
        $this->assertSame($binary, $file->streamedContent());
        $this->get(route('onlyoffice.drafts.file', ['pswdo-initial-interview', $this->enrollment->id + 1]).'?'.$fileQuery)->assertForbidden();

        // ONLYOFFICE callback with valid JWT saves the edited .docx.
        $onlyOffice = app(OnlyOfficeService::class);
        $callbackPayload = [
            'status' => 2,
            'url' => 'http://localhost:8082/cache/files/edited-scoped.docx',
            'key' => $preview->viewData('editorConfig')['document']['key'],
            'users' => [(string) $this->pswdo->id],
        ];
        $unchanged = array_replace($callbackPayload, ['url' => 'http://localhost:8082/cache/files/iif-unchanged.docx']);
        $callback = route('onlyoffice.drafts.callback', ['pswdo-initial-interview', $this->enrollment->id]);
        $this->postJson($callback, ['token' => $onlyOffice->signJwt($unchanged)])->assertOk()->assertExactJson(['error' => 0]);
        $this->assertDatabaseMissing('audit_logs', ['action' => 'pswdo_iif_onlyoffice_saved']);
        $callbackPayload['token'] = $onlyOffice->signJwt($callbackPayload);

        $this->postJson(route('onlyoffice.drafts.callback', ['pswdo-initial-interview', $this->enrollment->id]), $callbackPayload)
            ->assertOk()
            ->assertExactJson(['error' => 0]);
        $this->postJson(route('onlyoffice.drafts.callback', ['pswdo-initial-interview', $this->enrollment->id]), $callbackPayload)
            ->assertOk()->assertExactJson(['error' => 0]);
        $this->assertSame(1, DB::table('audit_logs')->where('action', 'pswdo_iif_onlyoffice_saved')->count());

        $drafts = app(OnlyOfficeDraftService::class);
        $this->assertTrue((bool) ($drafts->readMeta('pswdo-initial-interview', $this->enrollment->id)['custom_edited'] ?? false));

        $update = route('pswdo.enrollments.initial-interview-draft.update', $this->enrollment);
        $this->putJson($update, ['revision' => 1, 'draft' => ['last_name' => 'Stale']])->assertConflict();
        $this->putJson($update, ['revision' => 2, 'draft' => ['last_name' => 'Latest Interview Name']])->assertOk()->assertJsonPath('revision', 3);
        $this->get($previewRoute)->assertOk();
        $this->assertCount(2, $sources);
        $this->assertStringContainsString('Latest Interview Name', $sources[1]);
        $this->assertStringNotContainsString('Reyd', $sources[1]);
        $workspace = route('pswdo.enrollments.workspace', [$this->enrollment, 'document_type' => 'initial_interview_form']);
        $this->get($workspace)->assertOk()->assertSee('Document updated through OnlyOffice');
        $this->actingAs(User::factory()->role('lgu')->create())->get($previewRoute)->assertForbidden();
        $meta = $drafts->readMeta('pswdo-initial-interview', $this->enrollment->id);
        $this->assertCount(4, $meta['versions']);
        $this->assertSame($disk, $meta['disk']);
        Storage::disk($disk)->assertExists($meta['path']);
        Storage::disk('local')->assertMissing($drafts->storagePath('pswdo-initial-interview', $this->enrollment->id));
    }

    public function test_cdr_onlyoffice_editor_generates_strict_native_docx_with_headers_footers_and_grouped_tables(): void
    {
        Http::fake(['http://localhost:8082/healthcheck' => Http::response('true')]);
        config()->set('filesystems.cdr_disk', 's3');
        Storage::fake('s3');
        config()->set('onlyoffice.enabled', true);
        config()->set('onlyoffice.document_server_url', 'http://localhost:8082');
        config()->set('onlyoffice.internal_app_url', 'http://host.docker.internal:8000');
        config()->set('onlyoffice.jwt_secret', 'test-secret-key-123');

        $ib39 = User::factory()->role('39th_ib')->create();
        $municipality = Municipality::query()->create(['name' => 'CDR Docx '.uniqid()]);
        $record = app(Ib39SurfacedFormerRebelService::class)->create([
            'first_name' => 'Klien',
            'last_name' => 'Tuan',
            'category' => Ib39FrCategory::RegularMember->value,
            'municipality_id' => $municipality->id,
            'surfaced_at' => '2026-09-01',
            'possessed_firearms' => true,
        ], $ib39)->load('cdrProcessing');

        $cdr = $record->cdrProcessing;
        $cdr->update(['status' => 'Ongoing']);
        $cdr->form()->updateOrCreate([], [
            'schema_version' => 2,
            'content' => [
                'report_date' => '2024-01-18',
                'cdr_reference' => '39IB/C',
                'subject_name' => 'Klien Tuan',
                'alias' => 'Boi',
                'gender' => 'Male',
                'individual_affiliation' => 'NPA Member DGF72 LGU',
                'date_of_birth' => '1992-12-21',
                'place_of_birth' => 'Makilala, Cotabato',
                'height' => '5 ft 6 in',
                'build' => 'Medium',
                'neutralization_classification' => 'Voluntary surrendered',
                'personalities' => [
                    ['team_platoon' => 'Platoon Uno', 'name_alias' => '@LUPI', 'fas' => 'M16', 'position' => 'CO'],
                    ['team_platoon' => 'Platoon Dos', 'name_alias' => '@EUGENE', 'fas' => 'AK47', 'position' => 'CO'],
                ],
                'assessment' => 'The Subject was cooperative during the conduct of interview.',
                'recommendation' => 'This unit recommends for the approval of the JAPIC certificate.',
                'debriefer_name' => 'PFC Mark Anthony B Marcelino (Inf) PA',
                'approving_officer_name' => '1LT VICTOR D MARQUEZ (INF) PA',
            ],
            'updated_by' => $ib39->id,
        ]);

        $this->actingAs($ib39)->get(route('ib39.cdr.preview', $cdr))
            ->assertOk()
            ->assertSee('DocsAPI.DocEditor', false)
            ->assertDontSee('Preparing Word document');

        $download = $this->actingAs($ib39)
            ->get(route('onlyoffice.drafts.download-docx', ['ib39-cdr', $cdr->id]))
            ->assertOk();

        $binary = $download->streamedContent();
        $this->assertTrue(str_starts_with($binary, "PK\x03\x04"));

        $tmp = tempnam(sys_get_temp_dir(), 'cdr_zip_');
        file_put_contents($tmp, $binary);
        $zip = new ZipArchive();
        $zip->open($tmp);
        $docXml = (string) $zip->getFromName('word/document.xml');
        $headerXml = (string) $zip->getFromName('word/header1.xml');
        $footerXml = (string) $zip->getFromName('word/footer1.xml');
        $zip->close();
        @unlink($tmp);

        $this->assertStringContainsString('C O N F I D E N T I A L', $headerXml);
        $this->assertStringContainsString('ARMY 2040', $headerXml);
        $this->assertStringContainsString('C O N F I D E N T I A L', $footerXml);
        $this->assertStringContainsString('Honor. Patriotism. Duty', $footerXml);
        $this->assertStringContainsString('CUSTODIAL DEBRIEFING REPORT (CDR)', $docXml);
        $this->assertStringContainsString('18 January 2024', $docXml);
        $this->assertStringContainsString('PERSONAL DATA', $docXml);
        $this->assertStringContainsString('PHYSICAL DESCRIPTION', $docXml);
        $this->assertStringContainsString('Platoon Uno', $docXml);
        $this->assertStringContainsString('Platoon Dos', $docXml);
        $this->assertStringContainsString('PFC MARK ANTHONY B MARCELINO (INF) PA', $docXml);
        $this->assertStringContainsString('1LT VICTOR D MARQUEZ (INF) PA', $docXml);
    }

    private function seedEclipDraft(): void
    {
        $this->enrollment->documentDrafts()->updateOrCreate(
            ['document_type' => PswdoEnrollmentDocumentType::EclipEnrollmentForm],
            [
                'schema_version' => 1,
                'revision' => 1,
                'payload' => [
                    'last_name' => 'Reyd',
                    'first_name' => 'James',
                    'middle_name' => 'Padilla',
                    'address' => 'Harada Butai, Sulop, Davao del Sur',
                    'reintegration_monitoring_number' => 'Demo RM no',
                    'japic_validation_date' => '2026-10-02',
                    'civil_society_organization' => 'Demo civil society organization',
                    'other_government_agency' => 'demo other government agency',
                    'remarks' => 'demo remarks',
                    'firearm_type' => 'Demo firearms',
                    'caliber' => 'demo caliber',
                    'make' => 'demo make',
                    'serial_number' => 'demo serial number',
                    'firearm_remarks' => 'demo remarks',
                    'date_of_issuance' => '2026-10-02',
                    'place_of_issuance' => 'demo place of issuance',
                ],
                'saved_by' => $this->pswdo->id,
                'saved_at' => now(),
            ]
        );
    }

    private function extractDocxXml(string $binary): string
    {
        $tmp = tempnam(sys_get_temp_dir(), 'docx_test_');
        file_put_contents($tmp, $binary);
        $zip = new ZipArchive();
        $zip->open($tmp);
        $xml = (string) $zip->getFromName('word/document.xml');
        $zip->close();
        @unlink($tmp);

        return $xml;
    }

    private function eligibleEnrollment(): PswdoEnrollment
    {
        $ib39 = User::factory()->role('39th_ib')->create();
        $japic = User::factory()->role('japic')->create();
        $municipality = Municipality::query()->create(['name' => 'OnlyOffice '.uniqid()]);
        $record = app(Ib39SurfacedFormerRebelService::class)->create([
            'first_name' => 'James',
            'last_name' => 'Reyd',
            'category' => Ib39FrCategory::RegularMember->value,
            'municipality_id' => $municipality->id,
            'surfaced_at' => '2026-09-01',
            'possessed_firearms' => true,
        ], $ib39)->load('cdrProcessing');

        $cdr = $record->cdrProcessing;
        $cdrVersion = $cdr->finalDocument()->create([
            'source_type' => 'uploaded',
            'storage_path' => "ib39/cdr/{$cdr->id}/final.pdf",
            'original_filename' => 'cdr.pdf',
            'mime_type' => 'application/pdf',
            'size_bytes' => 20,
            'sha256' => hash('sha256', uniqid()),
            'created_by' => $ib39->id,
            'finalized_at' => now(),
        ]);
        $cdr->update(['status' => 'Completed', 'completed_at' => now(), 'completed_by' => $ib39->id]);

        $processing = JapicCertificationProcessing::query()->forceCreate([
            'ib39_surfaced_former_rebel_id' => $record->id,
            'triggering_cdr_final_document_id' => $cdrVersion->id,
            'status' => 'Completed',
            'received_at' => now(),
            'due_at' => now()->addDays(14),
            'completed_at' => now(),
            'completed_by' => $japic->id,
            'lock_version' => 1,
        ]);
        $japicVersion = $processing->documentVersions()->create([
            'version_number' => 1,
            'storage_path' => "japic/certifications/{$processing->id}/final-documents/final.pdf",
            'original_filename' => 'japic.pdf',
            'mime_type' => 'application/pdf',
            'size_bytes' => 20,
            'sha256' => hash('sha256', uniqid()),
            'uploaded_by' => $japic->id,
            'all_signatories_confirmed' => true,
            'correct_final_confirmed' => true,
            'uploaded_at' => now(),
        ]);
        $processing->forceFill(['current_final_version_id' => $japicVersion->id])->save();

        return DB::transaction(fn () => app(PswdoEnrollmentIntakeService::class)->receiveEligible($record->id));
    }
}
