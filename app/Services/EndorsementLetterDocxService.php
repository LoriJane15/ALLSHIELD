<?php

namespace App\Services;

use Illuminate\Support\Carbon;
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

class EndorsementLetterDocxService
{
    public const LAYOUT_VERSION = 'endorsement-official-v2';

    private const WIDTH = 9746;

    private const TEXT_WIDTH = 8150;

    private const BOLD = ['bold' => true];

    private const BODY_TEXT = ['size' => 11];

    private const INSET = ['indentation' => ['left' => 798, 'right' => 798]];

    private const BENEFICIARY_FIELDS = [
        'name', 'address', 'fr_group_type', 'fve_group_type', 'assistance_type', 'amount', 'pending_cases',
    ];

    public function buildDocxBinary(array $payload): string
    {
        $word = new PhpWord;
        $word->setDefaultFontName('Arial');
        $word->setDefaultFontSize(10.5);
        $word->setDefaultParagraphStyle(['spaceBefore' => 0, 'spaceAfter' => 0, 'lineHeight' => 1.08]);

        $section = $word->addSection([
            'pageSizeW' => 11906, 'pageSizeH' => 16838,
            'marginLeft' => 1080, 'marginRight' => 1080, 'marginTop' => 1080, 'marginBottom' => 1080,
        ]);

        $this->addLetterHead($section, $payload);
        $this->addBeneficiaries($section, $payload);
        $this->addAssistanceSummary($section, $payload['assistance_summary'] ?? []);
        $this->addCertification($section);

        $path = tempnam(sys_get_temp_dir(), 'endorsement-');
        if ($path === false) {
            throw new RuntimeException('Unable to allocate the Endorsement Letter file.');
        }
        $escaping = Settings::isOutputEscapingEnabled();
        Settings::setOutputEscapingEnabled(true);
        try {
            IOFactory::createWriter($word, 'Word2007')->save($path);

            return file_get_contents($path) ?: throw new RuntimeException('Unable to read the Endorsement Letter file.');
        } finally {
            Settings::setOutputEscapingEnabled($escaping);
            unlink($path);
        }
    }

    private function addLetterHead(Section $section, array $payload): void
    {
        $addressWidth = 2850;
        $leftWidth = 5350;
        $dateWidth = 2560;
        $rule = ['borderBottomSize' => 5, 'borderBottomColor' => '000000'];
        $section->addText('ECLIP IS Form', self::BOLD, [...self::INSET, 'keepNext' => true]);
        $fiscalYear = $section->addTextRun([...self::INSET, 'keepNext' => true]);
        $fiscalYear->addText('(FY ');
        $fiscalYear->addText(filled($payload['fiscal_year'] ?? null) ? (string) $payload['fiscal_year'] : '________', ['underline' => 'single']);
        $fiscalYear->addText(')');

        $section->addText('ENDORSEMENT LETTER', ['bold' => true, 'size' => 12], [
            'alignment' => Jc::CENTER, 'spaceBefore' => 115, 'spaceAfter' => 175, 'keepNext' => true,
        ]);

        $identification = $this->table($section, self::TEXT_WIDTH, ruled: false);
        $identification->addRow(null, ['cantSplit' => true]);
        $identification->addCell($addressWidth)->addText(' ');
        $identification->addCell($leftWidth - $addressWidth)->addText(' ');
        $identification->addCell($dateWidth, $rule)->addText(
            filled($payload['letter_date'] ?? null) ? Carbon::parse($payload['letter_date'])->format('F j, Y') : ' ',
            self::BODY_TEXT, ['alignment' => Jc::CENTER],
        );
        $identification->addCell(self::TEXT_WIDTH - $leftWidth - $dateWidth)->addText(' ');

        foreach (array_pad(array_slice($payload['addressee_lines'] ?? [], 0, 3), 3, '') as $index => $line) {
            $identification->addRow(null, ['cantSplit' => true]);
            $identification->addCell($addressWidth, $rule)->addText(filled($line) ? (string) $line : ' ', self::BODY_TEXT);
            $identification->addCell($leftWidth - $addressWidth)->addText(' ');
            $identification->addCell($dateWidth)->addText($index === 0 ? 'Date' : ' ', null, ['alignment' => Jc::CENTER]);
            $identification->addCell(self::TEXT_WIDTH - $leftWidth - $dateWidth)->addText(' ');
        }

        $salutation = $section->addTextRun([...self::INSET, 'spaceBefore' => 170, 'spaceAfter' => 140, 'keepNext' => true]);
        $salutation->addText('Dear ', self::BODY_TEXT);
        $salutation->addText(filled($payload['salutation'] ?? null) ? (string) $payload['salutation'] : '____________________', [...self::BODY_TEXT, 'underline' => 'single']);
        $salutation->addText(' :', self::BODY_TEXT);
        $section->addText('Respectfully endorsing the enrolment of the following FR and/or FVE beneficiaries for financial assistance:', self::BODY_TEXT, [
            ...self::INSET, 'spaceAfter' => 160, 'keepNext' => true,
        ]);
    }

    private function addBeneficiaries(Section $section, array $payload): void
    {
        $widths = [450, 1360, 1360, 630, 780, 1500, 1600, 2066];
        $headings = ['No.', 'Name of FR/s and/or FVE/s', 'Address', 'Group type', '', 'Type of Assistance', 'Amount', 'With Pending Cases'];
        $table = $this->table($section, self::WIDTH);
        $table->addRow(null, ['tblHeader' => true, 'cantSplit' => true]);
        foreach ($headings as $index => $heading) {
            if ($index === 4) {
                continue;
            }
            $cell = $index === 3
                ? $table->addCell($widths[3] + $widths[4], ['gridSpan' => 2])
                : $table->addCell($widths[$index], ['vMerge' => 'restart', 'valign' => 'top']);
            $cell->addText($heading, self::BOLD, ['alignment' => Jc::CENTER]);
            if ($index === 7) {
                $cell->addText('(If yes, please specify the venue, docket no., case title)', ['italic' => true, 'size' => 10], ['alignment' => Jc::CENTER]);
            }
        }

        $table->addRow(null, ['tblHeader' => true, 'cantSplit' => true]);
        foreach ($widths as $index => $width) {
            if ($index === 3 || $index === 4) {
                $table->addCell($width)->addText($index === 3 ? 'FR' : 'FVE', self::BOLD, ['alignment' => Jc::CENTER]);
            } else {
                $table->addCell($width, ['vMerge' => 'continue']);
            }
        }

        $beneficiaries = array_values($payload['beneficiaries'] ?? []);
        while (count($beneficiaries) > 2 && ! collect(end($beneficiaries))->contains(fn ($field) => filled($field))) {
            array_pop($beneficiaries);
        }
        foreach (array_pad($beneficiaries, 2, []) as $number => $beneficiary) {
            $table->addRow(null, ['cantSplit' => true]);
            $table->addCell($widths[0])->addText(
                array_filter($beneficiary, fn ($value) => filled($value)) !== [] ? (string) ($number + 1) : ' ',
                null, ['alignment' => Jc::CENTER],
            );
            foreach (self::BENEFICIARY_FIELDS as $index => $field) {
                $cell = $table->addCell($widths[$index + 1], ['valign' => 'top']);
                $this->addCellText($cell, $beneficiary[$field] ?? null, match ($field) {
                    'fr_group_type', 'fve_group_type' => Jc::CENTER,
                    'amount' => Jc::END,
                    default => Jc::START,
                });
            }
        }

        $table->addRow(null, ['cantSplit' => true]);
        $table->addCell(array_sum(array_slice($widths, 0, 6)), ['gridSpan' => 6])
            ->addText('GRAND TOTAL:', self::BOLD, ['alignment' => Jc::END]);
        $table->addCell($widths[6])->addText((string) ($payload['grand_total'] ?? ''), self::BOLD, ['alignment' => Jc::END]);
        $table->addCell($widths[7])->addText('-', null, ['alignment' => Jc::CENTER]);
        $section->addText('*(Indicate number of firearms, applicable to firearms only)', ['bold' => true, 'underline' => 'single', 'size' => 10], [
            ...self::INSET, 'spaceBefore' => 60, 'spaceAfter' => 95,
        ]);
    }

    private function addAssistanceSummary(Section $section, array $rows): void
    {
        $section->addText('Summary of the number of partner-stakeholder/s (beneficiary/ies) and financial assistance requested:', self::BODY_TEXT, [
            ...self::INSET, 'spaceBefore' => 95, 'spaceAfter' => 135, 'keepNext' => true,
        ]);
        $columns = [
            'immediate_assistance' => [1430, 'Immediate Assistance'],
            'livelihood_assistance' => [1430, 'Livelihood Assistance'],
            'firearms_remuneration' => [1720, 'Firearms Remuneration'],
            'reintegration_assistance' => [1810, 'Reintegration Assistance'],
            'fr' => [880, 'FR'],
            'fve' => [880, 'FVE'],
        ];
        $table = $this->table($section, self::TEXT_WIDTH);
        $table->addRow(null, ['tblHeader' => true, 'cantSplit' => true]);
        foreach ($columns as [$width, $heading]) {
            $table->addCell($width, ['valign' => 'center'])->addText($heading, self::BOLD, ['alignment' => Jc::CENTER]);
        }
        foreach (array_pad($rows, 1, []) as $row) {
            $table->addRow(null, ['cantSplit' => true]);
            foreach ($columns as $field => [$width]) {
                $this->addCellText($table->addCell($width), $row[$field] ?? null, Jc::CENTER);
            }
        }
    }

    private function addCertification(Section $section): void
    {
        $section->addText('Specify the group type of the FR if NPA, MB, and others. If FVE, specify the group type if Turaife, BIFF, and others; (e.g. FR-NPA; FVE-Turaife)', ['italic' => true], [
            ...self::INSET, 'spaceBefore' => 170, 'spaceAfter' => 145,
        ]);
        $section->addText('I hereby certify that the list is a full, true, and correct statement of beneficiaries and this is in support of the liquidation of financial assistance to be granted to the FR/s and/or FVE/s.', self::BODY_TEXT, [
            ...self::INSET, 'spaceAfter' => 145, 'keepNext' => true,
        ]);
        $section->addText('Very truly yours,', self::BODY_TEXT, [...self::INSET, 'keepNext' => true]);
        $section->addText('_______________________________', null, [...self::INSET, 'spaceBefore' => 320, 'spaceAfter' => 105, 'keepNext' => true]);
        $section->addText('GOVERNOR OR HUC/ICC MAYOR', null, self::INSET);
        $section->addText('Attachments:', null, [...self::INSET, 'spaceBefore' => 155, 'keepNext' => true]);

        $table = $this->table($section, self::TEXT_WIDTH);
        $table->addRow(null, ['tblHeader' => true, 'cantSplit' => true]);
        $table->addCell(4350)->addText('Reintegration Assistance, Immediate Assistance, and Livelihood Assistance', self::BOLD, ['alignment' => Jc::CENTER]);
        $table->addCell(3800)->addText('Firearms Remuneration', self::BOLD, ['alignment' => Jc::CENTER]);
        $table->addRow(null, ['cantSplit' => true]);
        $table->addCell(4350)->addText('JAPIC Certification and ECLIP Enrolment Form', null, ['alignment' => Jc::CENTER]);
        $firearms = $table->addCell(3800);
        foreach (['Property Turn-in Slip (PTIS)', 'Technical Inspection Report (TIR)', 'Cost Valuation Form'] as $item) {
            $firearms->addText('• '.$item);
        }
    }

    private function table(Section $section, int $width, bool $ruled = true): Table
    {
        return $section->addTable([
            'width' => $width, 'unit' => TblWidth::TWIP, 'layout' => 'fixed', 'alignment' => JcTable::CENTER,
            ...($ruled ? ['borderSize' => 5, 'borderColor' => '000000'] : []),
            'cellMarginTop' => $ruled ? 38 : 0, 'cellMarginBottom' => $ruled ? 38 : 0,
            'cellMarginLeft' => $ruled ? 48 : 0, 'cellMarginRight' => $ruled ? 48 : 0,
        ]);
    }

    private function addCellText(Cell $cell, mixed $value, string $alignment): void
    {
        foreach (preg_split('/\R/u', (string) $value) ?: [''] as $line) {
            $cell->addText($line === '' ? ' ' : $line, null, ['alignment' => $alignment]);
        }
    }
}
