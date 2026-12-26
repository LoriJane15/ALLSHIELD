<?php

namespace Tests\Feature;

use App\Enums\JapicCertificationStatus;
use App\Models\Ib39CdrFinalDocument;
use App\Models\JapicCertificationProcessing;
use App\Models\User;
use App\Services\JapicCertificationDocumentService;
use App\Services\JapicCertificationDocxService;
use App\Services\JapicCertificationDraftService;
use App\Services\JapicCertificationWorkflowService;
use App\Services\OnlyOfficeService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
use ZipArchive;

class JapicCertificationPreviewTest extends TestCase
{
    use RefreshDatabase;

    public function test_existing_print_renderer_and_workspace_do_not_expose_private_paths(): void
    {
        Storage::fake('local');
        [$processing, $japic] = $this->processingWithPhoto();
        $sourcePhotoVersionId = data_get($processing->triggeringCdrFinalDocument->content_snapshot, 'fr_photo_version_id');
        $this->actingAs($japic)->get(route('japic.certifications.workspace', $processing))
            ->assertOk()
            ->assertSee('src="'.route('cdr.photos.preview', $sourcePhotoVersionId).'"', false)
            ->assertSee('Frozen Custodial Debriefing Report photograph')
            ->assertDontSee('View Securely');
        $this->save($processing, $japic, 'First Place');
        $controlNumber = 'CTRL-PREVIEW-'.$processing->id;

        foreach (['japic.certifications.print'] as $route) {
            $response = $this->actingAs($japic)->get(route($route, $processing))->assertOk()
                ->assertHeader('Cache-Control')->assertSee('JOINT AFP-PNP')
                ->assertSee('Emblem')->assertSee('pending')->assertSee('PREPARED BY:')->assertSee('ATTESTED BY:')
                ->assertSee('Enhanced Comprehensive Local Integration Program(E-CLIP)')->assertSee('First Place')
                ->assertSee('Control Number:')->assertSee($controlNumber)
                ->assertSee('She started her affiliation')->assertSee('during 1998')->assertSee('attest her legitimacy')
                ->assertSeeInOrder([
                    '<div class="signature-name">TEST PREPARER</div>',
                    '<div class="signature-rank">CPT</div>',
                    '<div class="signature-name">TEST ATTESTER</div>',
                    '<div class="signature-rank">CPT</div>',
                ], false)
                ->assertSee('Task Force Balik Loob (TFBL);')->assertSee('DILG Provincial/HUC/ICC Office;')
                ->assertSee('E-CLIP and Amnesty Program Cluster of NTF-ELCAC.')
                ->assertDontSee('CamScanner')->assertDontSee('private/japic')->assertDontSee('storage_path')
                ->assertDontSee('DRAFT — NOT FINAL');
            $this->assertStringContainsString('@page{size:A4 portrait', $response->getContent());
        }

        $pdf = $this->get(route('japic.certifications.preview', [$processing, 'download' => 1]))
            ->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $pdf->getContent());
    }

    public function test_fixed_wording_uses_male_and_gender_neutral_frozen_source_values(): void
    {
        Storage::fake('local');
        foreach ([['Male', 'He started his affiliation', 'attest his legitimacy'], ['Unsupported', 'The former rebel started their affiliation', 'attest their legitimacy']] as [$gender, $affiliation, $purpose]) {
            [$processing, $japic] = $this->processingWithPhoto();
            $version = $processing->triggeringCdrFinalDocument;
            $snapshot = $version->content_snapshot;
            $snapshot['content']['gender'] = $gender;
            $version->forceFill(['content_snapshot' => $snapshot])->saveQuietly();
            $this->save($processing, $japic, 'Gender Test');

            $this->actingAs($japic)->get(route('japic.certifications.print', $processing))
                ->assertOk()->assertSee($affiliation)->assertSee($purpose);
        }
    }

    public function test_saved_draft_remains_available_when_onlyoffice_is_disabled(): void
    {
        Storage::fake('local');
        config(['onlyoffice.enabled' => false]);
        Http::fake();
        [$processing, $japic] = $this->processingWithPhoto();
        $this->save($processing, $japic, 'Saved without OnlyOffice');
        $history = $processing->histories()->count();

        $this->actingAs($japic)->get(route('japic.certifications.preview', [$processing, 'surrendered_at' => 'Unsaved place']))
            ->assertRedirect(route('japic.certifications.workspace', $processing))
            ->assertSessionHas('japic_preview_notice')->assertSessionHasNoErrors();
        $this->assertSame('Saved without OnlyOffice', data_get($processing->draft()->sole()->payload, 'certificate.narrative_values.surrendered_at'));
        $this->assertSame($history, $processing->histories()->count());
        $this->assertSame(0, $processing->documentVersions()->count());
        Http::assertNothingSent();
    }

    public function test_without_shared_storage_word_edits_are_saved_locally_and_downloadable_from_history(): void
    {
        $this->enableOnlyOffice();
        config(['filesystems.disks.s3.bucket' => null]);
        Storage::fake('local');
        [$processing, $japic] = $this->processingWithPhoto();
        $processing->forceFill(['assigned_to' => $japic->id])->save();
        $this->save($processing, $japic, 'Saved place without S3');
        $historyCount = $processing->histories()->count();

        $config = $this->editor($processing, $japic);
        $this->assertSame('edit', $config['editorConfig']['mode']);
        $this->assertTrue($config['document']['permissions']['edit']);
        $this->assertStringContainsString('Saved place without S3', $this->wordXml($this->fetchWord($config['document']['url'])));
        $this->get(parse_url($config['document']['url'], PHP_URL_PATH))->assertForbidden();
        $initial = $processing->documentVersions()->sole();
        Storage::disk('local')->assertExists($initial->storage_path);
        Storage::disk('s3')->assertMissing($initial->storage_path);
        $this->assertSame($historyCount, $processing->histories()->count());

        $data = app(JapicCertificationDocumentService::class)->data($processing->fresh());
        $data['payload']['certificate']['narrative_values']['surrendered_at'] = 'Locally saved Word edit';
        $edited = app(JapicCertificationDocxService::class)->build($data);
        Http::fake(['https://japic-office.test/local-edit.docx' => Http::response($edited)]);
        $params = ['scope' => 'japic-certification', 'entityId' => $processing->id];
        $payload = ['key' => $config['document']['key'], 'status' => 6, 'users' => [(string) $japic->id], 'url' => 'https://japic-office.test/local-edit.docx'];
        $token = app(OnlyOfficeService::class)->signJwt(['payload' => $payload]);
        $this->postJson(route('onlyoffice.drafts.callback', $params), ['token' => $token])->assertOk()->assertJson(['error' => 0]);

        $version = $processing->documentVersions()->where('version_number', 2)->sole();
        Storage::disk('local')->assertExists([$initial->storage_path, $version->storage_path]);
        $this->assertSame($version->id, $processing->histories()->where('event', 'document_updated_in_onlyoffice')->sole()->document_version_id);
        $download = route('onlyoffice.drafts.download-docx', [...$params, 'version' => $version->id]);
        $this->actingAs($japic)->get(route('japic.certifications.workspace', $processing))->assertOk()
            ->assertSee('Document updated through OnlyOffice')->assertSee('Word version 2')->assertSee($download);
        $this->assertSame($edited, $this->get($download)->assertOk()->streamedContent());
        $this->assertSame($edited, $this->fetchWord($this->editor($processing, $japic)['document']['url']));
        $this->actingAs(User::factory()->role('japic')->create())->get($download)->assertForbidden();

        $draft = $processing->draft()->sole();
        $certificate = $draft->payload['certificate'];
        unset($certificate['control_number'], $certificate['photo_version_id']);
        $certificate['narrative_values']['surrendered_at'] = 'Latest saved place without S3';
        app(JapicCertificationDraftService::class)->save(
            $processing->fresh(), ['certificate' => $certificate], 'CTRL-PREVIEW-'.$processing->id, 1, 2, null, $japic,
        );

        $url = $config['document']['url'];
        $this->get(parse_url($url, PHP_URL_PATH).'?'.parse_url($url, PHP_URL_QUERY))->assertConflict();
        $latest = $this->editor($processing, $japic);
        $this->assertStringContainsString('Latest saved place without S3', $this->wordXml($this->fetchWord($latest['document']['url'])));
        $this->assertSame($edited, $this->get($download)->assertOk()->streamedContent());
    }

    public function test_native_word_preserves_multiline_values_and_embeds_the_frozen_photo(): void
    {
        Storage::fake('local');
        [$processing, $japic] = $this->processingWithPhoto();
        $this->save($processing, $japic, "First line & place\nSecond <location>");
        $data = app(JapicCertificationDocumentService::class)->data($processing->fresh());
        $data['payload']['certificate']['date_issued'] = null;
        $xml = $this->wordXml(app(JapicCertificationDocxService::class)->build($data));

        $this->assertStringContainsString('First line &amp; place', $xml);
        $this->assertStringContainsString('<w:r><w:br/></w:r>', $xml);
        $this->assertStringContainsString('Second &lt;location&gt;', $xml);
        $this->assertStringNotContainsString('September', $xml);
        $this->assertMatchesRegularExpression('/width:([\d.]+)(pt|px);\s*height:\\1\\2/', $xml);
        $this->assertStringContainsString('<v:imagedata r:id=', $xml);
    }

    public function test_for_signing_preview_remains_available_and_later_uses_the_latest_saved_revision(): void
    {
        $this->enableOnlyOffice();
        Storage::fake('local');
        [$processing, $japic] = $this->processingWithPhoto();
        $this->save($processing, $japic, 'Submitted Place');
        app(JapicCertificationWorkflowService::class)->submitForSigning($processing->fresh(), 1, 1, null, $japic);

        $historyCount = $processing->histories()->count();
        $config = $this->editor($processing, $japic);
        $this->assertSame('view', $config['editorConfig']['mode']);
        $this->assertSame('docx', $config['document']['fileType']);
        $xml = $this->wordXml($this->fetchWord($config['document']['url']));
        $text = strip_tags($xml);
        foreach ([
            'JOINT AFP-PNP INTELLIGENCE COMMITTEE', 'Submitted Place', 'CTRL-PREVIEW-'.$processing->id,
            '09 September 2026', '01 August 2026', 'Preview Subject', 'Preview Address',
            'former member', 'First Area', 'Test Organization', '39IB', '1998',
            'TEST PREPARER', 'TEST ATTESTER', 'Copy Furnished:',
        ] as $value) {
            $this->assertStringContainsString($value, $text);
        }
        $word = new \DOMDocument;
        $this->assertTrue($word->loadXML($xml, LIBXML_NONET));
        $xpath = new \DOMXPath($word);
        $xpath->registerNamespace('w', 'http://schemas.openxmlformats.org/wordprocessingml/2006/main');
        foreach (['TEST PREPARER', 'TEST ATTESTER'] as $name) {
            $nameParagraph = '//w:p[w:r/w:t="'.$name.'"]';
            $this->assertSame(1.0, $xpath->evaluate('count('.$nameParagraph.'/w:r/w:rPr[w:b and w:u[@w:val="single"]])'));
            $this->assertSame(1.0, $xpath->evaluate('count('.$nameParagraph.'/following-sibling::w:p[1]/w:r[w:t="CPT" and not(w:rPr/w:b or w:rPr/w:u)])'));
        }
        $this->assertStringContainsString('w:w="11900" w:h="16840"', $xml);
        $this->assertStringNotContainsString('Emblem', $text);
        $this->assertStringNotContainsString('CamScanner', $text);
        $this->assertSame($historyCount, $processing->histories()->count());
        $this->assertSame($config['document']['key'], $this->editor($processing, $japic)['document']['key']);
        $this->assertSame(1, $processing->documentVersions()->count());

        $draft = $processing->draft()->firstOrFail();
        $certificate = $draft->payload['certificate'];
        unset($certificate['control_number'], $certificate['photo_version_id']);
        $certificate['narrative_values']['surrendered_at'] = 'Latest saved place';
        app(JapicCertificationDraftService::class)->save(
            $processing->fresh(),
            ['certificate' => $certificate],
            'CTRL-PREVIEW-'.$processing->id,
            1,
            2,
            null,
            $japic,
        );

        $latest = $this->editor($processing, $japic);
        $this->assertNotSame($config['document']['key'], $latest['document']['key']);
        $xml = $this->wordXml($this->fetchWord($latest['document']['url']));
        $this->assertStringContainsString('Latest saved place', $xml);
        $this->assertStringNotContainsString('Submitted Place', $xml);
    }

    public function test_word_callback_stores_one_immutable_version_and_rejects_stale_workspace_saves(): void
    {
        $this->enableOnlyOffice();
        Storage::fake('local');
        [$processing, $japic] = $this->processingWithPhoto();
        $this->save($processing, $japic, 'Workspace place');
        $config = $this->editor($processing, $japic);
        $this->assertSame('edit', $config['editorConfig']['mode']);
        $before = $processing->documentVersions()->sole();
        $data = app(JapicCertificationDocumentService::class)->data($processing->fresh());
        $data['payload']['certificate']['narrative_values']['surrendered_at'] = 'Word edit';
        $edited = app(JapicCertificationDocxService::class)->build($data);
        Http::fake(['https://japic-office.test/edited.docx' => Http::response($edited)]);
        $payload = ['key' => $config['document']['key'], 'status' => 2, 'users' => [(string) $japic->id], 'url' => 'https://japic-office.test/edited.docx'];
        $callback = route('onlyoffice.drafts.callback', ['scope' => 'japic-certification', 'entityId' => $processing->id]);
        $token = app(OnlyOfficeService::class)->signJwt(['payload' => $payload]);
        $this->postJson($callback, ['token' => $token])->assertOk()->assertJson(['error' => 0]);
        $this->postJson($callback, ['token' => $token])->assertOk()->assertJson(['error' => 0]);
        $this->assertSame(2, $processing->documentVersions()->count());
        Storage::disk('s3')->assertExists($before->storage_path);
        $this->assertSame(1, $processing->histories()->where('event', 'document_updated_in_onlyoffice')->count());
        $this->assertSame(1, $processing->draftHistories()->count());
        $latest = $this->editor($processing, $japic);
        $this->assertSame($edited, $this->fetchWord($latest['document']['url']));
        $certificate = $processing->draft()->firstOrFail()->payload['certificate'];
        unset($certificate['control_number'], $certificate['photo_version_id']);
        $this->actingAs($japic)->putJson(route('japic.certifications.draft.update', $processing), [
            'revision' => 1, 'lock_version' => 1, 'control_number' => 'CTRL-PREVIEW-'.$processing->id,
            'certificate' => $certificate,
        ])->assertConflict();
        $this->actingAs(User::factory()->role('lgu')->create())
            ->get(route('japic.certifications.preview', $processing))->assertForbidden();
    }

    private function enableOnlyOffice(): void
    {
        Storage::fake('s3');
        config(['filesystems.disks.s3.bucket' => 'japic-test']);
        config(['onlyoffice.enabled' => true, 'onlyoffice.document_server_url' => 'https://japic-office.test', 'onlyoffice.jwt_secret' => 'japic-preview-fake-key']);
        Http::preventStrayRequests();
        Http::fake(['https://japic-office.test/healthcheck' => Http::response('true')]);
    }

    private function editor(JapicCertificationProcessing $processing, User $actor): array
    {
        return $this->actingAs($actor)->get(route('japic.certifications.preview', $processing))->assertOk()
            ->assertViewIs('onlyoffice.editor')->viewData('editorConfig');
    }

    private function fetchWord(string $url): string
    {
        return $this->get(parse_url($url, PHP_URL_PATH).'?'.parse_url($url, PHP_URL_QUERY))->assertOk()->streamedContent();
    }

    private function wordXml(string $binary): string
    {
        $temp = tmpfile();
        fwrite($temp, $binary);
        $zip = new ZipArchive;
        $this->assertTrue($zip->open(stream_get_meta_data($temp)['uri']));
        try {
            return $zip->getFromName('word/document.xml');
        } finally {
            $zip->close();
            fclose($temp);
        }
    }

    private function save(JapicCertificationProcessing $processing, User $japic, string $place): void
    {
        app(JapicCertificationDraftService::class)->save($processing, ['certificate' => [
            'date_issued' => '2026-09-09',
            'narrative_values' => [
                'fr_name' => 'Preview Subject',
                'residence' => 'Preview Address',
                'former_organization_or_category' => 'former member',
                'areas_of_operation' => 'First Area',
                'affiliated_organization' => 'Test Organization',
                'surrendered_to' => '39IB',
                'surrendered_on' => '2026-08-01',
                'surrendered_at' => $place,
            ],
            'prepared_by' => [['full_name' => 'TEST PREPARER', 'rank' => 'CPT']],
            'attested_by' => [['full_name' => 'TEST ATTESTER', 'rank' => 'CPT']],
        ]], 'CTRL-PREVIEW-'.$processing->id, 0, 0, null, $japic);
    }

    private function processingWithPhoto(): array
    {
        $japic = User::factory()->role('japic')->create();
        $actor = User::factory()->role('39th_ib')->create();
        $municipality = DB::table('municipalities')->insertGetId(['name' => 'Preview City', 'created_at' => now(), 'updated_at' => now()]);
        $fr = DB::table('ib39_surfaced_former_rebels')->insertGetId(['reference_number' => 'FR-PREVIEW-'.uniqid(), 'first_name' => 'Preview', 'last_name' => 'Subject', 'category' => 'Regular Member',
            'province' => 'Davao del Sur', 'municipality_id' => $municipality, 'surfaced_at' => '2026-08-01', 'possessed_firearms' => 0, 'created_by' => $actor->id, 'created_at' => now(), 'updated_at' => now()]);
        $cdr = DB::table('ib39_cdr_processings')->insertGetId(['ib39_surfaced_former_rebel_id' => $fr, 'status' => 'Completed', 'completed_at' => now(), 'completed_by' => $actor->id, 'created_at' => now(), 'updated_at' => now()]);
        $photo = DB::table('ib39_cdr_photos')->insertGetId(['cdr_processing_id' => $cdr, 'photo_type' => 'fr_photo', 'created_at' => now(), 'updated_at' => now()]);
        $photoBytes = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=');
        $photoVersion = DB::table('ib39_cdr_photo_versions')->insertGetId(['cdr_photo_id' => $photo, 'version_number' => 1, 'storage_path' => 'ib39/test/photo.png', 'original_filename' => 'photo.png',
            'mime_type' => 'image/png', 'size_bytes' => strlen($photoBytes), 'sha256' => hash('sha256', $photoBytes), 'uploaded_by' => $actor->id, 'created_at' => now(), 'updated_at' => now()]);
        Storage::disk('local')->put('ib39/test/photo.png', $photoBytes);
        DB::table('ib39_cdr_photos')->where('id', $photo)->update(['current_photo_version_id' => $photoVersion]);
        $version = Ib39CdrFinalDocument::query()->forceCreate(['cdr_processing_id' => $cdr, 'source_type' => 'generated', 'storage_path' => 'generated/preview', 'original_filename' => 'preview.html',
            'mime_type' => 'text/html', 'size_bytes' => 1, 'sha256' => str_repeat('d', 64), 'content_schema_version' => 2, 'content_snapshot' => ['content' => ['alias' => 'Alias', 'gender' => 'Female',
                'classification' => 'NPSRL', 'present_address' => 'Address', 'latest_position' => 'Leader', 'organization_affiliation' => 'Organization', 'recruitment_date' => '1998'], 'fr_photo_version_id' => $photoVersion], 'created_by' => $actor->id, 'finalized_at' => now()]);

        return [JapicCertificationProcessing::query()->forceCreate(['ib39_surfaced_former_rebel_id' => $fr, 'triggering_cdr_final_document_id' => $version->id,
            'status' => JapicCertificationStatus::Pending, 'received_at' => now(), 'due_at' => now()->addDays(14), 'lock_version' => 0]), $japic];
    }
}
