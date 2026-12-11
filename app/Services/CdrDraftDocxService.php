<?php

namespace App\Services;

use App\Models\Ib39CdrPhotoVersion;
use App\Models\Ib39CdrProcessing;
use Carbon\Carbon;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpWord\Element\Cell;
use PhpOffice\PhpWord\Element\Section;
use PhpOffice\PhpWord\Element\Table;
use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\PhpWord;
use PhpOffice\PhpWord\Settings;
use PhpOffice\PhpWord\Shared\Converter;
use PhpOffice\PhpWord\SimpleType\Jc;
use PhpOffice\PhpWord\SimpleType\JcTable;
use RuntimeException;
use ZipArchive;

class CdrDraftDocxService
{
    /** @var array<string, mixed> */
    private array $fontRegular = ['name' => 'Arial', 'size' => 10, 'color' => '000000'];

    /** @var array<string, mixed> */
    private array $fontBold = ['name' => 'Arial', 'size' => 10, 'bold' => true, 'color' => '000000'];

    /** @var array<string, mixed> */
    private array $fontSection = ['name' => 'Arial', 'size' => 10.5, 'bold' => true, 'color' => '000000'];

    /** @var array<string, mixed> */
    private array $fontTable = ['name' => 'Arial', 'size' => 9.5, 'color' => '000000'];

    /** @var array<string, mixed> */
    private array $fontTableBold = ['name' => 'Arial', 'size' => 9.5, 'bold' => true, 'color' => '000000'];

    /**
     * Build a strict-format 39IB Custodial Debriefing Report (.docx) natively
     * with repeating Word headers/footers, unit emblem, FR photo, and exact
     * official tables and section structure.
     *
     * @param  array<string, mixed>  $content
     */
    public function buildDocxBinary(
        Ib39CdrProcessing $cdr,
        array $content,
        ?Ib39CdrPhotoVersion $photoVersion = null,
    ): string {
        $phpWord = new PhpWord();
        $phpWord->setDefaultFontName('Arial');
        $phpWord->setDefaultFontSize(10);

        $section = $phpWord->addSection([
            'pageSizeW' => Converter::cmToTwip(21.0),
            'pageSizeH' => Converter::cmToTwip(29.7),
            'marginTop' => Converter::cmToTwip(2.2),
            'marginBottom' => Converter::cmToTwip(2.2),
            'marginLeft' => Converter::cmToTwip(2.0),
            'marginRight' => Converter::cmToTwip(2.0),
            'headerHeight' => Converter::cmToTwip(0.8),
            'footerHeight' => Converter::pointToTwip(17),
        ]);

        $this->addOfficialHeader($section);
        $this->addOfficialFooter($section);

        $reportDate = $this->formatDate($content['report_date'] ?? null);
        $displayDate = $reportDate === '' ? '' : '('.$reportDate.')';
        $cdrReference = $this->cleanText($content['cdr_reference'] ?? '');
        $subjectName = array_key_exists('subject_name', $content)
            ? $this->cleanText($content['subject_name'])
            : (string) ($cdr->surfacedFormerRebel?->display_name ?? '');

        // Official Headquarters & Title
        $section->addText('H E A D Q U A R T E R S', ['name' => 'Arial', 'size' => 10.5, 'bold' => true], [
            'alignment' => Jc::CENTER,
            'spaceAfter' => 0,
        ]);
        $section->addText('39TH INFANTRY (SMASH’EM) BATTALION, 10ID, PA', ['name' => 'Arial', 'size' => 10.5, 'bold' => true], [
            'alignment' => Jc::CENTER,
            'spaceAfter' => 0,
        ]);
        $section->addText('Brgy Poblacion, Makilala, Cotabato', ['name' => 'Arial', 'size' => 10], [
            'alignment' => Jc::CENTER,
            'spaceAfter' => Converter::pointToTwip(8),
        ]);

        $section->addText('CUSTODIAL DEBRIEFING REPORT (CDR)', ['name' => 'Arial', 'size' => 11.5, 'bold' => true], [
            'alignment' => Jc::CENTER,
            'spaceAfter' => 0,
        ]);
        $section->addText($displayDate, ['name' => 'Arial', 'size' => 10.5], [
            'alignment' => Jc::CENTER,
            'spaceAfter' => Converter::pointToTwip(8),
        ]);

        // FR Photo Frame
        $tempPhotoPath = $this->addPhotoBox($section, $photoVersion);

        // Control Reference & Date Row
        $refTable = $section->addTable([
            'width' => 100 * 50,
            'unit' => 'pct',
            'borderSize' => 0,
            'borderColor' => 'FFFFFF',
            'cellMarginTop' => 40,
            'cellMarginBottom' => 40,
            'cellMarginLeft' => 0,
            'cellMarginRight' => 0,
        ]);
        $refTable->addRow();
        $refTable->addCell(Converter::cmToTwip(8.5))
            ->addText($cdrReference === '' ? '39IB/C' : $cdrReference, $this->fontBold, ['spaceAfter' => 0]);
        $refTable->addCell(Converter::cmToTwip(8.5))
            ->addText($displayDate, $this->fontBold, ['alignment' => Jc::RIGHT, 'spaceAfter' => 0]);

        // PERSONAL DATA + PHYSICAL DESCRIPTION Table
        $section->addText('PERSONAL DATA', $this->fontSection, [
            'spaceBefore' => Converter::pointToTwip(6),
            'spaceAfter' => Converter::pointToTwip(3),
        ]);

        $dob = $this->formatDate($content['date_of_birth'] ?? null);
        $pob = $this->cleanText($content['place_of_birth'] ?? '');
        $dobPob = collect([$dob, $pob])->filter(fn ($v) => $v !== '')->join(' / ');

        $personalTable = $this->createBorderedTable($section);
        $labelW = Converter::cmToTwip(6.2);
        $valueW = Converter::cmToTwip(10.8);

        $personalRows = [
            ['Name:', $subjectName],
            ['Alias', $this->cleanText($content['alias'] ?? '')],
            ['Gender:', $this->cleanText($content['gender'] ?? '')],
            ['Individual Affiliation', $this->cleanText($content['individual_affiliation'] ?? '')],
            ['Position Held', $this->cleanText($content['position_held'] ?? '')],
            ['Classification', $this->cleanText($content['classification'] ?? '')],
            ['Last Contact w/ the group', $this->cleanText($content['last_contact'] ?? '')],
            ['Duration/ Stay with the group', $this->cleanText($content['duration_with_group'] ?? '')],
            ['Document taken from the subject', $this->cleanText($content['documents_taken'] ?? '')],
            ['Occupation before joining the group', $this->cleanText($content['occupation_before_joining'] ?? '')],
            ['Reason for surrender', $this->cleanText($content['reason_for_surrender'] ?? '')],
            ['DOB/POB', $dobPob],
            ['Age of entry in the group', $this->cleanText($content['age_at_entry'] ?? '')],
            ['Present address', $this->cleanText($content['present_address'] ?? '')],
            ['Permanent address', $this->cleanText($content['permanent_address'] ?? '')],
            ['Civil Status', $this->cleanText($content['civil_status'] ?? '')],
            ['Ethnic group', $this->cleanText($content['ethnic_group'] ?? '')],
            ['Religion', $this->cleanText($content['religion'] ?? '')],
            ['Educational Attainment', $this->cleanText($content['educational_attainment'] ?? '')],
        ];
        foreach ($personalRows as [$label, $value]) {
            $this->addKeyValueRow($personalTable, $labelW, $valueW, $label, $value);
        }

        // Merged PHYSICAL DESCRIPTION sub-header inside the same table
        $personalTable->addRow();
        $personalTable->addCell($labelW + $valueW, [
            'gridSpan' => 2,
            'bgColor' => 'F2F2F2',
            'valign' => 'center',
        ])->addText('PHYSICAL DESCRIPTION', $this->fontTableBold, ['spaceAfter' => 0]);

        $physicalRows = [
            ['Height', $this->cleanText($content['height'] ?? '')],
            ['Weight', $this->cleanText($content['weight'] ?? '')],
            ['Built', $this->cleanText($content['build'] ?? '')],
            ['Complexion', $this->cleanText($content['complexion'] ?? '')],
            ['Color of eyes', $this->cleanText($content['eye_color'] ?? '')],
            ['Color of hair', $this->cleanText($content['hair_color'] ?? '')],
            ['Identification mark/s', $this->cleanText($content['identification_marks'] ?? '')],
        ];
        foreach ($physicalRows as [$label, $value]) {
            $this->addKeyValueRow($personalTable, $labelW, $valueW, '    '.$label, $value);
        }

        $section->addTextBreak(1);

        // PARENTS
        $parentsRows = $this->arrayRows($content['parents_family'] ?? []);
        if ($parentsRows === []) {
            $parentsRows = [
                ['relation' => 'Father', 'name' => '', 'address' => ''],
                ['relation' => 'Mother', 'name' => '', 'address' => ''],
                ['relation' => 'Husband/Wife', 'name' => '', 'address' => ''],
            ];
        }
        $this->addTitledTable(
            $section,
            'PARENTS',
            ['RELATION', 'NAME', 'ADDRESS'],
            [Converter::cmToTwip(3.6), Converter::cmToTwip(6.2), Converter::cmToTwip(7.2)],
            array_map(fn (array $row): array => [
                $this->cleanText($row['relation'] ?? ''),
                $this->cleanText($row['name'] ?? ''),
                $this->cleanText($row['address'] ?? ''),
            ], $parentsRows),
        );

        // BROTHERS/ SISTERS
        $siblingsRows = $this->arrayRows($content['siblings'] ?? []);
        $siblingsMapped = [];
        $count = max(4, count($siblingsRows));
        for ($i = 0; $i < $count; $i++) {
            $row = $siblingsRows[$i] ?? [];
            $siblingsMapped[] = [
                ($i + 1).'.',
                $this->cleanText($row['name'] ?? ''),
                $this->cleanText($row['address'] ?? ''),
            ];
        }
        $this->addTitledTable(
            $section,
            'BROTHERS/ SISTERS',
            ['NR', 'NAME', 'ADDRESS'],
            [Converter::cmToTwip(1.8), Converter::cmToTwip(7.2), Converter::cmToTwip(8.0)],
            $siblingsMapped,
        );

        // CHILDRENS
        $childrenRows = $this->arrayRows($content['children'] ?? []);
        $childrenMapped = [];
        $childCount = max(1, count($childrenRows));
        for ($i = 0; $i < $childCount; $i++) {
            $row = $childrenRows[$i] ?? [];
            $childrenMapped[] = [
                ($i + 1).'.',
                $this->cleanText($row['name'] ?? ''),
                $this->cleanText($row['address'] ?? ''),
            ];
        }
        $this->addTitledTable(
            $section,
            'CHILDRENS',
            ['NR', 'NAME', 'ADDRESS'],
            [Converter::cmToTwip(1.8), Converter::cmToTwip(7.2), Converter::cmToTwip(8.0)],
            $childrenMapped,
        );

        // RELATIVES WORKING IN THE GOVERNMENT
        $govRows = $this->arrayRows($content['government_relatives'] ?? []);
        $this->addTitledTable(
            $section,
            'RELATIVES WORKING IN THE GOVERNMENT',
            ['NAME', 'JOB DESCRIPTION', 'ADDRESS'],
            [Converter::cmToTwip(5.5), Converter::cmToTwip(5.5), Converter::cmToTwip(6.0)],
            $govRows === []
                ? [['', '', '']]
                : array_map(fn (array $row): array => [
                    $this->cleanText($row['name'] ?? ''),
                    $this->cleanText($row['job_description'] ?? ''),
                    $this->cleanText($row['address'] ?? ''),
                ], $govRows),
        );

        // RELATIVES WORKING IN THE UGM
        $ugmRows = $this->arrayRows($content['ugm_relatives'] ?? []);
        $this->addTitledTable(
            $section,
            'RELATIVES WORKING IN THE UGM',
            ['NAME', 'JOB DESCRIPTION', 'ADDRESS'],
            [Converter::cmToTwip(5.5), Converter::cmToTwip(5.5), Converter::cmToTwip(6.0)],
            $ugmRows === []
                ? [['', '', ''], ['', '', '']]
                : array_map(fn (array $row): array => [
                    $this->cleanText($row['name'] ?? ''),
                    $this->cleanText($row['job_description'] ?? ''),
                    $this->cleanText($row['address'] ?? ''),
                ], $ugmRows),
        );

        // CIRCUMSTANCES OF NEUTRALIZATION
        $this->addSectionHeading($section, 'CIRCUMSTANCES OF NEUTRALIZATION');
        $this->addLabeledParagraph($section, 'Status of Classification: ', $this->cleanText($content['neutralization_classification'] ?? ''));
        $this->addLabeledParagraph($section, 'Details of Arrest: ', $this->cleanText($content['arrest_details'] ?? ''));
        $this->addLabeledParagraph($section, 'Reason for leaving the group: ', $this->cleanText($content['reason_for_leaving'] ?? ''));

        // BACKGROUND OF ENTRY IN THE CTM
        $this->addSectionHeading($section, 'BACKGROUND OF ENTRY IN THE CTM');
        $this->addLabeledParagraph($section, 'Recruiter/s: ', $this->cleanText($content['recruiters'] ?? ''));
        $this->addLabeledParagraph($section, 'Date of Recruitment: ', $this->cleanText($content['recruitment_date'] ?? ''));
        $this->addLabeledParagraph($section, 'Place of Recruitment: ', $this->cleanText($content['recruitment_place'] ?? ''));
        $this->addLabeledParagraph($section, 'Propaganda Used: ', $this->cleanText($content['propaganda_used'] ?? ''));
        $this->addLabeledParagraph($section, 'Reason for joining the group: ', $this->cleanText($content['reason_for_joining'] ?? ''));
        $this->addLabeledParagraph($section, 'Latest position in the organization: ', $this->cleanText($content['latest_position'] ?? ''));
        $this->addLabeledParagraph($section, 'Circumstances of his/her series promotion: ', $this->cleanText($content['promotion_circumstances'] ?? ''));
        $this->addLabeledParagraph($section, 'Circumstances of his/her demotion or disciplinary action: ', $this->cleanText($content['disciplinary_circumstances'] ?? ''));
        $this->addLabeledParagraph($section, 'Individual affiliation in the organization: ', $this->cleanText($content['organization_affiliation'] ?? ''));

        $this->addCourseSection($section, 'Party member? What are course undergone?', $content, 'party_member_status', 'party_member_courses');
        $this->addCourseSection($section, 'NPA member? What are the course undergone?', $content, 'npa_member_status', 'npa_member_courses');
        $this->addCourseSection($section, 'Subversive Mass Activist? What are the course undergone?', $content, 'mass_activist_status', 'mass_activist_courses');

        $section->addText(
            'Significant Involvement/ activities/ achievements of the subject in the CT organization (Knowledge on the matter could be used to formulate appropriate affidavit in filling a case against individuals).',
            $this->fontRegular,
            ['spaceBefore' => Converter::pointToTwip(6), 'spaceAfter' => Converter::pointToTwip(4)],
        );

        $this->addActivitySection($section, '-Involvement in violent activities:', $content, 'violent_activities_status', 'violent_activities');
        $this->addActivitySection($section, '-Involvement in non-violent activities:', $content, 'non_violent_activities_status', 'non_violent_activities');

        // ORDER OF BATTLE (OB) FACTOR
        $this->addSectionHeading($section, 'ORDER OF BATTLE (OB) FACTOR');
        $this->addNarrativeBlock($section, 'Composition:', $this->cleanText($content['composition'] ?? ''));
        $this->addNarrativeBlock($section, 'Disposition:', $this->cleanText($content['disposition'] ?? ''));

        $section->addText('Strength and Firearms:', $this->fontBold, [
            'spaceBefore' => Converter::pointToTwip(4),
            'spaceAfter' => Converter::pointToTwip(2),
        ]);
        $this->addLabeledParagraph($section, '*Manpower- ', $this->cleanText($content['manpower'] ?? ''));
        $this->addLabeledParagraph($section, '*Firepower- ', $this->cleanText($content['firepower'] ?? ''));

        $this->addNarrativeBlock($section, 'Training:', $this->cleanText($content['training'] ?? ''));
        $this->addNarrativeBlock($section, 'Logistics:', $this->cleanText($content['logistics'] ?? ''));
        $this->addNarrativeBlock($section, 'Strategy and Tactics:', $this->cleanText($content['strategy_tactics'] ?? ''));
        $this->addNarrativeBlock($section, 'Combat Effectiveness:', $this->cleanText($content['combat_effectiveness'] ?? ''));
        $this->addNarrativeBlock($section, 'Plans:', $this->cleanText($content['plans'] ?? ''));

        // NPA Personalities known by the subject (grouped by Team/Platoon)
        $this->addPersonalitiesTable($section, $this->arrayRows($content['personalities'] ?? []));

        // Posting Area
        $postingRows = $this->arrayRows($content['posting_areas'] ?? []);
        $this->addSubheadedTable(
            $section,
            'Posting Area:',
            ['Name of Place', 'Description'],
            [Converter::cmToTwip(6.5), Converter::cmToTwip(10.5)],
            $postingRows === []
                ? [['', ''], ['', ''], ['', '']]
                : array_map(fn (array $r): array => [$this->cleanText($r['place'] ?? ''), $this->cleanText($r['description'] ?? '')], $postingRows),
        );

        // Mass Contact
        $massRows = $this->arrayRows($content['mass_contacts'] ?? []);
        $this->addSubheadedTable(
            $section,
            'Mass Contact:',
            ['Name', 'Address', 'Status', 'Remarks'],
            [Converter::cmToTwip(4.2), Converter::cmToTwip(5.0), Converter::cmToTwip(3.3), Converter::cmToTwip(4.5)],
            $massRows === []
                ? [['', '', '', ''], ['', '', '', '']]
                : array_map(fn (array $r): array => [
                    $this->cleanText($r['name'] ?? ''),
                    $this->cleanText($r['address'] ?? ''),
                    $this->cleanText($r['status'] ?? ''),
                    $this->cleanText($r['remarks'] ?? ''),
                ], $massRows),
        );

        // Supply Routes
        $supplyRows = $this->arrayRows($content['supply_routes'] ?? []);
        $this->addSubheadedTable(
            $section,
            'Supply Routes:',
            ['Address', 'Area Description'],
            [Converter::cmToTwip(6.5), Converter::cmToTwip(10.5)],
            $supplyRows === []
                ? [['', ''], ['', ''], ['', '']]
                : array_map(fn (array $r): array => [$this->cleanText($r['address'] ?? ''), $this->cleanText($r['area_description'] ?? '')], $supplyRows),
        );

        // NPA Active
        $activeRows = $this->arrayRows($content['npa_active'] ?? []);
        $this->addSubheadedTable(
            $section,
            'NPA Active:',
            ['Full Name', 'Address'],
            [Converter::cmToTwip(7.0), Converter::cmToTwip(10.0)],
            $activeRows === []
                ? [['', ''], ['', '']]
                : array_map(fn (array $r): array => [$this->cleanText($r['full_name'] ?? ''), $this->cleanText($r['address'] ?? '')], $activeRows),
        );

        // Other Significant Information
        $this->addSectionHeading($section, 'Other Significant Information');
        $this->addLabeledParagraph(
            $section,
            'Significant information/changes, plans and programs: ',
            $this->applicabilityText($content['significant_information_status'] ?? null, $this->cleanText($content['significant_information'] ?? '')),
        );
        $this->addLabeledParagraph(
            $section,
            'Information related to white area: ',
            $this->applicabilityText($content['white_area_status'] ?? null, $this->cleanText($content['white_area_information'] ?? '')),
        );
        $this->addLabeledParagraph(
            $section,
            'Projected operation of the enemy: ',
            $this->applicabilityText($content['projected_enemy_status'] ?? null, $this->cleanText($content['projected_enemy_operations'] ?? '')),
        );

        // Chronology (with END footer row)
        $chronologyStatus = $content['chronology_status'] ?? null;
        $section->addText('Chronology:'.($chronologyStatus === 'yes' ? ' Yes' : ''), $this->fontBold, [
            'spaceBefore' => Converter::pointToTwip(6),
            'spaceAfter' => Converter::pointToTwip(3),
        ]);
        if ($chronologyStatus === 'na') {
            $section->addText('N/A', $this->fontBold, ['spaceAfter' => Converter::pointToTwip(6)]);
        } else {
            $chronRows = $this->arrayRows($content['chronology'] ?? []);
            $chronTable = $this->createBorderedTable($section);
            $cWidths = [Converter::cmToTwip(3.5), Converter::cmToTwip(8.5), Converter::cmToTwip(5.0)];
            $this->addHeaderRow($chronTable, ['Date', 'Activity', 'Remarks'], $cWidths);
            $rowsToWrite = $chronRows === [] ? array_fill(0, 6, ['date_period' => '', 'activity' => '', 'remarks' => '']) : $chronRows;
            foreach ($rowsToWrite as $r) {
                $this->addDataRow($chronTable, [
                    $this->cleanText($r['date_period'] ?? ''),
                    $this->cleanText($r['activity'] ?? ''),
                    $this->cleanText($r['remarks'] ?? ''),
                ], $cWidths);
            }
            $chronTable->addRow();
            $chronTable->addCell(array_sum($cWidths), ['gridSpan' => 3, 'valign' => 'center'])
                ->addText('END', $this->fontTableBold, ['alignment' => Jc::CENTER, 'spaceAfter' => 0]);
        }

        // ASSESSMENT & RECOMMENDATION
        $this->addSectionHeading($section, 'ASSESSMENT:');
        $this->addIndentedMultiline($section, $this->cleanText($content['assessment'] ?? ''));

        $this->addSectionHeading($section, 'RECOMMENDATION:');
        $this->addIndentedMultiline($section, $this->cleanText($content['recommendation'] ?? ''));

        // SIGNATORIES
        $section->addTextBreak(2);
        $sigTable = $section->addTable([
            'width' => 100 * 50,
            'unit' => 'pct',
            'alignment' => JcTable::CENTER,
            'borderSize' => 0,
            'borderColor' => 'FFFFFF',
            'cellMarginTop' => 40,
            'cellMarginBottom' => 40,
        ]);
        $sigTable->addRow();

        $debriefer = $this->cleanText($content['debriefer_name'] ?? '');
        $approving = $this->cleanText($content['approving_officer_name'] ?? '');

        $leftSig = $sigTable->addCell(Converter::cmToTwip(8.5));
        $leftSig->addText($debriefer === '' ? '____________________________' : mb_strtoupper($debriefer), ['name' => 'Arial', 'size' => 10, 'bold' => true, 'underline' => 'single'], [
            'alignment' => Jc::CENTER,
            'spaceAfter' => 0,
        ]);
        $leftSig->addText('Debriefer', $this->fontRegular, ['alignment' => Jc::CENTER, 'spaceAfter' => 0]);

        $rightSig = $sigTable->addCell(Converter::cmToTwip(8.5));
        $rightSig->addText($approving === '' ? '____________________________' : mb_strtoupper($approving), ['name' => 'Arial', 'size' => 10, 'bold' => true, 'underline' => 'single'], [
            'alignment' => Jc::CENTER,
            'spaceAfter' => 0,
        ]);
        $rightSig->addText('Commanding Officer', $this->fontRegular, ['alignment' => Jc::CENTER, 'spaceAfter' => 0]);

        $tmpFile = tempnam(sys_get_temp_dir(), 'cdr_docx_');
        if ($tmpFile === false) {
            if ($tempPhotoPath !== null) {
                @unlink($tempPhotoPath);
            }
            throw new RuntimeException('Unable to allocate temporary file for CDR .docx generation.');
        }

        $wasEscaping = Settings::isOutputEscapingEnabled();
        Settings::setOutputEscapingEnabled(true);
        try {
            $writer = IOFactory::createWriter($phpWord, 'Word2007');
            $writer->save($tmpFile);
            $binary = file_get_contents($tmpFile);
            if ($binary === false || $binary === '') {
                throw new RuntimeException('Generated CDR .docx file was empty.');
            }

            return $binary;
        } finally {
            Settings::setOutputEscapingEnabled($wasEscaping);
            @unlink($tmpFile);
            if ($tempPhotoPath !== null) {
                @unlink($tempPhotoPath);
            }
        }
    }

    private function addOfficialHeader(Section $section): void
    {
        $header = $section->addHeader();
        $table = $header->addTable([
            'width' => 100 * 50,
            'unit' => 'pct',
            'layout' => 'fixed',
            'borderSize' => 0,
            'borderColor' => 'FFFFFF',
            'cellMarginTop' => 20,
            'cellMarginBottom' => 20,
            'cellMarginLeft' => 0,
            'cellMarginRight' => 0,
        ]);
        $borderBottom = ['borderBottomSize' => 12, 'borderBottomColor' => '000000', 'valign' => 'center'];

        $table->addRow();
        $leftCell = $table->addCell(Converter::cmToTwip(2.2), $borderBottom);
        $this->addOfficialLogo($leftCell, '10thID.png', 29, Jc::LEFT);

        $centerCell = $table->addCell(Converter::cmToTwip(12.6), $borderBottom);
        $centerCell->addText('C O N F I D E N T I A L', [
            'name' => 'Arial Black',
            'size' => 13,
            'bold' => true,
            'color' => '5B9BD5',
        ], ['alignment' => Jc::CENTER, 'spaceAfter' => 0]);
        $centerCell->addText('ARMY 2040: WORLD-CLASS, MULTI-MISSION READY, CROSS DOMAIN CAPABLE.', [
            'name' => 'Arial',
            'size' => 7.5,
            'bold' => true,
            'italic' => true,
            'color' => '595959',
        ], ['alignment' => Jc::CENTER, 'spaceAfter' => 0]);

        $rightCell = $table->addCell(Converter::cmToTwip(2.2), $borderBottom);
        $this->addOfficialLogo($rightCell, '39th.png', 36, Jc::RIGHT);
    }

    private function addOfficialFooter(Section $section): void
    {
        $footer = $section->addFooter();
        $table = $footer->addTable([
            'width' => 100 * 50,
            'unit' => 'pct',
            'layout' => 'fixed',
            'borderSize' => 0,
            'borderColor' => 'FFFFFF',
            'cellMarginTop' => 20,
            'cellMarginBottom' => 0,
            'cellMarginLeft' => 0,
            'cellMarginRight' => 0,
        ]);
        $borderTop = ['borderTopSize' => 12, 'borderTopColor' => '000000', 'valign' => 'center'];

        $table->addRow();
        $leftCell = $table->addCell(Converter::cmToTwip(4.2), $borderTop);
        $this->addOfficialLogo($leftCell, 'Footer1.png', 116, Jc::LEFT);

        $centerCell = $table->addCell(Converter::cmToTwip(8.6), $borderTop);
        $centerCell->addText('C O N F I D E N T I A L', [
            'name' => 'Arial Black',
            'size' => 13,
            'bold' => true,
            'color' => '5B9BD5',
        ], ['alignment' => Jc::CENTER, 'spaceAfter' => 0]);
        $centerCell->addText('Honor. Patriotism. Duty', [
            'name' => 'Arial',
            'size' => 8,
            'bold' => true,
            'italic' => true,
            'color' => '595959',
        ], ['alignment' => Jc::CENTER, 'spaceAfter' => 0]);

        $rightCell = $table->addCell(Converter::cmToTwip(4.2), $borderTop);
        $this->addOfficialLogo($rightCell, 'atr.jpg', 78, Jc::RIGHT);
    }

    private function addOfficialLogo(Cell $cell, string $file, int $widthInPoints, string $alignment): void
    {
        $path = public_path('assets/39th/'.$file);
        if (is_readable($path)) {
            $cell->addImage($path, [
                'width' => $widthInPoints,
                'unit' => 'pt',
                'alignment' => $alignment,
            ]);
        }
    }

    private function addPhotoBox(Section $section, ?Ib39CdrPhotoVersion $photoVersion): ?string
    {
        $tempPhotoPath = null;
        if ($photoVersion !== null
            && in_array($photoVersion->mime_type, ['image/jpeg', 'image/png'], true)
            && Storage::disk($photoVersion->storage_disk ?? 'local')->exists($photoVersion->storage_path)) {
            $ext = $photoVersion->mime_type === 'image/png' ? '.png' : '.jpg';
            $tmp = tempnam(sys_get_temp_dir(), 'cdr_fr_photo_');
            if ($tmp !== false) {
                $target = $tmp.$ext;
                @unlink($tmp);
                file_put_contents($target, Storage::disk($photoVersion->storage_disk ?? 'local')->get($photoVersion->storage_path));
                $tempPhotoPath = $target;
            }
        }

        $photoTable = $section->addTable([
            'alignment' => JcTable::CENTER,
            'borderSize' => 6,
            'borderColor' => '000000',
            'cellMarginTop' => 60,
            'cellMarginBottom' => 60,
            'cellMarginLeft' => 60,
            'cellMarginRight' => 60,
        ]);
        $photoTable->addRow(Converter::cmToTwip(4.4));
        $cell = $photoTable->addCell(Converter::cmToTwip(3.8), ['valign' => 'center']);

        if ($tempPhotoPath !== null && is_file($tempPhotoPath)) {
            $cell->addImage($tempPhotoPath, [
                'width' => 100,
                'height' => 120,
                'alignment' => Jc::CENTER,
            ]);
        } else {
            $cell->addText(
                '1 - Photo whole body with FA and 1 Photo Half body w/o FA',
                ['name' => 'Arial', 'size' => 8, 'italic' => true, 'color' => '595959'],
                ['alignment' => Jc::CENTER, 'spaceAfter' => 0],
            );
        }

        return $tempPhotoPath;
    }

    private function createBorderedTable(Section $section): Table
    {
        return $section->addTable([
            'width' => 100 * 50,
            'unit' => 'pct',
            'borderSize' => 6,
            'borderColor' => '000000',
            'cellMarginTop' => 45,
            'cellMarginBottom' => 45,
            'cellMarginLeft' => 80,
            'cellMarginRight' => 80,
        ]);
    }

    private function addKeyValueRow(Table $table, int $labelW, int $valueW, string $label, string $value): void
    {
        $table->addRow();
        $table->addCell($labelW, ['valign' => 'top'])
            ->addText($label, $this->fontTableBold, ['spaceAfter' => 0]);
        $cell = $table->addCell($valueW, ['valign' => 'top']);
        $this->addMultilineToCell($cell, $value, $this->fontTable);
    }

    /**
     * @param  array<int, string>  $headers
     * @param  array<int, int>  $widths
     * @param  array<int, array<int, string>>  $rows
     */
    private function addTitledTable(Section $section, string $title, array $headers, array $widths, array $rows): void
    {
        $table = $this->createBorderedTable($section);
        $table->addRow();
        $table->addCell(array_sum($widths), [
            'gridSpan' => count($widths),
            'bgColor' => 'F2F2F2',
            'valign' => 'center',
        ])->addText($title, $this->fontTableBold, ['spaceAfter' => 0]);

        $this->addHeaderRow($table, $headers, $widths);
        foreach ($rows as $row) {
            $this->addDataRow($table, $row, $widths);
        }

        $section->addTextBreak(1);
    }

    /**
     * @param  array<int, string>  $headers
     * @param  array<int, int>  $widths
     * @param  array<int, array<int, string>>  $rows
     */
    private function addSubheadedTable(Section $section, string $heading, array $headers, array $widths, array $rows): void
    {
        $section->addText($heading, $this->fontBold, [
            'spaceBefore' => Converter::pointToTwip(6),
            'spaceAfter' => Converter::pointToTwip(3),
        ]);
        $table = $this->createBorderedTable($section);
        $this->addHeaderRow($table, $headers, $widths);
        foreach ($rows as $row) {
            $this->addDataRow($table, $row, $widths);
        }
    }

    /**
     * @param  array<int, string>  $headers
     * @param  array<int, int>  $widths
     */
    private function addHeaderRow(Table $table, array $headers, array $widths): void
    {
        $table->addRow(null, ['tblHeader' => true]);
        foreach ($headers as $idx => $label) {
            $table->addCell($widths[$idx], ['bgColor' => 'F8FAFC', 'valign' => 'center'])
                ->addText($label, $this->fontTableBold, ['alignment' => Jc::CENTER, 'spaceAfter' => 0]);
        }
    }

    /**
     * @param  array<int, string>  $cells
     * @param  array<int, int>  $widths
     */
    private function addDataRow(Table $table, array $cells, array $widths): void
    {
        $table->addRow();
        foreach ($cells as $idx => $text) {
            $cell = $table->addCell($widths[$idx], ['valign' => 'top']);
            $this->addMultilineToCell($cell, $text, $this->fontTable);
        }
    }

    private function addSectionHeading(Section $section, string $title): void
    {
        $section->addText($title, $this->fontSection, [
            'spaceBefore' => Converter::pointToTwip(10),
            'spaceAfter' => Converter::pointToTwip(4),
        ]);
    }

    private function addLabeledParagraph(Section $section, string $label, string $value): void
    {
        $lines = $value === '' ? [''] : (preg_split('/\r\n|\r|\n/', $value) ?: ['']);
        $run = $section->addTextRun(['spaceAfter' => Converter::pointToTwip(3)]);
        $run->addText($label, $this->fontBold);
        foreach ($lines as $idx => $line) {
            if ($idx > 0) {
                $run->addTextBreak();
            }
            $run->addText($line, $this->fontRegular);
        }
    }

    private function addNarrativeBlock(Section $section, string $label, string $value): void
    {
        $section->addText($label, $this->fontBold, [
            'spaceBefore' => Converter::pointToTwip(4),
            'spaceAfter' => Converter::pointToTwip(2),
        ]);
        $lines = $value === '' ? [''] : (preg_split('/\r\n|\r|\n/', $value) ?: ['']);
        foreach ($lines as $line) {
            $section->addText($line, $this->fontRegular, ['spaceAfter' => Converter::pointToTwip(2)]);
        }
    }

    private function addIndentedMultiline(Section $section, string $value): void
    {
        $lines = $value === '' ? [''] : (preg_split('/\r\n|\r|\n/', $value) ?: ['']);
        foreach ($lines as $line) {
            $section->addText($line, $this->fontRegular, [
                'indentation' => ['firstLine' => Converter::cmToTwip(1.0)],
                'spaceAfter' => Converter::pointToTwip(3),
            ]);
        }
    }

    /** @param array<string, mixed> $content */
    private function addCourseSection(Section $section, string $label, array $content, string $statusKey, string $rowsKey): void
    {
        $status = $content[$statusKey] ?? null;
        $rows = $this->arrayRows($content[$rowsKey] ?? []);

        if ($status === 'na') {
            $this->addLabeledParagraph($section, $label.' ', 'N/A');

            return;
        }

        $section->addText($label.($status === 'yes' ? ' Yes' : ''), $this->fontBold, [
            'spaceBefore' => Converter::pointToTwip(4),
            'spaceAfter' => Converter::pointToTwip(2),
        ]);
        $widths = [Converter::cmToTwip(5.5), Converter::cmToTwip(6.0), Converter::cmToTwip(5.5)];
        $table = $this->createBorderedTable($section);
        $this->addHeaderRow($table, ['Course', 'Attendees', 'Instructor'], $widths);
        $mapped = $rows === []
            ? [['', '', ''], ['', '', '']]
            : array_map(fn (array $r): array => [
                $this->cleanText($r['course'] ?? ''),
                $this->cleanText($r['attendees'] ?? ''),
                $this->cleanText($r['instructor'] ?? ''),
            ], $rows);
        foreach ($mapped as $r) {
            $this->addDataRow($table, $r, $widths);
        }
    }

    /** @param array<string, mixed> $content */
    private function addActivitySection(Section $section, string $label, array $content, string $statusKey, string $rowsKey): void
    {
        $status = $content[$statusKey] ?? null;
        $rows = $this->arrayRows($content[$rowsKey] ?? []);

        if ($status === 'na') {
            $this->addLabeledParagraph($section, $label.' ', 'N/A');

            return;
        }

        $section->addText($label.($status === 'yes' ? ' Yes' : ''), $this->fontBold, [
            'spaceBefore' => Converter::pointToTwip(4),
            'spaceAfter' => Converter::pointToTwip(2),
        ]);
        $widths = [Converter::cmToTwip(4.2), Converter::cmToTwip(12.8)];
        $table = $this->createBorderedTable($section);
        $this->addHeaderRow($table, ['Date', 'Activity'], $widths);
        $mapped = $rows === []
            ? [['', ''], ['', ''], ['', '']]
            : array_map(fn (array $r): array => [
                $this->cleanText($r['date_period'] ?? ''),
                $this->cleanText($r['activity'] ?? ''),
            ], $rows);
        foreach ($mapped as $r) {
            $this->addDataRow($table, $r, $widths);
        }
    }

    /** @param array<int, array<string, mixed>> $rows */
    private function addPersonalitiesTable(Section $section, array $rows): void
    {
        $section->addText('NPA Personalities known by the subject:', $this->fontBold, [
            'spaceBefore' => Converter::pointToTwip(6),
            'spaceAfter' => Converter::pointToTwip(3),
        ]);
        $widths = [Converter::cmToTwip(6.2), Converter::cmToTwip(4.8), Converter::cmToTwip(6.0)];
        $table = $this->createBorderedTable($section);
        $this->addHeaderRow($table, ['Name/ Alias', 'FAs', 'Position'], $widths);

        if ($rows === []) {
            for ($group = 0; $group < 2; $group++) {
                $table->addRow();
                $table->addCell(array_sum($widths), ['gridSpan' => 3, 'bgColor' => 'F2F2F2'])
                    ->addText('', $this->fontTableBold, ['spaceAfter' => 0]);
                for ($i = 0; $i < 4; $i++) {
                    $this->addDataRow($table, ['', '', ''], $widths);
                }
            }

            return;
        }

        $grouped = [];
        foreach ($rows as $row) {
            $group = $this->cleanText($row['team_platoon'] ?? '');
            $grouped[$group][] = $row;
        }

        foreach ($grouped as $groupLabel => $groupRows) {
            if ($groupLabel !== '' || count($grouped) > 1) {
                $table->addRow();
                $table->addCell(array_sum($widths), ['gridSpan' => 3, 'bgColor' => 'F2F2F2'])
                    ->addText((string) $groupLabel, $this->fontTableBold, ['spaceAfter' => 0]);
            }
            foreach ($groupRows as $r) {
                $this->addDataRow($table, [
                    $this->cleanText($r['name_alias'] ?? ''),
                    $this->cleanText($r['fas'] ?? ''),
                    $this->cleanText($r['position'] ?? ''),
                ], $widths);
            }
        }
    }

    /** @param array<string, mixed> $font */
    private function addMultilineToCell($cell, string $value, array $font): void
    {
        $lines = $value === '' ? [''] : (preg_split('/\r\n|\r|\n/', $value) ?: ['']);
        foreach ($lines as $line) {
            $cell->addText($line, $font, ['spaceAfter' => 0]);
        }
    }

    /** @return array<int, array<string, mixed>> */
    private function arrayRows(mixed $value): array
    {
        if (! is_array($value)) {
            return [];
        }

        return array_values(array_filter($value, fn ($item): bool => is_array($item)));
    }

    private function formatDate(mixed $value): string
    {
        if (! is_string($value) || trim($value) === '') {
            return '';
        }

        try {
            return Carbon::parse($value)->format('d F Y');
        } catch (\Throwable) {
            return trim($value);
        }
    }

    private function cleanText(mixed $value): string
    {
        return is_scalar($value) ? trim(preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x{FFFE}\x{FFFF}]/u', '', (string) $value) ?? '') : '';
    }

    private function applicabilityText(mixed $status, string $details): string
    {
        return match ($status) {
            'na' => 'N/A',
            'yes' => $details === '' ? 'Yes' : "Yes\n".$details,
            default => $details,
        };
    }

    /**
     * Replace the embedded FR photograph inside an existing .docx binary while
     * preserving all other document content and manual ONLYOFFICE edits.
     * Returns null when the document has no embedded body image to replace.
     */
    public function replacePhotoInDocxBinary(string $docxBinary, Ib39CdrPhotoVersion $photoVersion): ?string
    {
        if (! class_exists(ZipArchive::class)
            || ! in_array($photoVersion->mime_type, ['image/jpeg', 'image/png'], true)
            || ! Storage::disk($photoVersion->storage_disk ?? 'local')->exists($photoVersion->storage_path)) {
            return null;
        }

        $photoBytes = Storage::disk($photoVersion->storage_disk ?? 'local')->get($photoVersion->storage_path);
        if (! is_string($photoBytes) || $photoBytes === '') {
            return null;
        }

        $tmpFile = tempnam(sys_get_temp_dir(), 'cdr_docx_photo_');
        if ($tmpFile === false) {
            return null;
        }

        try {
            file_put_contents($tmpFile, $docxBinary);

            $zip = new ZipArchive();
            if ($zip->open($tmpFile) !== true) {
                return null;
            }

            $relsXml = $zip->getFromName('word/_rels/document.xml.rels');
            if (! is_string($relsXml) || $relsXml === '') {
                $zip->close();

                return null;
            }

            $relsDom = new \DOMDocument();
            if (! @$relsDom->loadXML($relsXml)) {
                $zip->close();

                return null;
            }

            $imageRel = null;
            foreach ($relsDom->getElementsByTagName('Relationship') as $node) {
                if ($node->getAttribute('Type') === 'http://schemas.openxmlformats.org/officeDocument/2006/relationships/image') {
                    $imageRel = $node;
                    break;
                }
            }

            if ($imageRel === null) {
                $zip->close();

                return null;
            }

            $oldTarget = ltrim($imageRel->getAttribute('Target'), '/');
            if ($oldTarget === '') {
                $zip->close();

                return null;
            }

            $newExt = $photoVersion->mime_type === 'image/png' ? 'png' : 'jpg';
            $newTarget = preg_replace('/\.[^.\/]+$/', '.'.$newExt, $oldTarget) ?: ($oldTarget.'.'.$newExt);
            $oldZipPath = str_starts_with($oldTarget, 'word/') ? $oldTarget : 'word/'.$oldTarget;
            $newZipPath = str_starts_with($newTarget, 'word/') ? $newTarget : 'word/'.$newTarget;

            if ($oldZipPath !== $newZipPath) {
                if ($zip->locateName($oldZipPath) !== false) {
                    $zip->deleteName($oldZipPath);
                }

                $imageRel->setAttribute('Target', $newTarget);
                $updatedRels = $relsDom->saveXML();
                if (is_string($updatedRels) && $updatedRels !== '') {
                    $zip->addFromString('word/_rels/document.xml.rels', $updatedRels);
                }

                $contentTypesXml = $zip->getFromName('[Content_Types].xml');
                if (is_string($contentTypesXml) && $contentTypesXml !== '') {
                    $ctDom = new \DOMDocument();
                    if (@$ctDom->loadXML($contentTypesXml) && $ctDom->documentElement !== null) {
                        $hasExt = false;
                        foreach ($ctDom->getElementsByTagName('Default') as $defaultNode) {
                            if (strtolower($defaultNode->getAttribute('Extension')) === $newExt) {
                                $hasExt = true;
                                break;
                            }
                        }

                        if (! $hasExt) {
                            $newDefault = $ctDom->createElementNS(
                                $ctDom->documentElement->namespaceURI ?: 'http://schemas.openxmlformats.org/package/2006/content-types',
                                'Default'
                            );
                            $newDefault->setAttribute('Extension', $newExt);
                            $newDefault->setAttribute('ContentType', $photoVersion->mime_type);
                            $ctDom->documentElement->appendChild($newDefault);
                            $updatedCt = $ctDom->saveXML();
                            if (is_string($updatedCt) && $updatedCt !== '') {
                                $zip->addFromString('[Content_Types].xml', $updatedCt);
                            }
                        }
                    }
                }
            }

            $zip->addFromString($newZipPath, $photoBytes);
            $zip->close();

            $updatedBinary = file_get_contents($tmpFile);

            return is_string($updatedBinary) && str_starts_with($updatedBinary, "PK\x03\x04")
                ? $updatedBinary
                : null;
        } finally {
            @unlink($tmpFile);
        }
    }
}
