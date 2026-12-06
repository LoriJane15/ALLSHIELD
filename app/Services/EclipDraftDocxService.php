<?php

namespace App\Services;

use App\Models\PswdoEnrollment;
use App\Models\PswdoEnrollmentDocumentDraft;
use Carbon\Carbon;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\PhpWord;
use PhpOffice\PhpWord\Shared\Converter;
use PhpOffice\PhpWord\SimpleType\Jc;
use PhpOffice\PhpWord\SimpleType\JcTable;
use RuntimeException;

class EclipDraftDocxService
{
    private const MAX_DOCX_BYTES = 20 * 1024 * 1024;

    public function storagePath(PswdoEnrollment $enrollment): string
    {
        return sprintf('pswdo/enrollments/%d/drafts/eclip_enrollment_form.docx', $enrollment->id);
    }

    public function metaPath(PswdoEnrollment $enrollment): string
    {
        return sprintf('pswdo/enrollments/%d/drafts/eclip_enrollment_form.meta.json', $enrollment->id);
    }

    /**
     * Ensure a .docx draft exists and is up to date with the structured payload
     * unless the officer has already made custom edits in ONLYOFFICE.
     *
     * @return array{path: string, meta: array<string, mixed>}
     */
    public function ensureDocx(PswdoEnrollment $enrollment, PswdoEnrollmentDocumentDraft $draft): array
    {
        $path = $this->storagePath($enrollment);
        $meta = $this->readMeta($enrollment);

        $exists = Storage::disk('local')->exists($path);
        $customEdited = (bool) ($meta['custom_edited'] ?? false);
        $sourceRevision = (int) ($meta['source_revision'] ?? -1);

        if (! $exists || (! $customEdited && $sourceRevision !== (int) $draft->revision)) {
            return $this->regenerate($enrollment, $draft);
        }

        return [
            'path' => $path,
            'meta' => $meta,
        ];
    }

    /**
     * Regenerate the .docx directly from the structured form payload.
     *
     * @return array{path: string, meta: array<string, mixed>}
     */
    public function regenerate(PswdoEnrollment $enrollment, PswdoEnrollmentDocumentDraft $draft): array
    {
        $path = $this->storagePath($enrollment);
        $previousMeta = $this->readMeta($enrollment);
        $nextVersion = ((int) ($previousMeta['docx_version'] ?? 0)) + 1;

        $binary = $this->buildDocxBinary($draft->payload ?? []);
        $this->writeBinary($path, $binary);

        $meta = [
            'source_revision' => (int) $draft->revision,
            'custom_edited' => false,
            'docx_version' => $nextVersion,
            'sha256' => hash('sha256', $binary),
            'updated_at' => now()->toIso8601String(),
        ];
        $this->writeMeta($enrollment, $meta);

        return [
            'path' => $path,
            'meta' => $meta,
        ];
    }

    /**
     * Save an edited .docx returned by ONLYOFFICE Docs.
     *
     * @return array{path: string, meta: array<string, mixed>}
     */
    public function saveEditedBinary(PswdoEnrollment $enrollment, string $binary): array
    {
        $size = strlen($binary);
        if ($size === 0 || $size > self::MAX_DOCX_BYTES || ! str_starts_with($binary, "PK\x03\x04")) {
            throw new RuntimeException('The edited document returned by ONLYOFFICE is not a valid .docx file.');
        }

        $path = $this->storagePath($enrollment);
        $previousMeta = $this->readMeta($enrollment);
        $nextVersion = ((int) ($previousMeta['docx_version'] ?? 0)) + 1;

        $this->writeBinary($path, $binary);

        $meta = [
            'source_revision' => (int) ($previousMeta['source_revision'] ?? 0),
            'custom_edited' => true,
            'docx_version' => $nextVersion,
            'sha256' => hash('sha256', $binary),
            'updated_at' => now()->toIso8601String(),
        ];
        $this->writeMeta($enrollment, $meta);

        return [
            'path' => $path,
            'meta' => $meta,
        ];
    }

    /** @param array<string, mixed> $meta */
    public function documentKey(PswdoEnrollment $enrollment, array $meta): string
    {
        $version = (int) ($meta['docx_version'] ?? 1);
        $shortHash = substr((string) ($meta['sha256'] ?? ''), 0, 12);

        return sprintf('eclip-%d-v%d-%s', $enrollment->id, $version, $shortHash !== '' ? $shortHash : 'init');
    }

    /** @return array<string, mixed> */
    public function readMeta(PswdoEnrollment $enrollment): array
    {
        $metaPath = $this->metaPath($enrollment);
        if (! Storage::disk('local')->exists($metaPath)) {
            return [];
        }

        $decoded = json_decode((string) Storage::disk('local')->get($metaPath), true);

        return is_array($decoded) ? $decoded : [];
    }

    /** @param array<string, mixed> $payload */
    public function buildDocxBinary(array $payload): string
    {
        $phpWord = new PhpWord();
        $phpWord->setDefaultFontName('Arial');
        $phpWord->setDefaultFontSize(9.5);

        $margin = Converter::cmToTwip(2.54);
        $section = $phpWord->addSection([
            'pageSizeW' => Converter::cmToTwip(21.0),
            'pageSizeH' => Converter::cmToTwip(29.7),
            'marginTop' => $margin,
            'marginBottom' => $margin,
            'marginLeft' => $margin,
            'marginRight' => $margin,
        ]);

        $givenNames = collect([$payload['first_name'] ?? '', $payload['middle_name'] ?? ''])
            ->filter(fn ($v) => filled($v))
            ->join(' ');
        $name = collect([$payload['last_name'] ?? '', $givenNames])
            ->filter(fn ($v) => filled($v))
            ->join(', ');
        $displayName = collect([
            $payload['first_name'] ?? '',
            $payload['middle_name'] ?? '',
            $payload['last_name'] ?? '',
        ])->filter(fn ($v) => filled($v))->join(' ');

        $address = (string) ($payload['address'] ?? '');
        $rmNumber = (string) ($payload['reintegration_monitoring_number'] ?? '');
        $japicDate = filled($payload['japic_validation_date'] ?? null)
            ? Carbon::parse((string) $payload['japic_validation_date'])->format('m/d/Y')
            : '';
        $cso = (string) ($payload['civil_society_organization'] ?? '');
        $otherGov = (string) ($payload['other_government_agency'] ?? '');
        $remarks = (string) ($payload['remarks'] ?? '');
        $firearmType = (string) ($payload['firearm_type'] ?? '');
        $caliber = (string) ($payload['caliber'] ?? '');
        $make = (string) ($payload['make'] ?? '');
        $serialNumber = (string) ($payload['serial_number'] ?? '');
        $firearmRemarks = (string) ($payload['firearm_remarks'] ?? '');
        $issuanceDate = filled($payload['date_of_issuance'] ?? null)
            ? Carbon::parse((string) $payload['date_of_issuance'])->format('m/d/Y')
            : '';
        $issuancePlace = (string) ($payload['place_of_issuance'] ?? '');

        $regular = ['name' => 'Arial', 'size' => 9.5, 'color' => '000000'];
        $underline = ['name' => 'Arial', 'size' => 9.5, 'color' => '000000', 'underline' => 'single'];
        $caption = ['name' => 'Arial', 'size' => 7, 'color' => '000000'];
        $titleFont = ['name' => 'Arial', 'size' => 11.5, 'bold' => true, 'color' => '000000'];

        // Title
        $section->addText('ECLIP ENROLMENT FORM', $titleFont, [
            'alignment' => Jc::CENTER,
            'spaceAfter' => Converter::pointToTwip(12),
        ]);

        // Name line
        $run = $section->addTextRun(['spaceAfter' => Converter::pointToTwip(1)]);
        $run->addText('This is to certify that ', $regular);
        $run->addText($this->padField($name, 52), $underline);
        $run->addText(' of', $regular);

        $section->addText('(Last Name, First Name, Middle Name)', $caption, [
            'alignment' => Jc::CENTER,
            'spaceAfter' => Converter::pointToTwip(6),
        ]);

        // Address line
        $section->addText($this->padField($address, 82), $underline, [
            'alignment' => Jc::CENTER,
            'spaceAfter' => Converter::pointToTwip(1),
        ]);
        $section->addText('(Address)', $caption, [
            'alignment' => Jc::CENTER,
            'spaceAfter' => Converter::pointToTwip(6),
        ]);

        // RM & JAPIC validation
        $section->addText('With Reintegration Monitoring (RM)', $regular, [
            'indentation' => ['left' => Converter::cmToTwip(7.8)],
            'spaceAfter' => Converter::pointToTwip(3),
        ]);

        $run = $section->addTextRun(['spaceAfter' => Converter::pointToTwip(10)]);
        $run->addText('No. ', $regular);
        $run->addText($this->padField($rmNumber, 28), $underline);
        $run->addText(' has been validated and authenticated by the Joint AFP-', $regular);

        $run = $section->addTextRun(['spaceAfter' => Converter::pointToTwip(1)]);
        $run->addText('PNP Intelligence Committee (JAPIC) on ', $regular);
        $run->addText($this->padField($japicDate, 16), $underline);
        $run->addText('.', $regular);

        $section->addText('(MM/DD/YYYY)', $caption, [
            'indentation' => ['left' => Converter::cmToTwip(6.2)],
            'spaceAfter' => Converter::pointToTwip(10),
        ]);

        // Other agencies
        $section->addText('Other agencies involved in the verification process, as applicable:', $regular, [
            'spaceAfter' => Converter::pointToTwip(6),
        ]);

        $run = $section->addTextRun(['spaceAfter' => Converter::pointToTwip(6)]);
        $run->addText('Civil Society Organization; please specify: ', $regular);
        $run->addText($this->padField($cso, 40, false), $underline);

        $run = $section->addTextRun(['spaceAfter' => Converter::pointToTwip(8)]);
        $run->addText('Other government agency; please specify: ', $regular);
        $run->addText($this->padField($otherGov, 40, false), $underline);

        // Remarks
        $section->addText('Remarks, if any:', $regular, ['spaceAfter' => Converter::pointToTwip(3)]);
        $remarksLines = $this->splitRemarks($remarks, 3, 82);
        $remarksTable = $section->addTable([
            'width' => 100 * 50,
            'unit' => 'pct',
            'borderSize' => 0,
            'borderColor' => 'FFFFFF',
            'cellMarginTop' => 40,
            'cellMarginBottom' => 40,
            'cellMarginLeft' => 40,
            'cellMarginRight' => 40,
        ]);
        foreach ($remarksLines as $lineText) {
            $remarksTable->addRow(Converter::pointToTwip(16));
            $remarksTable->addCell(Converter::cmToTwip(15.9), [
                'borderBottomSize' => 6,
                'borderBottomColor' => '000000',
                'valign' => 'bottom',
            ])->addText($lineText, $regular, ['spaceAfter' => 0]);
        }

        $section->addTextBreak(1);

        // Firearms section
        $run = $section->addTextRun(['spaceAfter' => Converter::pointToTwip(4)]);
        $run->addText('Further, this is also to certify that Mr./Ms. ', $regular);
        $run->addText($this->padField($displayName, 36), $underline);
        $run->addText(' has also turned-in the firearms with the following details:', $regular);

        $firearmTable = $section->addTable([
            'width' => 100 * 50,
            'unit' => 'pct',
            'borderSize' => 0,
            'borderColor' => 'FFFFFF',
            'cellMarginTop' => 25,
            'cellMarginBottom' => 25,
            'cellMarginLeft' => 0,
            'cellMarginRight' => 80,
        ]);
        $halfWidth = Converter::cmToTwip(7.95);

        $firearmTable->addRow();
        $c1 = $firearmTable->addCell($halfWidth)->addTextRun(['spaceAfter' => 0]);
        $c1->addText('Type of Firearm/s: ', $regular);
        $c1->addText($this->padField($firearmType, 22, false), $underline);

        $c2 = $firearmTable->addCell($halfWidth)->addTextRun(['spaceAfter' => 0]);
        $c2->addText('Caliber: ', $regular);
        $c2->addText($this->padField($caliber, 28, false), $underline);

        $firearmTable->addRow();
        $c3 = $firearmTable->addCell($halfWidth)->addTextRun(['spaceAfter' => 0]);
        $c3->addText('Make: ', $regular);
        $c3->addText($this->padField($make, 30, false), $underline);

        $c4 = $firearmTable->addCell($halfWidth)->addTextRun(['spaceAfter' => 0]);
        $c4->addText('Serial Number: ', $regular);
        $c4->addText($this->padField($serialNumber, 24, false), $underline);

        $firearmTable->addRow();
        $c5 = $firearmTable->addCell($halfWidth * 2, ['gridSpan' => 2])->addTextRun(['spaceAfter' => 0]);
        $c5->addText('Remarks: ', $regular);
        $c5->addText($this->padField($firearmRemarks, 70, false), $underline);

        $section->addTextBreak(1);

        // Support sentence
        $run = $section->addTextRun(['spaceAfter' => Converter::pointToTwip(12)]);
        $run->addText('This certification is issued to support the enrollment of Mr./Ms. ', $regular);
        $run->addText($this->padField($displayName, 36), $underline);
        $run->addTextBreak();
        $run->addText('in the Enhanced Comprehensive Local Integration Program (ECLIP).', $regular);

        // Approved by
        $section->addText('Approved by:', $regular, ['spaceAfter' => Converter::pointToTwip(18)]);
        $this->addSignatureRow($section, ['Governor', 'ECLIP Committee Chairperson'], ['AFP Brigade Commander', 'ECLIP Committee Co-Chairperson'], $regular);

        $section->addTextBreak(1);

        // Attested by
        $section->addText('Attested by:', $regular, ['spaceAfter' => Converter::pointToTwip(18)]);
        $this->addSignatureRow($section, ['DILG Provincial Director', 'Member'], ['PNP Provincial Director', 'Member'], $regular);

        $section->addTextBreak(1);
        $this->addSignatureRow($section, ['LSWDO, Member'], ['CSO, Member'], $regular);

        $section->addTextBreak(1);

        // Issuance
        $run = $section->addTextRun(['spaceAfter' => Converter::pointToTwip(4)]);
        $run->addText('Date of Issuance: ', $regular);
        $run->addText($this->padField($issuanceDate, 20, false), $underline);

        $run = $section->addTextRun(['spaceAfter' => 0]);
        $run->addText('Place of Issuance: ', $regular);
        $run->addText($this->padField($issuancePlace, 32, false), $underline);

        $tmpFile = tempnam(sys_get_temp_dir(), 'eclip_docx_');
        if ($tmpFile === false) {
            throw new RuntimeException('Unable to allocate a temporary file for .docx generation.');
        }

        try {
            $writer = IOFactory::createWriter($phpWord, 'Word2007');
            $writer->save($tmpFile);
            $binary = file_get_contents($tmpFile);
            if ($binary === false || $binary === '') {
                throw new RuntimeException('Generated .docx file was empty.');
            }

            return $binary;
        } finally {
            @unlink($tmpFile);
        }
    }

    /**
     * @param  array<int, string>  $leftLines
     * @param  array<int, string>  $rightLines
     * @param  array<string, mixed>  $font
     */
    private function addSignatureRow($section, array $leftLines, array $rightLines, array $font): void
    {
        $table = $section->addTable([
            'width' => 100 * 50,
            'unit' => 'pct',
            'alignment' => JcTable::CENTER,
            'borderSize' => 0,
            'borderColor' => 'FFFFFF',
            'cellMarginTop' => 40,
            'cellMarginBottom' => 40,
            'cellMarginLeft' => 0,
            'cellMarginRight' => 0,
        ]);

        $sigWidth = Converter::cmToTwip(6.2);
        $spacerWidth = Converter::cmToTwip(3.5);

        $table->addRow();

        $leftCell = $table->addCell($sigWidth, [
            'borderTopSize' => 6,
            'borderTopColor' => '000000',
            'valign' => 'top',
        ]);
        foreach ($leftLines as $line) {
            $leftCell->addText($line, $font, ['spaceAfter' => 0]);
        }

        $table->addCell($spacerWidth)->addText('', $font, ['spaceAfter' => 0]);

        $rightCell = $table->addCell($sigWidth, [
            'borderTopSize' => 6,
            'borderTopColor' => '000000',
            'valign' => 'top',
        ]);
        foreach ($rightLines as $line) {
            $rightCell->addText($line, $font, ['spaceAfter' => 0]);
        }
    }

    private function padField(string $value, int $targetLength, bool $center = true): string
    {
        $clean = trim($value);
        $len = mb_strlen($clean);
        if ($len >= $targetLength) {
            return ' '.$clean.' ';
        }

        $pad = $targetLength - $len;
        if ($center) {
            $left = intdiv($pad, 2);
            $right = $pad - $left;

            return str_repeat("\u{00A0}", max(2, $left)).$clean.str_repeat("\u{00A0}", max(2, $right));
        }

        return "\u{00A0}".$clean.str_repeat("\u{00A0}", max(2, $pad));
    }

    /** @return array<int, string> */
    private function splitRemarks(string $remarks, int $linesCount, int $maxCharsPerLine): array
    {
        $clean = trim(preg_replace('/\s+/', ' ', $remarks) ?? '');
        $wrapped = $clean === '' ? [] : explode("\n", wordwrap($clean, $maxCharsPerLine, "\n", true));

        $result = [];
        for ($i = 0; $i < $linesCount; $i++) {
            $result[] = $wrapped[$i] ?? '';
        }

        return $result;
    }

    private function writeBinary(string $path, string $binary): void
    {
        if (! Storage::disk('local')->put($path, $binary)) {
            throw new RuntimeException('Unable to write E-CLIP draft .docx to private storage.');
        }
    }

    /** @param array<string, mixed> $meta */
    private function writeMeta(PswdoEnrollment $enrollment, array $meta): void
    {
        Storage::disk('local')->put(
            $this->metaPath($enrollment),
            json_encode($meta, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) ?: '{}'
        );
    }
}
