<?php

namespace Tests\Feature;

use App\Enums\Ib39CdrPhotoType;
use App\Enums\Ib39FrCategory;
use App\Models\Barangay;
use App\Models\Ib39CdrProcessing;
use App\Models\Ib39SurfacedFormerRebel;
use App\Models\Municipality;
use App\Models\User;
use App\Services\CdrDraftDocxService;
use App\Services\Ib39CdrDocumentHistory;
use App\Services\Ib39SurfacedFormerRebelService;
use App\Services\OnlyOfficeDraftService;
use App\Services\OnlyOfficeService;
use App\Support\Ib39CdrFormSchema;
use DOMDocument;
use DOMXPath;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Mockery;
use RuntimeException;
use Tests\TestCase;
use ZipArchive;

class Ib39CdrSharedHistoryTest extends TestCase
{
    use RefreshDatabase;

    private User $actor;

    private Ib39CdrProcessing $cdr;

    private bool $officeHealthy = true;

    protected function setUp(): void
    {
        parent::setUp();

        config([
            'filesystems.cdr_disk' => 's3',
            'onlyoffice.enabled' => true,
            'onlyoffice.document_server_url' => 'https://office.test',
            'onlyoffice.jwt_secret' => 'synthetic-onlyoffice-secret',
        ]);
        Storage::fake('local');
        Storage::fake('s3');
        Http::preventStrayRequests();
        Http::fake(['https://office.test/healthcheck' => fn () => $this->officeHealthy ? Http::response('true') : Http::response('false', 503)]);
        $this->actor = User::factory()->role('39th_ib')->create();
        $this->cdr = $this->newCdr('Revision');
        $this->actingAs($this->actor);
    }

    public function test_workspace_and_onlyoffice_share_an_immutable_chronological_history(): void
    {
        $this->get(route('ib39.cdr.edit', $this->cdr))->assertOk()->assertSee('No document revisions have been saved.');
        $this->assertDatabaseCount('ib39_cdr_document_revisions', 0);
        $this->save('Workspace narrative')->assertOk();
        $first = $this->cdr->documentRevisions()->sole();
        $this->preview()->assertOk()->assertViewIs('onlyoffice.editor');
        $key = app(Ib39CdrDocumentHistory::class)->documentKey($this->cdr->fresh());
        $seed = Storage::disk('s3')->get($first->storage_path);
        $this->assertNotEmpty($seed);
        Http::fake([
            'https://office.test/unchanged' => Http::response($seed),
            'https://office.test/edit' => Http::response($this->changedDocx()),
            'https://office.test/stale' => Http::response($seed),
            'https://office.test/incomplete' => Http::response("PK\x03\x04incomplete"),
        ]);
        $this->officeCallback($key, 'unchanged', 6)->assertOk()->assertExactJson(['error' => 0]);
        $this->save('Workspace narrative', 1, $first->id)->assertOk()->assertJsonPath('editor_revision', $first->id);
        $this->assertDatabaseCount('ib39_cdr_document_revisions', 1);
        Storage::disk('s3')->assertExists($first->storage_path);
        Storage::disk('local')->assertMissing($first->storage_path);

        $this->officeCallback($key, 'incomplete')->assertInternalServerError()->assertExactJson(['error' => 1]);
        $this->assertDatabaseCount('ib39_cdr_document_revisions', 1);
        $this->officeCallback($key, 'edit', 6)->assertOk()->assertExactJson(['error' => 0]);
        $this->officeCallback($key, 'edit', 2)->assertOk()->assertExactJson(['error' => 0]);
        $second = $this->cdr->documentRevisions()->where('version_number', 2)->sole();
        $this->assertDatabaseCount('ib39_cdr_document_revisions', 2);
        $this->assertSame('onlyoffice', $second->source);
        $this->assertSame($this->actor->id, $second->saved_by);
        $this->assertSame($second->id, app(Ib39CdrDocumentHistory::class)->latestDraft($this->cdr)->id);
        $this->assertSame($second->sha256, hash('sha256', Storage::disk('s3')->get($second->storage_path)));
        $this->save('Stale workspace edit', 1, $first->id)->assertConflict();
        $this->officeCallback($key, 'stale')->assertConflict()->assertExactJson(['error' => 1]);
        $this->officeCallback($key, 'edit', entity: $this->newCdr('Other'))->assertForbidden();
        $this->assertDatabaseCount('ib39_cdr_document_revisions', 2);

        $this->get(route('ib39.cdr.edit', $this->cdr))->assertOk()
            ->assertSeeInOrder(['Document History', 'Version 1', 'Custodial Debriefing Report Workspace', 'Version 2', 'OnlyOffice'])
            ->assertSee('Added: Assessment')
            ->assertSee('Document content updated through OnlyOffice')
            ->assertDontSee('callback_fingerprint')
            ->assertDontSee($second->storage_path)
            ->assertDontSee($second->sha256)
            ->assertDontSee($key)
            ->assertDontSee('synthetic-onlyoffice-secret')
            ->assertDontSee('https://office.test/edit');
        $this->get(route('ib39.cdr.history.download', [$this->cdr, $second->id]))->assertOk()
            ->assertStreamedContent(Storage::disk('s3')->get($second->storage_path));
        $this->saveForm(['assessment' => 'Stale workspace edit'], 1, $first->id)
            ->assertRedirect(route('ib39.cdr.edit', $this->cdr))->assertSessionHasErrors('cdr');
        $editor = $this->get(route('ib39.cdr.preview', $this->cdr))->assertOk()->assertViewIs('onlyoffice.editor');
        $this->fetchEditorDocument($editor->viewData('editorConfig')['document']['url'])->assertOk()
            ->assertStreamedContent(Storage::disk('s3')->get($second->storage_path));
        $this->assertDatabaseCount('ib39_cdr_document_revisions', 2);
    }

    public function test_preview_uses_saved_values_and_current_private_word_file_without_a_shared_disk(): void
    {
        config(['filesystems.cdr_disk' => null]);
        $this->save('Initial saved narrative')->assertOk();
        Http::assertNothingSent();
        $first = $this->preview()->assertOk()->assertViewIs('onlyoffice.editor')->viewData('editorConfig')['document'];
        $this->assertStringContainsString('Initial saved narrative', $this->documentXml($this->fetchEditorDocument($first['url'])->assertOk()->streamedContent()));
        $key = $first['key'];
        Http::fake(['https://office.test/local-edit' => Http::response(app(CdrDraftDocxService::class)->buildDocxBinary($this->cdr, ['assessment' => 'New legacy edit']))]);
        $this->officeCallback($key, 'local-edit')->assertOk()->assertExactJson(['error' => 0]);
        $this->officeCallback($key, 'local-edit')->assertOk()->assertExactJson(['error' => 0]);

        $this->save('New saved narrative')->assertOk();
        $latest = $this->get(route('ib39.cdr.preview', ['cdr' => $this->cdr, 'content' => ['assessment' => 'Unsaved narrative']]))
            ->assertOk()->assertViewIs('onlyoffice.editor')->viewData('editorConfig')['document'];
        $xml = $this->documentXml($this->fetchEditorDocument($latest['url'])->assertOk()->streamedContent());
        $this->assertStringContainsString('New saved narrative', $xml);
        $this->assertStringNotContainsString('Unsaved narrative', $xml);
        $this->assertStringNotContainsString('Initial saved narrative', $xml);
        $this->assertStringNotContainsString('New legacy edit', $xml);
        $this->fetchEditorDocument($first['url'])->assertConflict();
        $this->officeCallback($key, 'stale-local')->assertConflict();
        $this->assertSame('New saved narrative', $this->cdr->form()->sole()->content['assessment']);
        $history = $this->cdr->statusHistories()->whereIn('event', ['draft_saved', 'draft_updated'])->get();
        $this->assertCount(3, $history);
        $this->assertSame(1, $history->filter(fn ($event) => ($event->draftDetails()['source'] ?? null) === 'onlyoffice')->count());
        $this->get(route('ib39.cdr.edit', $this->cdr))->assertOk()
            ->assertSee('Document content updated through OnlyOffice')->assertDontSee('"receipt"', false);
    }

    public function test_preview_serves_every_saved_field_to_onlyoffice_in_the_same_tab(): void
    {
        $workspace = $this->get(route('ib39.cdr.edit', $this->cdr))->assertOk()->assertDontSee('Edit in OnlyOffice');
        $html = new DOMDocument;
        @$html->loadHTML($workspace->getContent());
        $xpath = new DOMXPath($html);
        $links = $xpath->query('//a[contains(normalize-space(.), "Preview Draft") and not(@target)]');
        $this->assertSame(1, $links->length);
        $this->assertSame(route('ib39.cdr.preview', $this->cdr), $links->item(0)->getAttribute('href'));
        $this->assertSame(0, $xpath->query('//button[@name="save_intent" and @value="preview"]')->length);
        $this->assertDatabaseCount('ib39_cdr_document_revisions', 0);

        $payload = $expected = [];
        foreach (Ib39CdrFormSchema::sections() as $section) {
            foreach ($section['fields'] as $key => $field) {
                $value = match ($field['type']) {
                    'date' => $key === 'report_date' ? '2026-11-25' : '1992-12-21',
                    'yes_na_text' => 'yes',
                    default => 'Synthetic '.str_replace('_', ' ', $key),
                };
                $payload[$key] = $value;
                if ($field['type'] !== 'yes_na_text') {
                    $expected[] = match ($key) {
                        'report_date' => '25 November 2026',
                        'date_of_birth' => '21 December 1992',
                        'debriefer_name', 'approving_officer_name' => strtoupper($value),
                        default => $value,
                    };
                }
            }
        }
        foreach (Ib39CdrFormSchema::repeatableSections() as $key => $section) {
            foreach ($section['columns'] as $column => $label) {
                $payload[$key][0][$column] = $expected[] = 'Synthetic '.str_replace('_', ' ', $key).' '.$label;
            }
            if (isset($section['status_key'])) {
                $payload[$section['status_key']] = 'yes';
            }
        }
        $payload['assessment'] .= "\n\nSafe <literal> & second line";
        $payload['weight'] = 'Synthetic weight'."\n0";
        config(['onlyoffice.enabled' => false]);
        $this->saveForm($payload)->assertRedirect(route('ib39.cdr.edit', $this->cdr));
        Http::assertNothingSent();
        config(['onlyoffice.enabled' => true]);
        $revision = $this->cdr->documentRevisions()->sole();
        $this->assertEquals($payload, $this->cdr->form()->sole()->content);
        $editor = $this->preview()->assertOk()->assertViewIs('onlyoffice.editor');
        $document = $editor->viewData('editorConfig')['document'];
        $this->assertSame('docx', $document['fileType']);
        $this->get(route('onlyoffice.drafts.file', ['ib39-cdr', $this->cdr->id]))->assertForbidden();
        $stream = $this->fetchEditorDocument($document['url'])->assertOk()->streamedContent();
        $this->assertSame(Storage::disk('s3')->get($revision->storage_path), $stream);
        $tmp = tmpfile();
        fwrite($tmp, $stream);
        $zip = new ZipArchive;
        $this->assertTrue($zip->open(stream_get_meta_data($tmp)['uri']));
        try {
            $xml = new DOMDocument;
            $this->assertTrue($xml->loadXML($zip->getFromName('word/document.xml')));
            foreach ($expected as $value) {
                $this->assertStringContainsString($value, $xml->textContent);
            }
            $this->assertStringContainsString('Safe <literal> & second line', $xml->textContent);
            $this->assertStringContainsString('Synthetic weight0', $xml->textContent);
            $this->assertGreaterThanOrEqual(9, substr_count($xml->textContent, 'Yes'));
            $this->assertStringContainsString('C O N F I D E N T I A L', $zip->getFromName('word/header1.xml'));
            $this->assertStringContainsString('Honor. Patriotism. Duty', $zip->getFromName('word/footer1.xml'));
        } finally {
            $zip->close();
            fclose($tmp);
        }
        $this->saveForm($payload, 1, $revision->id)->assertRedirect(route('ib39.cdr.edit', $this->cdr));
        $this->preview()->assertOk()->assertViewIs('onlyoffice.editor');
        $this->assertDatabaseCount('ib39_cdr_document_revisions', 1);
        $this->assertSame(1, $this->cdr->statusHistories()->whereIn('event', ['draft_saved', 'draft_updated'])->count());

        $payload['assessment'] = 'New preview revision';
        $this->saveForm($payload, 1, $revision->id)->assertRedirect(route('ib39.cdr.edit', $this->cdr));
        $latest = $this->preview()->assertOk()->viewData('editorConfig')['document'];
        $this->assertNotSame($document['key'], $latest['key']);
        $this->fetchEditorDocument($document['url'])->assertConflict();
        $this->fetchEditorDocument($latest['url'])->assertOk()
            ->assertStreamedContent(Storage::disk('s3')->get($this->cdr->documentRevisions()->latest('version_number')->firstOrFail()->storage_path));
        $this->assertDatabaseCount('ib39_cdr_document_revisions', 2);
        $this->assertSame(2, $this->cdr->statusHistories()->whereIn('event', ['draft_saved', 'draft_updated'])->count());
    }

    public function test_preparing_and_repairing_an_unchanged_shared_draft_creates_no_visible_history(): void
    {
        $initial = $this->preview()->assertOk()->assertViewIs('onlyoffice.editor')->viewData('editorConfig')['document']['key'];
        $first = $this->cdr->documentRevisions()->sole();
        $this->assertSame(Ib39CdrDocumentHistory::PREPARED_SOURCE, $first->source);
        $this->assertSame($initial, $this->preview()->assertOk()->viewData('editorConfig')['document']['key']);
        $this->assertDatabaseCount('ib39_cdr_document_revisions', 1);

        Storage::disk('s3')->put($first->storage_path, 'damaged Word file');
        $repair = $this->preview()->assertOk()->assertViewIs('onlyoffice.editor')->viewData('editorConfig')['document']['key'];
        $this->assertNotSame($initial, $repair);
        $this->assertDatabaseCount('ib39_cdr_document_revisions', 2);
        $this->assertSame(0, $this->cdr->statusHistories()->whereIn('event', ['draft_saved', 'draft_updated'])->count());
        $this->get(route('ib39.cdr.edit', $this->cdr))->assertOk()->assertSee('No document revisions have been saved.');
    }

    public function test_save_validation_and_failed_preview_generation_have_separate_messages(): void
    {
        $workspace = route('ib39.cdr.edit', $this->cdr);
        $this->from($workspace)->saveForm(['report_date' => 'invalid'])
            ->assertRedirect($workspace)->assertSessionHasErrors('content.report_date');
        $this->mock(CdrDraftDocxService::class)->shouldReceive('buildDocxBinary')->once()
            ->andThrow(new RuntimeException('Synthetic generator failure'));
        $this->preview()->assertRedirect($workspace)->assertSessionDoesntHaveErrors()
            ->assertSessionHas('cdr_preview_notice', 'The Custodial Debriefing Report document could not be opened. Your saved draft is unchanged. Please try Preview Draft again.');
        $this->assertNull($this->cdr->form()->sole()->content);
        $this->assertDatabaseCount('ib39_cdr_document_revisions', 0);
        $this->assertSame(0, $this->cdr->statusHistories()->whereIn('event', ['draft_saved', 'draft_updated'])->count());
    }

    public function test_save_works_with_onlyoffice_disabled_and_an_outage_is_reported_only_from_preview(): void
    {
        config(['filesystems.cdr_disk' => null, 'onlyoffice.enabled' => false]);
        $workspace = route('ib39.cdr.edit', $this->cdr);
        $this->saveForm(['assessment' => 'Saved while offline'])->assertRedirect($workspace)->assertSessionDoesntHaveErrors();
        Http::assertNothingSent();
        $this->assertSame('Saved while offline', $this->cdr->form()->sole()->content['assessment']);
        $this->preview()->assertRedirect($workspace)->assertSessionDoesntHaveErrors()->assertSessionHas('cdr_preview_notice');

        config(['onlyoffice.enabled' => true]);
        $this->officeHealthy = false;
        $this->preview()->assertRedirect($workspace)->assertSessionDoesntHaveErrors()->assertSessionHas('cdr_preview_notice');
        $this->get($workspace)->assertOk()->assertSee('OnlyOffice is temporarily unavailable. Your saved draft is unchanged.')
            ->assertDontSee('Please check the highlighted errors:')->assertDontSee('Preview Draft requires OnlyOffice and CDR shared storage to be available.');
        Storage::disk('local')->assertMissing(app(OnlyOfficeDraftService::class)->storagePath('ib39-cdr', $this->cdr->id));
        $this->assertSame('Saved while offline', $this->cdr->form()->sole()->content['assessment']);
        $this->assertDatabaseCount('ib39_cdr_document_revisions', 0);
        $this->assertSame(1, $this->cdr->statusHistories()->whereIn('event', ['draft_saved', 'draft_updated'])->count());
    }

    public function test_packing_large_repeatable_forms_uses_the_normal_validation_and_preserves_the_last_row(): void
    {
        $payload = [];
        foreach (Ib39CdrFormSchema::repeatableSections() as $key => $section) {
            $payload[$key] = array_fill(0, 50, array_fill_keys(array_keys($section['columns']), 'Saved row entry'));
        }
        $payload['chronology'][49]['remarks'] = 'Last packed field';
        $this->put(route('ib39.cdr.update', $this->cdr), [
            'save_intent' => 'manual', 'content_json' => json_encode($payload, JSON_THROW_ON_ERROR),
            'editor_generation' => 0, 'editor_revision' => 0,
        ])->assertRedirect();
        $this->assertSame('Last packed field', $this->cdr->form()->sole()->content['chronology'][49]['remarks']);
    }

    public function test_failed_storage_preserves_the_previous_workspace_and_version(): void
    {
        $this->save('Original')->assertOk();
        $revision = $this->cdr->documentRevisions()->sole();
        $storage = Mockery::mock(FilesystemAdapter::class);
        $storage->shouldReceive('put')->twice()->andReturnFalse();
        $storage->shouldReceive('delete')->twice()->andReturnTrue();
        Storage::set('s3', $storage);

        $this->save('Failed revision', 1, $revision->id)->assertInternalServerError();
        $this->assertSame('Original', $this->cdr->form()->sole()->content['assessment']);
        $key = app(Ib39CdrDocumentHistory::class)->documentKey($this->cdr->fresh());
        Http::fake(['https://office.test/failed' => Http::response($this->changedDocx())]);
        $this->officeCallback($key, 'failed')->assertInternalServerError()->assertExactJson(['error' => 1]);
        $this->assertDatabaseCount('ib39_cdr_document_revisions', 1);
        $this->assertSame($revision->id, app(Ib39CdrDocumentHistory::class)->latestDraft($this->cdr)->id);
        $this->assertSame(1, (int) $this->cdr->fresh()->draft_editor_generation);
    }

    public function test_photo_and_final_uploads_write_shared_objects_and_protect_private_downloads(): void
    {
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=', true);
        $photoRoute = route('ib39.cdr.photos.store', $this->cdr);
        $this->post($photoRoute, [
            'photo_type' => Ib39CdrPhotoType::FrPhoto->value,
            'photo' => UploadedFile::fake()->createWithContent('photo.png', $png),
        ])->assertRedirect();
        $photo = $this->cdr->photos()->sole()->versions()->sole();
        $photoDraft = $this->cdr->documentRevisions()->sole();
        $this->assertSame($photo->id, $photoDraft->photo_version_id);
        $this->assertSame('s3', $photo->storage_disk);
        $this->assertSame(hash('sha256', $png), $photo->sha256);
        Storage::disk('s3')->assertExists($photo->storage_path);
        Storage::disk('local')->assertMissing($photo->storage_path);

        $this->post(route('ib39.cdr.documents.upload', $this->cdr), [
            'document' => UploadedFile::fake()->createWithContent('signed.png', $png),
            'confirmed' => '1',
        ])->assertRedirect();
        $final = $this->cdr->finalDocuments()->sole();
        $finalRevision = $this->cdr->documentRevisions()->where('state', 'final')->sole();
        $this->assertSame($final->id, $finalRevision->final_document_id);
        $this->assertSame('s3', $final->storage_disk);
        $this->assertSame(hash('sha256', $png), $final->sha256);
        Storage::disk('s3')->assertExists($final->storage_path);
        Storage::disk('local')->assertMissing($final->storage_path);

        $otherDevice = User::factory()->role('39th_ib')->create();
        $photoUrl = route('ib39.cdr.photos.show', $photo);
        $finalUrl = route('ib39.cdr.documents.download', $this->cdr);
        $versionUrl = route('ib39.cdr.history.download', [$this->cdr, $finalRevision->id]);
        $this->actingAs($otherDevice)->get($photoUrl)->assertOk()->assertStreamedContent($png);
        $this->get($finalUrl)->assertOk()->assertStreamedContent($png);
        $this->get($versionUrl)->assertOk()->assertStreamedContent($png);
        $this->get(route('ib39.cdr.history.download', [$this->newCdr('Different'), $photoDraft->id]))->assertNotFound();
        config(['onlyoffice.enabled' => false]);
        $this->get(route('ib39.cdr.print', $this->cdr))->assertOk()->assertViewIs('ib39.cdr.document');
        $this->get(route('ib39.cdr.preview', $this->cdr))->assertRedirect(route('ib39.cdr.edit', $this->cdr));
        $this->actingAs(User::factory()->role('lgu')->create());
        foreach ([$photoUrl, $finalUrl, $versionUrl] as $url) {
            $this->get($url)->assertForbidden();
        }
    }

    private function preview(): TestResponse
    {
        return $this->get(route('ib39.cdr.preview', $this->cdr));
    }

    private function saveForm(array $content, int $generation = 0, int $revision = 0): TestResponse
    {
        return $this->put(route('ib39.cdr.update', $this->cdr), [
            'content' => $content, 'save_intent' => 'manual', 'editor_generation' => $generation, 'editor_revision' => $revision,
        ]);
    }

    private function fetchEditorDocument(string $url): TestResponse
    {
        return $this->get(parse_url($url, PHP_URL_PATH).'?'.parse_url($url, PHP_URL_QUERY));
    }

    private function documentXml(string $binary): string
    {
        $tmp = tmpfile();
        fwrite($tmp, $binary);
        $zip = new ZipArchive;
        $this->assertTrue($zip->open(stream_get_meta_data($tmp)['uri']));
        try {
            return $zip->getFromName('word/document.xml');
        } finally {
            $zip->close();
            fclose($tmp);
        }
    }

    private function save(string $assessment, int $generation = 0, int $revision = 0): TestResponse
    {
        return $this->putJson(route('ib39.cdr.update', $this->cdr), [
            'content' => ['assessment' => $assessment],
            'editor_generation' => $generation,
            'editor_revision' => $revision,
        ]);
    }

    private function officeCallback(string $key, string $path, int $status = 2, ?Ib39CdrProcessing $entity = null): TestResponse
    {
        $payload = ['status' => $status, 'key' => $key, 'url' => 'https://office.test/'.$path, 'users' => [(string) $this->actor->id]];
        $token = app(OnlyOfficeService::class)->signJwt(['payload' => $payload]);

        return $this->postJson(route('onlyoffice.drafts.callback', [
            'scope' => 'ib39-cdr',
            'entityId' => ($entity ?? $this->cdr)->id,
        ]), ['token' => $token]);
    }

    private function changedDocx(): string
    {
        return app(CdrDraftDocxService::class)->buildDocxBinary($this->cdr, ['assessment' => 'OnlyOffice narrative']);
    }

    private function newCdr(string $lastName): Ib39CdrProcessing
    {
        $municipality = Municipality::firstOrCreate(['name' => 'Shared History Municipality']);
        $barangay = Barangay::firstOrCreate(['municipality_id' => $municipality->id, 'name' => 'Shared History Barangay']);

        return app(Ib39SurfacedFormerRebelService::class)->create([
            'first_name' => 'Synthetic',
            'last_name' => $lastName,
            'category' => Ib39FrCategory::RegularMember->value,
            'province' => Ib39SurfacedFormerRebel::DEFAULT_PROVINCE,
            'municipality_id' => $municipality->id,
            'barangay_id' => $barangay->id,
            'surfaced_at' => '2026-08-31',
            'possessed_firearms' => false,
        ], $this->actor)->cdrProcessing;
    }
}
