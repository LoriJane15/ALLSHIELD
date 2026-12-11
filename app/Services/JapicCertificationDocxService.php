<?php

namespace App\Services;

use Carbon\CarbonImmutable;
use DOMDocument;
use DOMXPath;
use PhpOffice\PhpWord\Element\TextRun;
use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\PhpWord;
use PhpOffice\PhpWord\Settings;
use RuntimeException;
use ZipArchive;

class JapicCertificationDocxService
{
    private const BOLD = ['bold' => true];

    private const BORDERLESS = ['borderSize' => 4, 'borderColor' => 'FFFFFF', 'cellMarginTop' => 0, 'cellMarginBottom' => 0, 'cellMarginLeft' => 0, 'cellMarginRight' => 0];

    public function build(array $document): string
    {
        $word = new PhpWord;
        $word->setDefaultFontName('Arial');
        $word->setDefaultFontSize(10);
        $word->setDefaultParagraphStyle(['spaceAfter' => 0, 'spaceBefore' => 0, 'lineHeight' => 1.08]);
        $section = $word->addSection([
            'pageSizeW' => 11900, 'pageSizeH' => 16840,
            'marginLeft' => 2000, 'marginRight' => 1760, 'marginTop' => 650, 'marginBottom' => 1400,
        ]);

        $certificate = $document['payload']['certificate'];
        $values = $certificate['narrative_values'];
        $wording = $document['wording'];
        $section->addText('JOINT AFP-PNP INTELLIGENCE COMMITTEE', self::BOLD, ['alignment' => 'center', 'spaceAfter' => 445]);
        $headquarters = $section->addTable(self::BORDERLESS);
        $headquarters->addRow(null, ['cantSplit' => true]);
        foreach ([
            ['GENERAL HEADQUARTERS', 'ARMED FORCES OF THE PHILIPPINES', 'Camp General Emilio Aguinaldo', 'Quezon City'],
            ['NATIONAL HEADQUARTERS', 'PHILIPPINE NATIONAL POLICE', 'Camp Brigadier General Rafael Crame', 'Quezon City'],
        ] as $lines) {
            $cell = $headquarters->addCell(4070, ['valign' => 'top']);
            foreach ($lines as $line) {
                $cell->addText($line);
            }
        }
        $section->addText('C E R T I F I C A T I O N', [...self::BOLD, 'underline' => 'single', 'size' => 11], [
            'alignment' => 'center', 'spaceBefore' => 480, 'spaceAfter' => 0, 'keepNext' => true,
        ]);

        $output = tempnam(sys_get_temp_dir(), 'japic-docx-');
        if ($output === false) {
            throw new RuntimeException('Could not prepare the certification document.');
        }
        $photo = null;
        $escaping = Settings::isOutputEscapingEnabled();
        Settings::setOutputEscapingEnabled(true);
        try {
            $identity = $section->addTable(self::BORDERLESS);
            $identity->addRow(1950, ['cantSplit' => true]);
            $control = $identity->addCell(5940, ['valign' => 'top', 'noWrap' => false]);
            $control->addText('Date Issued: '.$this->date($certificate['date_issued'] ?? null), null, ['spaceBefore' => 230]);
            $control->addText('Control Number: '.$this->text($certificate['control_number'] ?? null));
            $portrait = $identity->addCell(2200, ['valign' => 'top']);
            $uri = $document['photoDataUri'] ?? null;
            if (is_string($uri) && preg_match('/\Adata:image\/(?:jpeg|png);base64,(.+)\z/s', $uri, $match)) {
                $bytes = base64_decode($match[1], true);
                $size = $bytes === false ? false : @getimagesizefromstring($bytes);
                if ($size !== false) {
                    $photo = tempnam(sys_get_temp_dir(), 'japic-photo-');
                    if ($photo === false || file_put_contents($photo, $bytes) !== strlen($bytes)) {
                        throw new RuntimeException('Could not embed the certification photograph.');
                    }
                    $scale = min(92 / $size[0], 96 / $size[1]);
                    $portrait->addImage($photo, [
                        'width' => $size[0] * $scale, 'height' => $size[1] * $scale, 'alignment' => 'center',
                    ]);
                }
            }

            $run = $section->addTextRun(['alignment' => 'both', 'indentation' => ['firstLine' => 570], 'spaceBefore' => 90, 'spaceAfter' => 250]);
            $run->addText('THIS IS TO CERTIFY THAT ');
            $this->value($run, $values['fr_name'] ?? null, true);
            $run->addText(', residing in ');
            $this->value($run, $values['residence'] ?? null, true);
            $run->addText(', is a former ');
            $this->value($run, $values['former_organization_or_category'] ?? null);
            $run->addText(', operating in the area/s of ');
            $this->value($run, $values['areas_of_operation'] ?? null);
            $run->addText('. '.$wording['affiliation_subject'].' started '.$wording['possessive'].' affiliation with the ');
            $this->value($run, $values['affiliated_organization'] ?? null);
            if (filled($document['affiliationPeriod'] ?? null)) {
                $run->addText(' in ');
                $this->value($run, $document['affiliationPeriod'], true);
            }
            $run->addText(' and surrendered to ');
            $this->value($run, $values['surrendered_to'] ?? null, true);
            $run->addText(' on ');
            $this->value($run, $this->date($values['surrendered_on'] ?? null), true);
            $run->addText(' at ');
            $this->value($run, $values['surrendered_at'] ?? null, true);
            $run->addText('.');
            $section->addText($wording['purpose'], null, ['alignment' => 'both', 'indentation' => ['firstLine' => 570], 'spaceAfter' => 350]);

            foreach (['prepared_by' => 'PREPARED BY:', 'attested_by' => 'ATTESTED BY:'] as $key => $heading) {
                $section->addText($heading, null, ['keepNext' => true, 'spaceBefore' => 180]);
                $signature = $section->addTable(self::BORDERLESS);
                foreach (array_chunk($certificate[$key] ?: [[]], 2) as $people) {
                    $signature->addRow(1400, ['cantSplit' => true]);
                    foreach (array_pad($people, 2, []) as $index => $person) {
                        $cell = $signature->addCell($index === 0 ? 4600 : 3540, ['valign' => 'bottom', 'noWrap' => false]);
                        $cell->addText(mb_strtoupper(trim($this->text($person['full_name'] ?? null))),
                            [...self::BOLD, 'underline' => 'single'], ['keepNext' => true]);
                        $cell->addText($this->text($person['rank'] ?? null), null, ['spaceAfter' => 130]);
                    }
                }
            }
            $section->addText('Copy Furnished:', null, ['spaceBefore' => 560, 'keepNext' => true]);
            foreach ($document['copyFurnished'] as $copy) {
                $section->addText($copy);
            }

            IOFactory::createWriter($word, 'Word2007')->save($output);
            $this->normalizeLineBreaks($output);
            $binary = file_get_contents($output);
            if (! is_string($binary) || ! str_starts_with($binary, "PK\x03\x04")) {
                throw new RuntimeException('The certification document was not generated.');
            }

            return $binary;
        } finally {
            Settings::setOutputEscapingEnabled($escaping);
            unlink($output);
            if (is_string($photo)) {
                unlink($photo);
            }
        }
    }

    private function normalizeLineBreaks(string $path): void
    {
        $zip = new ZipArchive;
        if ($zip->open($path) !== true) {
            throw new RuntimeException('Unable to open the generated certification.');
        }
        try {
            $document = new DOMDocument;
            $xml = $zip->getFromName('word/document.xml');
            if (! is_string($xml) || ! $document->loadXML($xml, LIBXML_NONET)) {
                throw new RuntimeException('Invalid Word content in the generated certification.');
            }
            $namespace = 'http://schemas.openxmlformats.org/wordprocessingml/2006/main';
            $xpath = new DOMXPath($document);
            $xpath->registerNamespace('w', $namespace);
            $breaks = $xpath->query('//w:p/w:br');
            if ($breaks->length === 0) {
                return;
            }
            foreach ($breaks as $break) {
                $run = $document->createElementNS($namespace, 'w:r');
                $break->parentNode->insertBefore($run, $break);
                $run->appendChild($break);
            }
            if (! $zip->addFromString('word/document.xml', $document->saveXML())) {
                throw new RuntimeException('Unable to save certification line breaks.');
            }
        } finally {
            $zip->close();
        }
    }

    private function text(?string $value): string
    {
        return preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F\x{FFFE}\x{FFFF}]/u', '', $value ?? '') ?? '';
    }

    private function value(TextRun $run, ?string $value, bool $bold = false): void
    {
        foreach (explode("\n", $this->text($value)) as $index => $line) {
            if ($index > 0) {
                $run->addTextBreak();
            }
            $run->addText($line, $bold ? self::BOLD : []);
        }
    }

    private function date(?string $value): string
    {
        return filled($value) ? CarbonImmutable::parse($value)->format('d F Y') : '';
    }
}
