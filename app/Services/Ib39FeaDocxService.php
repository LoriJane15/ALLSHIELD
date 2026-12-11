<?php

namespace App\Services;

use App\Enums\Ib39FeaDocumentType;
use PhpOffice\PhpWord\Element\Cell;
use PhpOffice\PhpWord\Element\Section;
use PhpOffice\PhpWord\Element\Table;
use PhpOffice\PhpWord\Element\TextRun;
use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\PhpWord;
use PhpOffice\PhpWord\Settings;
use PhpOffice\PhpWord\SimpleType\Jc;
use PhpOffice\PhpWord\SimpleType\JcTable;
use PhpOffice\PhpWord\SimpleType\TblWidth;
use RuntimeException;

class Ib39FeaDocxService
{
    public const LAYOUT_VERSION = 'fea-official-v1';

    public const JUSTIFICATION_LAYOUT_VERSION = 'fea-justification-v2';

    private const WIDTH = 9746;

    private const BOLD = ['bold' => true];

    private const RULE = ['borderBottomSize' => 5, 'borderBottomColor' => '000000'];

    private const IDENTIFICATION = ['kind' => 'Kind', 'caliber' => 'Caliber', 'make' => 'Make', 'serial_number' => 'Serial No.'];

    public function buildDocxBinary(Ib39FeaDocumentType $type, array $draft, ?string $surrenderedPhoto = null, ?string $comparisonPhoto = null): string
    {
        $word = new PhpWord;
        $word->setDefaultFontName('Arial');
        $word->setDefaultFontSize($type === Ib39FeaDocumentType::Justification ? 12 : 11);
        $word->setDefaultParagraphStyle(['spaceBefore' => 0, 'spaceAfter' => 0, 'lineHeight' => 1.1]);
        $section = $word->addSection([
            'pageSizeW' => 11906, 'pageSizeH' => 16838,
            'marginTop' => 1080, 'marginBottom' => 1080, 'marginLeft' => 1080, 'marginRight' => 1080,
        ]);

        match ($type) {
            Ib39FeaDocumentType::Cvif => $this->addValuation($section, $draft),
            Ib39FeaDocumentType::Ptis => $this->addTurnInSlip($section, $draft),
            Ib39FeaDocumentType::Justification => $this->addJustification($section, $draft, $surrenderedPhoto, $comparisonPhoto),
            default => throw new RuntimeException('This FEA document uses a different Word template.'),
        };

        $path = tempnam(sys_get_temp_dir(), 'fea-docx-');
        if ($path === false) {
            throw new RuntimeException('Unable to allocate the FEA Word document.');
        }

        $escaping = Settings::isOutputEscapingEnabled();
        Settings::setOutputEscapingEnabled(true);
        try {
            IOFactory::createWriter($word, 'Word2007')->save($path);

            return file_get_contents($path) ?: throw new RuntimeException('Unable to read the FEA Word document.');
        } finally {
            Settings::setOutputEscapingEnabled($escaping);
            unlink($path);
        }
    }

    private function addValuation(Section $section, array $draft): void
    {
        $this->title($section, 'COST VALUATION OF INVENTORIED FIREARMS', 13, 280);
        $person = $section->addTextRun(['keepNext' => true]);
        $person->addText('THIS IS TO CERTIFY that ');
        $this->inlineValue($person, $draft['fr_name'] ?? null, 30);
        $person->addText('; with RM No. ');
        $this->inlineValue($person, $draft['rm_number'] ?? null, 15);
        $person->addText(' is');
        $section->addText('Name of FR or FVE', ['size' => 10], ['indentation' => ['left' => 2460], 'spaceAfter' => 80, 'keepNext' => true]);
        $section->addText('The owner of the firearm is described below:', null, ['keepNext' => true]);
        $this->labelledRows($section, self::IDENTIFICATION, $draft, 8200, 1650);

        $section->addText('THAT THE ABOVE-DESCRIBED firearms has undergone inventory and technical on', null, [
            'spaceBefore' => 235, 'keepNext' => true,
        ]);
        $inspection = $this->table($section, self::WIDTH);
        $inspection->addRow(null, ['cantSplit' => true]);
        $date = $inspection->addCell(2450);
        $date->addText($this->text($draft['date_of_inspection'] ?? null), null, ['borderBottomSize' => 5, 'alignment' => Jc::CENTER]);
        $date->addText('Date of inspection', ['size' => 10], ['alignment' => Jc::CENTER]);
        $inspection->addCell(580)->addText(' at ');
        $place = $inspection->addCell(3790);
        $place->addText($this->text($draft['place_of_inspection'] ?? null), null, ['borderBottomSize' => 5, 'alignment' => Jc::CENTER]);
        $place->addText('Place of inspection', ['size' => 10], ['alignment' => Jc::CENTER]);
        $inspection->addCell(2926)->addText(' with the following findings:');

        $section->addTextBreak(1, ['size' => 7]);
        $this->labelledRows($section, ['condition' => 'Condition', 'serviceability' => 'Serviceability', 'remarks' => 'Remarks'], $draft, 7300, 1760);
        $section->addText('THAT UPON DUE DELIBERATION, The Valuation Committee finds the amount', null, [
            'spaceBefore' => 265, 'spaceAfter' => 80, 'keepNext' => true,
        ]);
        $section->addText($this->text($draft['amount_in_words'] ?? null), null, [
            'alignment' => Jc::CENTER, 'borderBottomSize' => 5, 'keepNext' => true,
        ]);
        $section->addText('(Amount in words)', ['size' => 10], ['alignment' => Jc::CENTER, 'keepNext' => true]);
        $amount = $section->addTextRun(['spaceBefore' => 40]);
        $amount->addText('(Php: ');
        $this->inlineValue($amount, $draft['cost_valuation'] ?? null, 25);
        $amount->addText(') as the cost valuation for the said firearm.');

        $done = $this->table($section, self::WIDTH);
        $done->addRow(null, ['cantSplit' => true]);
        $done->addCell(1260)->addText('DONE this', null, ['spaceBefore' => 220]);
        $dateCell = $done->addCell(2700);
        $dateCell->addText($this->text($draft['done_date'] ?? null), null, ['spaceBefore' => 220, 'borderBottomSize' => 5, 'alignment' => Jc::CENTER]);
        $dateCell->addText('(DD-MM-year)', ['size' => 10], ['alignment' => Jc::CENTER]);
        $done->addCell(440)->addText('at', null, ['spaceBefore' => 220, 'alignment' => Jc::CENTER]);
        $placeCell = $done->addCell(4300);
        $placeCell->addText($this->text($draft['done_place'] ?? null), null, ['spaceBefore' => 220, 'borderBottomSize' => 5, 'alignment' => Jc::CENTER]);
        $placeCell->addText('(Place)', ['size' => 10], ['alignment' => Jc::CENTER]);
        $done->addCell(1046)->addText(' ');
        $section->addText('CERTIFIED BY:', self::BOLD, ['alignment' => Jc::CENTER, 'spaceBefore' => 220, 'keepNext' => true]);

        foreach (['PNP REPRESENTATIVE', 'AFP REPRESENTATIVE', 'DILG REPRESENTATIVE'] as $role) {
            $block = $this->table($section, 4600);
            $block->addRow(null, ['cantSplit' => true]);
            $this->signature($block->addCell(4600), '(Signature over Printed Name)', $role, 255);
            $section->addTextBreak(1, ['size' => 6]);
        }
    }

    private function addTurnInSlip(Section $section, array $draft): void
    {
        $section->addFooter()->addPreserveText('Page {PAGE} of {NUMPAGES}', ['size' => 9], ['alignment' => Jc::CENTER]);
        $this->title($section, 'PROPERTY TURN-IN SLIP', 13, 235);
        $routing = $this->table($section, self::WIDTH, ruled: true);
        foreach ([
            ['TO', 'SUPPLY CLASSIFICATION OFFICER', 'supply_classification_officer', 'PAGE ___ OF ___  /  Voucher Number:', 'page_of_voucher_number'],
            ['FROM', 'Organization / Unit:', 'organization_unit', 'Turn-In Slip Number:', 'turn_in_slip_number'],
        ] as [$side, $leftLabel, $left, $rightLabel, $right]) {
            $routing->addRow(null, ['cantSplit' => true]);
            $routing->addCell(920)->addText($side, self::BOLD, ['alignment' => Jc::CENTER]);
            $leftCell = $routing->addCell(4380);
            $leftCell->addText($leftLabel, self::BOLD);
            $this->writeCell($leftCell, $draft[$left] ?? null);
            $rightCell = $routing->addCell(4446);
            $rightCell->addText($rightLabel, self::BOLD);
            $this->writeCell($rightCell, $draft[$right] ?? null);
        }

        $section->addTextBreak(1, ['size' => 6]);
        $items = $this->table($section, self::WIDTH, ruled: true);
        $columns = [
            'item' => [800, 'ITEM'], 'stock' => [1090, 'STOCK'], 'nomenclature' => [2440, 'NOMENCLATURE'],
            'unit' => [850, 'UNIT'], 'quantity' => [820, 'QTY'], 'remarks' => [1900, 'REMARKS'], 'symbol_action' => [1846, 'SYMBOL ACTION'],
        ];
        $items->addRow(null, ['tblHeader' => true, 'cantSplit' => true]);
        foreach ($columns as [$width, $heading]) {
            $items->addCell($width, ['valign' => 'center'])->addText($heading, self::BOLD, ['alignment' => Jc::CENTER]);
        }
        $nomenclatureLabels = ['Kind', 'Caliber', 'Make', 'Serial Number'];
        foreach (array_values(array_pad($draft['items'] ?? [], 9, [])) as $index => $row) {
            $items->addRow(280, ['cantSplit' => true]);
            foreach ($columns as $key => [$width]) {
                $value = $row[$key] ?? null;
                if ($key === 'nomenclature' && blank($value) && isset($nomenclatureLabels[$index])) {
                    $value = $nomenclatureLabels[$index].':';
                }
                $this->writeCell($items->addCell($width, ['valign' => 'top']), $value);
            }
        }
        $section->addText('BASIS:', self::BOLD, ['spaceBefore' => 170, 'keepNext' => true]);
        $signatures = $this->table($section, self::WIDTH);
        foreach ([
            ['TURNED IN BY:', '(Name, please specify if FR or FVE)', $draft['turned_in_by'] ?? null],
            ['RECEIVED BY:', '(signature above printed name)', null],
            ['INSPECTED BY:', '(signature above printed name)', null],
        ] as [$heading, $caption, $name]) {
            $signatures->addRow(null, ['cantSplit' => true]);
            $signatures->addCell(2360)->addText($heading, self::BOLD, ['spaceBefore' => 180]);
            $cell = $signatures->addCell(5250);
            $cell->addText($this->text($name), null, ['spaceBefore' => 180, 'borderBottomSize' => 5, 'alignment' => Jc::CENTER]);
            $cell->addText($caption, ['size' => 10, 'italic' => true], ['alignment' => Jc::CENTER]);
            $signatures->addCell(2136)->addText(' ');
        }
        $note = $section->addTextRun(['spaceBefore' => 200]);
        $note->addText('NOTE: ', self::BOLD);
        $this->inlineValue($note, $draft['note'] ?? null, 42);

        $section->addPageBreak();
        $continuation = $this->table($section, self::WIDTH, ruled: true);
        $continuation->addRow(null, ['cantSplit' => true]);
        $legend = $continuation->addCell(4580, ['vMerge' => 'restart']);
        $legend->addText('LEGEND FOR REMARKS', self::BOLD, ['alignment' => Jc::CENTER, 'spaceBefore' => 105, 'spaceAfter' => 175]);
        foreach ([
            'FWT' => 'Unserviceable due to wear and tear', 'SER' => 'Serviceable', 'R/C' => 'Unserviceable Statement',
            'R/S' => 'Unserviceable Report on survey', 'EXC' => 'In Excess of Authorized Allowance',
        ] as $code => $description) {
            $entry = $legend->addTextRun(['spaceAfter' => 55]);
            $entry->addText($code.'    ', self::BOLD);
            $entry->addText($description);
        }
        $certified = $continuation->addCell(5166);
        $certified->addText('I HEREBY CERTIFY that the article/s listed herein are turned-in under the circumstances indicated therein:', null, ['spaceAfter' => 135]);
        $certified->addText('FOR THE COMMANDING OFFICER:', self::BOLD);
        $this->signature($certified, '(signature above printed name)', 'AFP/PNP Representative', 255);
        $certified->addText('CONFIRMED BY:', self::BOLD, ['spaceBefore' => 175]);
        $this->signature($certified, '(signature above printed name)', '(DILG Representative)', 255);

        foreach ([
            ['DATE: (ORGANIZATION SUPPLY OFFICER)', 'organization_supply_officer_date', null],
            ['QUANTITIES SHOWN ABOVE IN ACTION HAVE BEEN RECEIVED:', 'station_supply_classification_officer_date', '(DATE :) For Station Supply or Classification Officer'],
        ] as [$heading, $field, $caption]) {
            $continuation->addRow(null, ['cantSplit' => true]);
            $continuation->addCell(4580, ['vMerge' => 'continue']);
            $cell = $continuation->addCell(5166);
            $cell->addText($heading, self::BOLD, ['spaceAfter' => 110]);
            $cell->addText($this->text($draft[$field] ?? null), null, ['borderBottomSize' => 5]);
            if ($caption !== null) {
                $cell->addText($caption, ['size' => 10]);
            }
        }
    }

    private function addJustification(Section $section, array $draft, ?string $surrenderedPhoto, ?string $comparisonPhoto): void
    {
        $this->title($section, 'JUSTIFICATION ON THE TIR AND CVC/CVIF', 12, 225);
        $header = $this->table($section, self::WIDTH, ruled: true);
        $header->addRow(null, ['cantSplit' => true]);
        $name = $header->addCell(self::WIDTH)->addTextRun();
        $name->addText('Name of FR/FVE: ');
        $name->addText($this->text($draft['fr_name'] ?? null), self::BOLD);
        $header->addRow(null, ['cantSplit' => true]);
        $overview = $header->addCell(self::WIDTH);
        $overview->addText('Overview of Firearms, Explosives, and Ammunition (FEAs)', self::BOLD, ['alignment' => Jc::CENTER]);
        $overview->addText('(FEA    )');
        foreach ([...self::IDENTIFICATION, 'declared_cost_valuation' => 'Declared Cost Valuation'] as $field => $label) {
            $line = $overview->addTextRun(['tabs' => [new \PhpOffice\PhpWord\Style\Tab('left', 3000)]]);
            $line->addText($label.': ');
            $line->addText("\t".$this->text($draft[$field] ?? null), self::BOLD);
        }

        $questions = [
            'considerations' => ['1', 'What are the considerations for the cost valuation of the FEA?'],
            'classified_condition' => ['1.1', 'What condition was the firearms classified under?'],
            'condition_factors' => ['1.2', 'What specific factors affect its condition?'],
            'visible_damages' => ['1.3', 'Are there any visible damages? If yes, which part are they?'],
            'missing_parts' => ['1.4', 'If there are parts missing, which parts are they?'],
            'other_considerations' => ['2', 'What other considerations, criteria or basis aside from the DILG-DND JMC No. 1, s. 2021 are used for the cost valuation?'],
            'market_analysis' => ['2.1', 'If based on market analysis, what references were used? Also, when was the market analysis conducted, and by whom?'],
            'other_source' => ['2.2', 'If others, briefly state the source and justification. Also, how was the credibility of this source assessed?'],
        ];
        $basis = $this->table($section, self::WIDTH, ruled: true);
        foreach ($questions as $field => [$number, $question]) {
            $basis->addRow(565);
            $left = $basis->addCell(2480, ['valign' => 'top', 'vMerge' => $number === '1' ? 'restart' : 'continue']);
            if ($number === '1') {
                $left->addText('Basis of Cost Valuation', self::BOLD, ['alignment' => Jc::CENTER]);
            }
            $basis->addCell(520, ['valign' => 'top'])->addText($number, null, ['alignment' => Jc::CENTER]);
            $answer = $basis->addCell(6746, ['valign' => 'top']);
            $answer->addText($question, self::BOLD, ['spaceAfter' => 45, 'keepNext' => true]);
            $this->writeCell($answer, $draft[$field] ?? null);
        }

        $section->addPageBreak();
        $photos = $this->table($section, self::WIDTH, ruled: true);
        foreach ([
            ['3', 'Photo documentation of the firearms surrendered', $surrenderedPhoto],
            ['4', 'Photo of an example of the firearms surrendered that is good condition', $comparisonPhoto],
        ] as [$number, $label, $bytes]) {
            $photos->addRow(2680, ['cantSplit' => true]);
            $photos->addCell(2480, ['valign' => 'center'])->addText($label, self::BOLD);
            $photos->addCell(520, ['valign' => 'center'])->addText($number, null, ['alignment' => Jc::CENTER]);
            $cell = $photos->addCell(6746, ['valign' => 'center']);
            if ($bytes === null) {
                $cell->addText(' ', null, ['alignment' => Jc::CENTER]);
            } else {
                $this->addPhoto($cell, $bytes);
            }
        }

        $certification = $section->addTextRun(['spaceBefore' => 230, 'spaceAfter' => 205, 'keepNext' => true]);
        $certification->addText('THIS IS TO CERTIFY that the justification provided in the Cost Valuation Certificate (CVC) / Cost Valuation of Inventoried Firearms (CVIF), as prepared by ');
        $this->inlineValue($certification, $draft['prepared_by'] ?? null, 16);
        $certification->addText(', has been reviewed by the PNP RSAO and found to be correct, accurate and sufficient to support the cost valuation reflected on the CVC/CVIF of the firearms enumerated above.');

        foreach ([
            ['Prepared by:', 'prepared_by', 'prepared_by_position'],
            ['Reviewed by:', 'reviewed_by', 'reviewed_by_position'],
        ] as [$label, $name, $position]) {
            $block = $this->table($section, 5600);
            $block->addRow(null, ['cantSplit' => true]);
            $cell = $block->addCell(5600);
            $cell->addText($label, null, ['alignment' => Jc::CENTER, 'spaceBefore' => 140]);
            $cell->addText($this->text($draft[$name] ?? null), self::BOLD, [
                'alignment' => Jc::CENTER, 'spaceBefore' => 285, 'borderBottomSize' => 5,
            ]);
            $cell->addText($this->text($draft[$position] ?? null), null, ['alignment' => Jc::CENTER]);
            $section->addTextBreak(1, ['size' => 4]);
        }
    }

    private function addPhoto(Cell $cell, string $bytes): void
    {
        $size = @getimagesizefromstring($bytes);
        if ($size === false || ! in_array($size[2], [IMAGETYPE_JPEG, IMAGETYPE_PNG], true)) {
            throw new RuntimeException('The saved Justification photograph is not a readable JPEG or PNG.');
        }

        if (function_exists('imagecreatefromstring') && max($size[0], $size[1]) > 1400 && $size[0] * $size[1] <= 20000000) {
            $original = @imagecreatefromstring($bytes);
            if ($original !== false) {
                $ratio = min(1400 / $size[0], 1000 / $size[1]);
                $scaled = imagescale($original, max(1, (int) round($size[0] * $ratio)), max(1, (int) round($size[1] * $ratio)));
                if ($scaled !== false) {
                    ob_start();
                    try {
                        if (imagejpeg($scaled, null, 88)) {
                            $bytes = ob_get_contents();
                        }
                    } finally {
                        ob_end_clean();
                    }
                }
            }
        }

        $scale = min(400 / $size[0], 175 / $size[1]);
        $cell->addImage($bytes, ['width' => (int) round($size[0] * $scale), 'height' => (int) round($size[1] * $scale), 'alignment' => Jc::CENTER]);
    }

    private function title(Section $section, string $title, int $size, int $spaceAfter): void
    {
        $section->addText($title, ['bold' => true, 'size' => $size], [
            'alignment' => Jc::CENTER, 'spaceAfter' => $spaceAfter, 'keepNext' => true,
        ]);
    }

    private function labelledRows(Section $section, array $fields, array $draft, int $width, int $labelWidth): void
    {
        $table = $this->table($section, $width);
        foreach ($fields as $key => $label) {
            $table->addRow();
            $table->addCell($labelWidth, ['valign' => 'top'])->addText($label);
            $table->addCell(360, ['valign' => 'top'])->addText(':');
            $this->writeCell($table->addCell($width - $labelWidth - 360), $draft[$key] ?? null);
        }
    }

    private function signature(Cell $cell, string $caption, string $role, int $spaceBefore): void
    {
        $cell->addText(' ', null, ['spaceBefore' => $spaceBefore, 'borderBottomSize' => 5, 'keepNext' => true]);
        $cell->addText($caption, ['size' => 10, 'italic' => true], ['alignment' => Jc::CENTER, 'keepNext' => true]);
        $cell->addText($role, self::BOLD, ['alignment' => Jc::CENTER]);
    }

    private function table(Section $section, int $width, bool $ruled = false): Table
    {
        return $section->addTable([
            'width' => $width, 'unit' => TblWidth::TWIP, 'layout' => 'fixed', 'alignment' => JcTable::CENTER,
            ...($ruled ? ['borderSize' => 5, 'borderColor' => '000000'] : []),
            'cellMarginTop' => $ruled ? 42 : 0, 'cellMarginBottom' => $ruled ? 42 : 0,
            'cellMarginLeft' => $ruled ? 72 : 0, 'cellMarginRight' => $ruled ? 72 : 0,
        ]);
    }

    private function inlineValue(TextRun $run, mixed $value, int $blankWidth): void
    {
        $run->addText(filled($value) ? (string) $value : str_repeat('_', $blankWidth), ['underline' => 'single']);
    }

    private function writeCell(Cell $cell, mixed $value): void
    {
        foreach (preg_split('/\R/u', (string) $value) ?: [''] as $line) {
            $cell->addText($this->text($line));
        }
    }

    private function text(mixed $value): string
    {
        return filled($value) ? (string) $value : ' ';
    }
}
