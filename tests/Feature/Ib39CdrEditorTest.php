<?php

namespace Tests\Feature;

use App\Enums\Ib39CdrPhotoType;
use App\Enums\Ib39CdrStatus;
use App\Enums\Ib39FrCategory;
use App\Models\Barangay;
use App\Models\Ib39CdrFinalDocument;
use App\Models\Ib39CdrPhotoVersion;
use App\Models\Ib39SurfacedFormerRebel;
use App\Models\Municipality;
use App\Models\User;
use App\Services\CdrDraftDocxService;
use App\Services\Ib39SurfacedFormerRebelService;
use App\Support\Ib39CdrFormSchema;
use App\Support\OfficialDocumentPdf;
use DOMDocument;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;
use ZipArchive;

class Ib39CdrEditorTest extends TestCase
{
    use RefreshDatabase;

    private User $actor;

    private Ib39SurfacedFormerRebel $record;

    protected function setUp(): void
    {
        parent::setUp();

        $municipality = Municipality::query()->create(['name' => 'Synthetic CDR Municipality']);
        $barangay = Barangay::query()->create(['municipality_id' => $municipality->id, 'name' => 'Synthetic CDR Barangay']);
        $this->actor = User::factory()->role('39th_ib')->create();
        $this->record = app(Ib39SurfacedFormerRebelService::class)->create([
            'first_name' => 'OriginalFirst',
            'last_name' => 'OriginalLast',
            'category' => Ib39FrCategory::RegularMember->value,
            'province' => Ib39SurfacedFormerRebel::DEFAULT_PROVINCE,
            'municipality_id' => $municipality->id,
            'barangay_id' => $barangay->id,
            'surfaced_at' => '2026-08-31',
            'possessed_firearms' => false,
        ], $this->actor);
    }

    public function test_cdr_routes_reject_guests_inactive_accounts_other_roles_and_soft_deleted_parents(): void
    {
        Storage::fake('local');
        $cdr = $this->record->cdrProcessing;
        $this->actingAs($this->actor)->post(route('ib39.cdr.photos.store', $cdr), [
            'photo_type' => Ib39CdrPhotoType::FrPhoto->value,
            'photo' => $this->fakePng('authorization.png'),
        ])->assertRedirect();
        $version = Ib39CdrPhotoVersion::query()->sole();

        $routes = [
            ['GET', route('ib39.cdr.show', $cdr)],
            ['POST', route('ib39.cdr.start', $cdr)],
            ['GET', route('ib39.cdr.edit', $cdr)],
            ['PUT', route('ib39.cdr.update', $cdr)],
            ['GET', route('ib39.cdr.preview', $cdr)],
            ['GET', route('ib39.cdr.print', $cdr)],
            ['GET', route('ib39.cdr.download', $cdr)],
            ['POST', route('ib39.cdr.photos.store', $cdr)],
            ['GET', route('ib39.cdr.photos.show', $version)],
        ];

        foreach ($routes as [$method, $url]) {
            auth()->logout();
            $this->call($method, $url)->assertRedirect();
        }

        $otherRole = User::factory()->role('lgu')->create();
        foreach ($routes as [$method, $url]) {
            $this->actingAs($otherRole)->call($method, $url)->assertForbidden();
        }

        $inactive = User::factory()->role('39th_ib')->create(['is_active' => false]);
        foreach ($routes as [$method, $url]) {
            $this->actingAs($inactive)->call($method, $url)->assertRedirect(route('login'));
        }

        $this->record->delete();
        foreach ($routes as [$method, $url]) {
            $this->actingAs($this->actor)->call($method, $url)->assertForbidden();
        }
    }

    public function test_start_and_incomplete_draft_saves_are_idempotent_and_never_complete_the_cdr(): void
    {
        $cdr = $this->record->cdrProcessing;
        $this->actingAs($this->actor)->post(route('ib39.cdr.start', $cdr))->assertRedirect(route('ib39.cdr.edit', $cdr));
        $startedAt = $cdr->fresh()->started_at;

        $this->actingAs($this->actor)->put(route('ib39.cdr.update', $cdr), ['content' => []])->assertRedirect();
        $this->actingAs($this->actor)->put(route('ib39.cdr.update', $cdr), ['content' => ['assessment' => 'Incomplete assessment']])->assertRedirect();

        $cdr->refresh();
        $this->assertSame(Ib39CdrStatus::Ongoing, $cdr->status);
        $this->assertTrue($startedAt->equalTo($cdr->started_at));
        $this->assertNull($cdr->completed_at);
        $this->assertGreaterThanOrEqual(3, $cdr->statusHistories()->count());
        $this->assertDatabaseHas('ib39_cdr_status_histories', [
            'cdr_processing_id' => $cdr->id,
            'event' => 'draft_saved',
            'user_id' => $this->actor->id,
        ]);
        $this->assertDatabaseCount('ib39_cdr_final_documents', 0);
    }

    public function test_every_supported_workspace_field_persists_and_preview_uses_the_saved_form(): void
    {
        $cdr = $this->record->cdrProcessing;
        $payload = [];
        $renderedValues = [];
        foreach (Ib39CdrFormSchema::sections() as $section) {
            foreach ($section['fields'] as $key => $field) {
                $payload[$key] = match ($field['type']) {
                    'date' => '2026-11-25',
                    'yes_na_text' => 'yes',
                    default => $key === 'weight' ? '0' : 'Synthetic '.str_replace('_', ' ', $key),
                };
                if ($field['type'] !== 'yes_na_text') {
                    $renderedValues[] = $key === 'report_date' ? '25 November 2026' : $payload[$key];
                }
            }
        }
        foreach (Ib39CdrFormSchema::repeatableSections() as $key => $section) {
            $row = [];
            foreach ($section['columns'] as $field => $label) {
                $row[$field] = 'Synthetic '.str_replace('_', ' ', $key).' '.$label;
                $renderedValues[] = $row[$field];
            }
            $payload[$key] = [$row];
            if (isset($section['status_key'])) {
                $payload[$section['status_key']] = 'yes';
            }
        }
        $requestContent = $payload;
        $requestContent['siblings'] = [8 => $payload['siblings'][0]];
        $this->actingAs($this->actor)->put(route('ib39.cdr.update', $cdr), ['content' => $requestContent, 'save_intent' => 'manual'])->assertRedirect();
        $this->assertEquals($payload, $cdr->form()->sole()->content);

        $previewUrl = route('ib39.cdr.print', ['cdr' => $cdr, 'content' => ['assessment' => 'Unsaved browser value']]);
        $preview = $this->get($previewUrl)->assertOk()->assertViewIs('ib39.cdr.document')->assertDontSee('Unsaved browser value');
        foreach ($renderedValues as $value) {
            $preview->assertSee($value);
        }
        $preview->assertSee('white-space:pre-wrap">0</span>', false);
    }

    public function test_history_groups_one_manual_save_and_describes_a_later_add_update_and_clear(): void
    {
        $this->actingAs($this->actor);
        $cdr = $this->record->cdrProcessing;
        $saveUrl = route('ib39.cdr.update', $cdr);
        $saveEvents = fn () => $cdr->statusHistories()->whereIn('event', ['draft_saved', 'draft_updated'])->orderBy('id');
        $first = ['alias' => 'Private old alias', 'present_address' => 'Private old address', 'height' => 'Private old height'];
        $this->travelTo(now()->setDate(2026, 12, 10)->setTime(14, 30));
        $this->put($saveUrl, ['content' => $first, 'save_intent' => 'manual'])->assertRedirect();
        $this->assertSame(['Added: Cover/control information, Personal Data, Physical Description'], $saveEvents()->sole()->draftDetails()['summary']);

        $this->put($saveUrl, ['content' => ['hair_color' => null, ...array_reverse($first, true)], 'save_intent' => 'manual'])->assertRedirect();
        $this->putJson($saveUrl, ['content' => ['assessment' => 'Uncommitted background edit']], ['X-Requested-With' => 'XMLHttpRequest'])
            ->assertUnprocessable();
        $this->putJson($saveUrl, ['content' => ['report_date' => 'invalid date'], 'save_intent' => 'manual'])
            ->assertUnprocessable()->assertJsonValidationErrors('content.report_date');
        $this->get(route('ib39.cdr.print', $cdr))->assertOk()->assertSee('Private old alias');
        $this->get(route('ib39.cdr.download', $cdr))->assertOk();
        $this->assertSame(1, $saveEvents()->count());

        $this->travel(1)->day();
        $this->put($saveUrl, ['content' => [
            'alias' => '', 'present_address' => 'New synthetic address', 'assessment' => 'New assessment', 'height' => 'Current height',
        ], 'save_intent' => 'manual'])->assertRedirect();
        $this->assertCount(2, $saveEvents()->get());
        $this->get(route('ib39.cdr.print', $cdr))->assertOk()->assertSee('New synthetic address')->assertDontSee('Private old alias');
        $this->get(route('ib39.cdr.edit', $cdr))->assertOk()
            ->assertSeeInOrder(['Added: Cover/control information, Personal Data, Physical Description', 'December 10, 2026', 'Added: Assessment', 'Updated: Present address, Height', 'Cleared: Alias', 'December 11, 2026'])
            ->assertSee('Custodial Debriefing Report Workspace')
            ->assertDontSee('Private old alias')
            ->assertDontSee('Private old address')
            ->assertDontSee('performAutoSave', false);
        $this->travelBack();
    }

    public function test_history_normalizes_equivalent_dates_and_empty_repeatable_cells(): void
    {
        $this->assertSame([], Ib39CdrFormSchema::changeSummary(
            ['report_date' => '10 December 2026', 'siblings' => [3 => ['address' => null, 'name' => ' Test ']]],
            ['report_date' => '2026-12-10', 'siblings' => [['name' => 'Test', 'address' => '']]],
        ));
    }

    public function test_structured_repeatable_content_signatories_are_saved_encrypted_without_changing_fr_profile(): void
    {
        $cdr = $this->record->cdrProcessing;
        $payload = ['content' => [
            'subject_name' => 'CDR-specific identity',
            'assessment' => 'Structured narrative only',
            'debriefer_name' => 'Editable Debriefer',
            'approving_officer_name' => 'Editable Approver',
            'siblings' => [['name' => 'Synthetic Relative', 'address' => 'Synthetic Address']],
            'party_member_status' => 'yes',
            'party_member_courses' => [['course' => 'Synthetic Course', 'attendees' => '', 'instructor' => '']],
        ]];

        $this->actingAs($this->actor)->put(route('ib39.cdr.update', $cdr), $payload)->assertRedirect();
        $form = $cdr->form()->firstOrFail();

        $this->assertSame('Editable Debriefer', $form->content['debriefer_name']);
        $this->assertSame('Synthetic Relative', $form->content['siblings'][0]['name']);
        $this->assertSame($this->actor->id, $form->last_edited_by);
        $this->assertStringNotContainsString('Structured narrative only', DB::table('ib39_cdr_forms')->where('id', $form->id)->value('content'));
        $this->assertStringNotContainsString('Structured narrative only', DB::table('audit_logs')->where('entity_id', $cdr->id)->pluck('new_values')->implode(' '));
        $this->assertSame('OriginalFirst', $this->record->fresh()->first_name);
        $this->assertSame('OriginalLast', $this->record->fresh()->last_name);
    }

    public function test_draft_validation_rejects_unknown_keys_protected_fields_invalid_rows_and_excessive_rows(): void
    {
        $cdr = $this->record->cdrProcessing;
        $this->actingAs($this->actor)->put(route('ib39.cdr.update', $cdr), ['status' => 'Completed', 'content' => ['unknown' => 'value']])
            ->assertSessionHasErrors(['status', 'content']);
        $this->actingAs($this->actor)->put(route('ib39.cdr.update', $cdr), ['content' => ['siblings' => [['unknown' => 'value']]]])
            ->assertSessionHasErrors('content.siblings.0');
        $this->actingAs($this->actor)->put(route('ib39.cdr.update', $cdr), ['content' => ['siblings' => array_fill(0, 51, ['name' => 'Row'])]])
            ->assertSessionHasErrors('content.siblings');

        $this->assertSame(Ib39CdrStatus::Pending, $cdr->fresh()->status);
    }

    public function test_conditional_sections_clear_na_rows_and_limited_narratives_render_safely(): void
    {
        $cdr = $this->record->cdrProcessing;
        $this->actingAs($this->actor)->put(route('ib39.cdr.update', $cdr), ['content' => [
            'party_member_status' => 'na',
            'party_member_courses' => [['course' => 'Must be cleared', 'attendees' => 'One', 'instructor' => 'Two']],
            'violent_activities_status' => 'na',
            'violent_activities' => [['date_period' => '2026', 'activity' => 'Must be cleared']],
            'chronology_status' => 'na',
            'chronology' => [['date_period' => '2026', 'activity' => 'Must be cleared', 'remarks' => 'Must be cleared']],
            'manpower' => "- **First**\n- <script>alert(1)</script>\n[unsafe](javascript:alert(2))",
        ]])->assertRedirect();

        $content = $cdr->form()->firstOrFail()->content;
        $this->assertSame([], $content['party_member_courses']);
        $this->assertSame([], $content['violent_activities']);
        $this->assertSame([], $content['chronology']);

        $preview = $this->actingAs($this->actor)->get(route('ib39.cdr.print', $cdr))->assertOk();
        $preview->assertSeeInOrder(['Party Member', 'N/A', 'Significant violent involvement', 'N/A'])
            ->assertSee('<ul><li><strong>First</strong></li>', false)
            ->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)
            ->assertDontSee('<script>alert(1)</script>', false)
            ->assertDontSee('href="javascript:', false)
            ->assertDontSee('Must be cleared');
    }

    public function test_editor_has_exact_navigation_order_fixed_furniture_and_one_fr_photo_input(): void
    {
        $response = $this->actingAs($this->actor)->get(route('ib39.cdr.edit', $this->record->cdrProcessing))->assertOk();
        $response->assertSeeInOrder(['Cover/control information', 'Former Rebel Photo', 'Personal Data', 'Physical Description', 'Parents/family', 'Brothers/Sisters', 'Children', 'II. Circumstances of Neutralization', 'III. Background of Entry in the CTM', 'Party Member', 'NPA Member', 'Subversive Mass Activist', 'Significant violent involvement', 'Significant non-violent involvement', 'IV. Order of Battle', 'Composition', 'Disposition', 'Strength and Firearms', 'Manpower', 'Firepower', 'Training', 'Logistics', 'Strategy and Tactics', 'Combat Effectiveness', 'Plans', 'NPA Personalities', 'Posting Areas', 'Mass Contacts', 'Supply Routes', 'NPA Active', 'Other Significant Information', 'Chronology', 'Assessment', 'Recommendation', 'Signatories'])
            ->assertDontSee('name="content[headquarters]"', false)
            ->assertDontSee('name="content[debriefer_rank]"', false)
            ->assertDontSee('Whole-body with firearm')
            ->assertDontSee('Half-body without firearm');
        $this->assertSame(1, substr_count($response->getContent(), 'type="file" name="photo"'));
    }

    public function test_empty_fr_photo_placeholder_occurs_once_inside_cover_and_never_after_signatories(): void
    {
        $html = $this->actingAs($this->actor)->get(route('ib39.cdr.print', $this->record->cdrProcessing))->assertOk()->getContent();

        $this->assertSame(1, substr_count($html, 'class="fr-photo-placeholder">FR Photo</span>'));
        $this->assertSame(1, substr_count($html, 'data-cover-fr-photo'));
        $this->assertMatchesRegularExpression('/<section class="cover">.*data-cover-fr-photo.*<\/section>/s', $html);
        $this->assertStringNotContainsString('Former Rebel Photo', substr($html, strpos($html, '<section class="signatures">')));
    }

    public function test_print_escapes_content_marks_the_draft_and_renders_all_sections_in_official_order(): void
    {
        $cdr = $this->record->cdrProcessing;
        $this->actingAs($this->actor)->put(route('ib39.cdr.update', $cdr), ['content' => ['assessment' => '<script>alert(1)</script>']]);

        $expectedOrder = [
            'DRAFT — NOT FINAL', 'Personal Data', 'Physical Description', 'Parents/family', 'Brothers/Sisters',
            'Children', 'Relatives Working in Government', 'Relatives Working in UGM', 'II. Circumstances of Neutralization',
            'III. Background of Entry in the CTM', 'Party Member', 'NPA Member', 'Subversive Mass Activist',
            'Significant violent involvement', 'Significant non-violent involvement', 'IV. Order of Battle', 'Composition',
            'Disposition', 'Strength and Firearms', 'Training', 'Logistics', 'Strategy and Tactics', 'Combat Effectiveness',
            'Plans', 'NPA Personalities', 'Posting Areas', 'Mass Contacts', 'Supply Routes', 'NPA Active',
            'Other Significant Information', 'Chronology', 'Assessment', 'Recommendation',
        ];

        $preview = $this->actingAs($this->actor)->get(route('ib39.cdr.print', $cdr))->assertOk()
            ->assertSeeInOrder($expectedOrder)->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)->assertDontSee('<script>alert(1)</script>', false)
            ->assertSee('C O N F I D E N T I A L')->assertSee('39TH INFANTRY (SMASH’EM) BATTALION, 10ID, PA')->assertSee('Honor. Patriotism. Duty')
            ->assertSee('@page{size:A4', false)
            ->assertSee('Back to Custodial Debriefing Report Workspace')
            ->assertSee('Print')
            ->assertSee('Download')
            ->assertDontSee('name="content[assessment]"', false);
        $this->assertStringContainsString('no-store', $preview->headers->get('Cache-Control'));
        $this->actingAs($this->actor)->get(route('ib39.cdr.print', $cdr))->assertOk()
            ->assertSee('DRAFT — NOT FINAL')->assertSee('window.print()', false);
    }

    public function test_draft_download_generates_the_saved_official_cdr_as_a_pdf(): void
    {
        $cdr = $this->record->cdrProcessing;
        $this->actingAs($this->actor)->put(route('ib39.cdr.update', $cdr), [
            'content' => ['assessment' => 'Generated PDF assessment'],
        ])->assertRedirect();

        $download = $this->actingAs($this->actor)->get(route('ib39.cdr.download', $cdr))->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertHeader('X-Robots-Tag', 'noindex, nofollow, noarchive');

        $this->assertStringStartsWith('%PDF-', $download->getContent());
        $this->assertStringContainsString('attachment;', $download->headers->get('Content-Disposition'));
        foreach (['10thID.png', '39th.png', 'Footer1.png', 'atr.jpg'] as $logo) {
            [$width, $height] = getimagesize(public_path('assets/39th/'.$logo));
            $this->assertMatchesRegularExpression(
                '/\/Subtype\s*\/Image\s*\/Width\s+'.$width.'\s*\/Height\s+'.$height.'\b/',
                $download->getContent(),
                'Missing embedded logo '.$logo,
            );
        }
    }

    public function test_print_uses_proportional_official_logos_in_each_header_and_footer(): void
    {
        $cdr = $this->record->cdrProcessing;
        $this->actingAs($this->actor)->put(route('ib39.cdr.update', $cdr), [
            'content' => ['assessment' => str_repeat("Synthetic assessment text for page flow.\n", 60)],
        ])->assertRedirect();

        foreach (['ib39.cdr.print'] as $route) {
            $html = $this->get(route($route, $cdr))->assertOk()
                ->assertSeeInOrder([
                    'class="header-logo-left"', 'assets/39th/10thID.png', 'class="header-center"',
                    'class="header-logo-right"', 'assets/39th/39th.png', 'class="page-content"',
                    'class="footer-left"', 'assets/39th/Footer1.png', 'class="footer-center"',
                    'class="footer-right"', 'assets/39th/atr.jpg',
                ], false)
                ->assertSee('object-fit: contain;', false)
                ->assertSee('width: auto;', false)
                ->assertSee('height: auto;', false)
                ->assertSee('table-layout: fixed;', false)
                ->assertSee('break-inside: avoid;', false)
                ->assertSee('margin: 92pt 18mm 74pt;', false)
                ->assertSee('class="official-header cdr-print-header"', false)
                ->assertSee('class="official-footer cdr-print-footer"', false)
                ->assertDontSee('assets/uploadLogo/', false)
                ->assertDontSee('PGS_logo.jpg', false)
                ->assertDontSee('agila-round-mark', false)
                ->getContent();

            $pages = substr_count($html, '<main class="word-page">');
            $this->assertGreaterThan(1, $pages);
            foreach (['10thID.png', '39th.png', 'Footer1.png', 'atr.jpg'] as $logo) {
                $this->assertSame($pages + 1, substr_count($html, 'assets/39th/'.$logo));
            }
        }
    }

    public function test_new_cdr_docx_embeds_official_header_and_footer_logo_bytes_in_order(): void
    {
        $binary = app(CdrDraftDocxService::class)->buildDocxBinary($this->record->cdrProcessing, []);
        $file = tempnam(sys_get_temp_dir(), 'cdr_logos_');
        file_put_contents($file, $binary);
        $zip = new ZipArchive;

        try {
            $this->assertTrue($zip->open($file) === true);
            foreach (['header1' => ['10thID.png' => 29, '39th.png' => 36], 'footer1' => ['Footer1.png' => 116, 'atr.jpg' => 78]] as $part => $logos) {
                $xml = new DOMDocument;
                $xml->loadXML($zip->getFromName('word/'.$part.'.xml'));
                $rels = simplexml_load_string((string) $zip->getFromName('word/_rels/'.$part.'.xml.rels'));
                $targets = [];
                foreach ($rels->Relationship as $relationship) {
                    $targets[(string) $relationship['Id']] = (string) $relationship['Target'];
                }

                $vml = 'urn:schemas-microsoft-com:vml';
                $shapes = $xml->getElementsByTagNameNS($vml, 'shape');
                $this->assertCount(2, $shapes);
                foreach (array_keys($logos) as $index => $logo) {
                    $shape = $shapes->item($index);
                    $image = $shape->getElementsByTagNameNS($vml, 'imagedata')->item(0);
                    $id = $image->getAttributeNS('http://schemas.openxmlformats.org/officeDocument/2006/relationships', 'id');
                    $this->assertSame(1, preg_match('/\bwidth:([\d.]+)pt;\s*height:([\d.]+)pt;/', $shape->getAttribute('style'), $size));
                    $asset = public_path('assets/39th/'.$logo);
                    [$width, $height] = getimagesize($asset);
                    $this->assertSame(file_get_contents($asset), $zip->getFromName('word/'.ltrim($targets[$id], '/')));
                    $this->assertSame((float) $logos[$logo], (float) $size[1]);
                    $this->assertEqualsWithDelta($width / $height, (float) $size[1] / (float) $size[2], 0.01);
                }
            }
        } finally {
            $zip->close();
            unlink($file);
        }
    }

    public function test_photo_validation_rejects_disallowed_type_non_image_and_oversized_file(): void
    {
        Storage::fake('local');
        $cdr = $this->record->cdrProcessing;
        $route = route('ib39.cdr.photos.store', $cdr);

        $this->actingAs($this->actor)->post($route, ['photo_type' => 'other', 'photo' => $this->fakePng('valid.png')])->assertSessionHasErrors('photo_type');
        $this->actingAs($this->actor)->post($route, ['photo_type' => Ib39CdrPhotoType::FrPhoto->value, 'photo' => UploadedFile::fake()->create('fake.jpg', 10, 'image/jpeg')])->assertSessionHasErrors('photo');
        $this->actingAs($this->actor)->post($route, ['photo_type' => Ib39CdrPhotoType::FrPhoto->value, 'photo' => $this->fakePng('large.png', 5121)])->assertSessionHasErrors('photo');

        $this->assertDatabaseCount('ib39_cdr_photo_versions', 0);
    }

    public function test_only_fr_photo_accepts_valid_jpeg_and_png(): void
    {
        Storage::fake('local');
        $cdr = $this->record->cdrProcessing;
        $route = route('ib39.cdr.photos.store', $cdr);

        foreach (['whole_body_with_firearm', 'half_body_without_firearm'] as $oldType) {
            $this->actingAs($this->actor)->post($route, ['photo_type' => $oldType, 'photo' => $this->fakePng('old.png')])->assertSessionHasErrors('photo_type');
        }
        $this->actingAs($this->actor)->post($route, ['photo_type' => 'fr_photo', 'photo' => $this->fakeJpeg('valid.jpg')])->assertRedirect();
        $this->actingAs($this->actor)->post($route, ['photo_type' => 'fr_photo', 'photo' => $this->fakePng('valid.png')])->assertRedirect();

        $this->assertDatabaseCount('ib39_cdr_photos', 1);
        $this->assertDatabaseCount('ib39_cdr_photo_versions', 2);
    }

    public function test_private_photo_replacement_preserves_randomized_versions_and_authorized_no_store_preview(): void
    {
        Storage::fake('local');
        $cdr = $this->record->cdrProcessing;
        $route = route('ib39.cdr.photos.store', $cdr);
        $type = Ib39CdrPhotoType::FrPhoto->value;

        $this->actingAs($this->actor)->post($route, ['photo_type' => $type, 'photo' => $this->fakePng('first-personal-name.png')])->assertRedirect();
        $this->actingAs($this->actor)->post($route, ['photo_type' => $type, 'photo' => $this->fakePng('second-personal-name.png')])->assertRedirect();

        $versions = Ib39CdrPhotoVersion::query()->orderBy('version_number')->get();
        $this->assertCount(2, $versions);
        $this->assertSame([1, 2], $versions->pluck('version_number')->all());
        foreach ($versions as $version) {
            Storage::disk('local')->assertExists($version->storage_path);
            $this->assertStringStartsWith("ib39/cdr/{$cdr->id}/photos/{$type}/", $version->storage_path);
            $this->assertStringNotContainsString('personal-name', $version->storage_path);
        }
        $this->assertSame($versions->last()->id, $cdr->photos()->firstOrFail()->current_photo_version_id);

        $response = $this->actingAs($this->actor)->get(route('ib39.cdr.photos.show', $versions->last()));
        $response->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
        $this->assertStringContainsString('private', $response->headers->get('Cache-Control'));
        $this->assertStringContainsString('no-store', $response->headers->get('Cache-Control'));
        $this->actingAs(User::factory()->role('lgu')->create())->get(route('ib39.cdr.photos.show', $versions->last()))->assertForbidden();

        $editor = $this->actingAs($this->actor)->get(route('ib39.cdr.edit', $cdr))->assertOk();
        $editor->assertDontSee($versions->last()->storage_path, false)
            ->assertSee(route('ib39.cdr.photos.show', $versions->last()))
            ->assertSee('Choose Replacement Image')
            ->assertSee('persistSelectedPhoto(this)', false)
            ->assertDontSee('Save FR Photo')
            ->assertDontSee('Replace FR Photo');
        $preview = $this->actingAs($this->actor)->get(route('ib39.cdr.print', $cdr))->assertOk()
            ->assertDontSee('Whole-body with firearm')
            ->assertDontSee('Half-body without firearm')
            ->assertDontSee('Firearm photograph');
        $this->assertSame(1, substr_count($preview->getContent(), route('ib39.cdr.photos.show', $versions->last())));
        $this->assertMatchesRegularExpression('/<section class="cover">.*'.preg_quote(route('ib39.cdr.photos.show', $versions->last()), '/').'.*<\/section>/s', $preview->getContent());
        $this->assertStringNotContainsString('Former Rebel Photo', substr($preview->getContent(), strpos($preview->getContent(), '<section class="signatures">')));
        $persistedPhoto = Storage::disk('local')->get($versions->last()->storage_path);
        $this->mock(OfficialDocumentPdf::class, function ($mock) use ($persistedPhoto): void {
            $mock->shouldReceive('render')->once()->withArgs(function (string $html) use ($persistedPhoto): bool {
                return str_contains($html, 'DRAFT')
                    && str_contains($html, 'data:image/png;base64,'.base64_encode($persistedPhoto));
            })->andReturn('%PDF-1.4 generated CDR draft');
        });
        $download = $this->actingAs($this->actor)->get(route('ib39.cdr.download', $cdr))->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-1.4', $download->getContent());

        $this->assertSame(Ib39CdrStatus::Ongoing, $cdr->fresh()->status);
        $this->assertDatabaseCount('ib39_cdr_final_documents', 0);
    }

    public function test_photo_upload_returns_json_for_ajax_requests(): void
    {
        Storage::fake('local');
        $cdr = $this->record->cdrProcessing;
        $route = route('ib39.cdr.photos.store', $cdr);

        $response = $this->actingAs($this->actor)->postJson($route, [
            'photo_type' => Ib39CdrPhotoType::FrPhoto->value,
            'photo' => $this->fakePng('ajax-photo.png'),
        ]);

        $version = Ib39CdrPhotoVersion::query()->latest('id')->firstOrFail();

        $response->assertOk()
            ->assertJson([
                'message' => 'Custodial Debriefing Report photograph saved.',
                'preview_url' => route('ib39.cdr.photos.show', $version),
                'version_id' => $version->id,
            ]);

        $this->actingAs($this->actor)->postJson($route, [
            'photo_type' => Ib39CdrPhotoType::FrPhoto->value,
            'photo' => $this->fakePng('too-large.png', 5121),
        ])->assertUnprocessable()->assertJsonValidationErrors('photo');
    }

    public function test_replacing_fr_photo_updates_existing_custom_edited_onlyoffice_docx(): void
    {
        Storage::fake('local');
        $cdr = $this->record->cdrProcessing;
        $route = route('ib39.cdr.photos.store', $cdr);

        $this->actingAs($this->actor)->post($route, [
            'photo_type' => Ib39CdrPhotoType::FrPhoto->value,
            'photo' => $this->fakePng('initial.png'),
        ])->assertRedirect();

        $initialVersion = Ib39CdrPhotoVersion::query()->latest('id')->firstOrFail();
        $docxService = app(\App\Services\CdrDraftDocxService::class);
        $onlyOfficeDrafts = app(\App\Services\OnlyOfficeDraftService::class);

        $initialBinary = $docxService->buildDocxBinary($cdr, ['subject_name' => 'Test Subject'], $initialVersion);
        $onlyOfficeDrafts->saveEditedBinary('ib39-cdr', $cdr->id, $initialBinary);
        $metaBefore = $onlyOfficeDrafts->readMeta('ib39-cdr', $cdr->id);
        $this->assertTrue((bool) ($metaBefore['custom_edited'] ?? false));

        $replacementFile = $this->fakeJpeg('replacement.jpg');
        $replacementBytes = file_get_contents($replacementFile->getRealPath());

        $this->actingAs($this->actor)->postJson($route, [
            'photo_type' => Ib39CdrPhotoType::FrPhoto->value,
            'photo' => $replacementFile,
        ])->assertOk();

        $newVersion = Ib39CdrPhotoVersion::query()->latest('id')->firstOrFail();
        $metaAfter = $onlyOfficeDrafts->readMeta('ib39-cdr', $cdr->id);

        $this->assertSame($newVersion->id, $metaAfter['photo_version_id'] ?? null);
        $this->assertTrue((bool) ($metaAfter['custom_edited'] ?? false));
        $this->assertGreaterThan($metaBefore['docx_version'], $metaAfter['docx_version']);

        $updatedBinary = Storage::disk('local')->get($onlyOfficeDrafts->storagePath('ib39-cdr', $cdr->id));
        $tmpZip = tempnam(sys_get_temp_dir(), 'cdr_test_docx_');
        file_put_contents($tmpZip, $updatedBinary);
        $zip = new \ZipArchive();
        $this->assertTrue($zip->open($tmpZip) === true);
        $relsXml = (string) $zip->getFromName('word/_rels/document.xml.rels');
        preg_match('/Type="http:\/\/schemas\.openxmlformats\.org\/officeDocument\/2006\/relationships\/image"\s+Target="([^"]+)"/', $relsXml, $matches);
        $this->assertNotEmpty($matches[1] ?? null);
        $embeddedBytes = $zip->getFromName('word/'.ltrim($matches[1], '/'));
        $zip->close();
        @unlink($tmpZip);

        $this->assertSame($replacementBytes, $embeddedBytes);
    }

    public function test_workspace_link_is_on_profile_and_stage_four_does_not_create_external_workflows(): void
    {
        $cdr = $this->record->cdrProcessing;
        $tables = ['fr_government_assistances'];
        $counts = collect($tables)->mapWithKeys(fn (string $table) => [$table => DB::table($table)->count()]);

        $this->actingAs($this->actor)->get(route('ib39.fr-profiles.show', $this->record))->assertOk()->assertSee(route('ib39.cdr.show', $cdr));
        $this->actingAs($this->actor)->put(route('ib39.cdr.update', $cdr), ['content' => ['recommendation' => 'Synthetic recommendation']]);

        foreach ($counts as $table => $count) {
            $this->assertSame($count, DB::table($table)->count());
        }
        $this->assertSame(0, Ib39CdrFinalDocument::query()->count());
    }

    private function fakePng(string $name, ?int $kilobytes = null): UploadedFile
    {
        $content = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mNk+A8AAQUBAScY42YAAAAASUVORK5CYII=', true);

        if ($kilobytes !== null) {
            $content .= str_repeat("\0", ($kilobytes * 1024) - strlen($content));
        }

        return UploadedFile::fake()->createWithContent($name, $content);
    }

    private function fakeJpeg(string $name): UploadedFile
    {
        $content = base64_decode('/9j/4AAQSkZJRgABAQAAAQABAAD/2wBDAP//////////////////////////////////////////////////////////////////////////////////////2wBDAf//////////////////////////////////////////////////////////////////////////////////////wAARCAABAAEDASIAAhEBAxEB/8QAFQABAQAAAAAAAAAAAAAAAAAAAAX/xAAUEAEAAAAAAAAAAAAAAAAAAAAA/9oADAMBAAIQAxAAAAF//8QAFBABAAAAAAAAAAAAAAAAAAAAAP/aAAgBAQABBQJ//8QAFBEBAAAAAAAAAAAAAAAAAAAAAP/aAAgBAwEBPwF//8QAFBEBAAAAAAAAAAAAAAAAAAAAAP/aAAgBAgEBPwF//8QAFBABAAAAAAAAAAAAAAAAAAAAAP/aAAgBAQAGPwJ//8QAFBABAAAAAAAAAAAAAAAAAAAAAP/aAAgBAQABPyF//9oADAMBAAIAAwAAABD/xAAUEQEAAAAAAAAAAAAAAAAAAAAA/9oACAEDAQE/EH//xAAUEQEAAAAAAAAAAAAAAAAAAAAA/9oACAECAQE/EH//xAAUEAEAAAAAAAAAAAAAAAAAAAAA/9oACAEBAAE/EH//2Q==', true);

        return UploadedFile::fake()->createWithContent($name, $content);
    }
}
