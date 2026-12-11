<?php

namespace App\Services;

use PhpOffice\PhpWord\Element\Cell;
use PhpOffice\PhpWord\Element\Section;
use PhpOffice\PhpWord\Element\Table;
use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\PhpWord;
use PhpOffice\PhpWord\Settings;
use PhpOffice\PhpWord\SimpleType\Jc;
use PhpOffice\PhpWord\SimpleType\JcTable;
use PhpOffice\PhpWord\SimpleType\TblWidth;
use RuntimeException;

class Ib39TirDocxService
{
    public const LAYOUT_VERSION = 'tir-official-v1';

    private const WIDTH = 9746;

    private const BOLD = ['bold' => true];

    private const RULE = ['borderBottomSize' => 5, 'borderBottomColor' => '000000'];

    public function buildDocxBinary(array $draft): string
    {
        $word = new PhpWord;
        $word->setDefaultFontName('Arial');
        $word->setDefaultFontSize(11);
        $word->setDefaultParagraphStyle(['spaceBefore' => 0, 'spaceAfter' => 0, 'lineHeight' => 1.1]);

        $section = $word->addSection([
            'pageSizeW' => 11906, 'pageSizeH' => 16838,
            'marginTop' => 1080, 'marginBottom' => 1080, 'marginLeft' => 1080, 'marginRight' => 1080,
        ]);
        $section->addText('TECHNICAL INSPECTION REPORT', ['size' => 13, 'bold' => true], [
            'alignment' => Jc::CENTER, 'spaceAfter' => 285, 'keepNext' => true,
        ]);

        $this->addIdentification($section, $draft);
        $this->addFindings($section, $draft);
        $this->addSignatory($section, 'INSPECTED BY:', $draft['inspector_printed_name'] ?? null, 'AFP/PNP Officer', 280, 4300);
        $this->addSignatory($section, 'NOTED BY:', $draft['commanding_officer_printed_name'] ?? null, 'AFP/PNP COMMANDING OFFICER', 410, 5000);

        $path = tempnam(sys_get_temp_dir(), 'tir-');
        if ($path === false) {
            throw new RuntimeException('Unable to allocate the Technical Inspection Report file.');
        }

        $escaping = Settings::isOutputEscapingEnabled();
        Settings::setOutputEscapingEnabled(true);
        try {
            IOFactory::createWriter($word, 'Word2007')->save($path);

            return file_get_contents($path) ?: throw new RuntimeException('Unable to read the Technical Inspection Report file.');
        } finally {
            Settings::setOutputEscapingEnabled($escaping);
            unlink($path);
        }
    }

    private function addIdentification(Section $section, array $draft): void
    {
        $dateTime = $this->table($section, 7200);
        $dateTime->addRow(null, ['cantSplit' => true]);
        $dateTime->addCell(850)->addText('Date:');
        $this->writeCell($dateTime->addCell(2710, self::RULE), $draft['date'] ?? null);
        $dateTime->addCell(930)->addText('  Time:');
        $this->writeCell($dateTime->addCell(2710, self::RULE), $draft['time'] ?? null);

        $section->addTextBreak(1, ['size' => 7]);
        $name = $this->table($section, 8800);
        $name->addRow(null, ['cantSplit' => true]);
        $name->addCell(2690)->addText('NAME OF FR/FVE:');
        $this->writeCell($name->addCell(6110, self::RULE), $draft['fr_name'] ?? null);

        $section->addTextBreak(1, ['size' => 7]);
        $identity = $this->table($section, 8800);
        foreach (['kind' => 'KIND', 'caliber' => 'CALIBER', 'make' => 'MAKE', 'serial_number' => 'SERIAL NO.'] as $field => $label) {
            $identity->addRow(null, ['cantSplit' => true]);
            $identity->addCell(1950)->addText($label);
            $identity->addCell(330)->addText(':');
            $this->writeCell($identity->addCell(3900, self::RULE), $draft[$field] ?? null);
            $identity->addCell(2620)->addText(' ');
        }
    }

    private function addFindings(Section $section, array $draft): void
    {
        $section->addTextBreak(1, ['size' => 8]);
        $parts = $this->table($section, self::WIDTH, ruled: true);
        $columns = ['part' => [3100, 'PARTS'], 'serviceable' => [3323, 'SERVICEABLE'], 'unserviceable' => [3323, 'UNSERVICEABLE']];
        $parts->addRow(null, ['tblHeader' => true, 'cantSplit' => true]);
        foreach ($columns as [$width, $label]) {
            $parts->addCell($width)->addText($label, self::BOLD, ['alignment' => Jc::CENTER]);
        }
        foreach (array_pad($draft['parts'] ?? [], Ib39FeaDraftSchema::TIR_PART_ROWS, []) as $row) {
            $parts->addRow(330, ['cantSplit' => true]);
            foreach ($columns as $key => [$width]) {
                $this->writeCell($parts->addCell($width, ['valign' => 'top']), $row[$key] ?? null);
            }
        }

        $section->addText('Condition:', self::BOLD, ['indentation' => ['left' => 470], 'spaceBefore' => 170, 'spaceAfter' => 120, 'keepNext' => true]);
        $condition = $this->table($section, 8800);
        $condition->addRow(null, ['cantSplit' => true]);
        foreach (['GOOD', 'FAIR', 'SCRAP'] as $label) {
            $option = $condition->addCell($label === 'SCRAP' ? 2934 : 2933)->addTextRun(['alignment' => Jc::CENTER]);
            $option->addText(($draft['condition'] ?? '') === $label ? '☒' : '☐', ['name' => 'DejaVu Sans']);
            $option->addText('    '.$label);
        }

        $section->addText('Remarks:', self::BOLD, ['indentation' => ['left' => 470], 'spaceBefore' => 155, 'keepNext' => true]);
        $remarks = $this->table($section, 8800);
        $lines = preg_split('/\R/u', (string) ($draft['remarks'] ?? '')) ?: [];
        foreach (array_pad($lines, 2, '') as $line) {
            // A substantial remark can continue onto the next page at normal size.
            $remarks->addRow(420);
            $this->writeCell($remarks->addCell(8800, self::RULE), $line);
        }
    }

    private function addSignatory(Section $section, string $heading, ?string $name, string $role, int $spaceBefore, int $width): void
    {
        $section->addText($heading, self::BOLD, ['alignment' => Jc::CENTER, 'spaceBefore' => $spaceBefore, 'keepNext' => true]);
        $signature = $this->table($section, $width);
        $signature->addRow(null, ['cantSplit' => true]);
        $cell = $signature->addCell($width);
        $cell->addText(' ', null, ['spaceBefore' => 360, 'keepNext' => true]);
        $cell->addText(filled($name) ? $name : ' ', self::BOLD, [
            'alignment' => Jc::CENTER, 'borderBottomSize' => 5, 'borderBottomColor' => '000000', 'keepNext' => true,
        ]);
        $cell->addText('(Signature over printed name)', ['italic' => true, 'size' => 10], ['alignment' => Jc::CENTER, 'keepNext' => true]);
        $cell->addText($role, null, ['alignment' => Jc::CENTER]);
    }

    private function table(Section $section, int $width, bool $ruled = false): Table
    {
        return $section->addTable([
            'width' => $width, 'unit' => TblWidth::TWIP, 'layout' => 'fixed', 'alignment' => JcTable::CENTER,
            ...($ruled ? ['borderSize' => 5, 'borderColor' => '000000'] : []),
            'cellMarginTop' => $ruled ? 30 : 0, 'cellMarginBottom' => $ruled ? 30 : 0,
            'cellMarginLeft' => $ruled ? 80 : 0, 'cellMarginRight' => $ruled ? 80 : 0,
        ]);
    }

    private function writeCell(Cell $cell, ?string $value): void
    {
        foreach (preg_split('/\R/u', (string) $value) ?: [''] as $line) {
            $cell->addText($line !== '' ? $line : ' ');
        }
    }
}
