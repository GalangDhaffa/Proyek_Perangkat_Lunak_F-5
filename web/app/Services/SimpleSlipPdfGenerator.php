<?php

namespace App\Services;

use InvalidArgumentException;
use RuntimeException;

class SimpleSlipPdfGenerator
{
    public function generate(array $snapshot): string
    {
        $requiredFields = [
            'periodeId',
            'namaPeriode',
            'employeeId',
            'gajiPokok',
            'bonus',
            'bpjsKaryawan',
            'bpjsPerusahaan',
            'komponenPendapatan',
            'komponenPotongan',
            'totalPendapatan',
            'totalPotongan',
            'totalGajiBersih',
            'komponen',
        ];

        foreach ($requiredFields as $field) {
            if (! array_key_exists($field, $snapshot)) {
                throw new InvalidArgumentException("Slip snapshot is missing '$field'.");
            }
        }

        if (! is_array($snapshot['komponen'])) {
            throw new InvalidArgumentException('Slip snapshot component details must be an array.');
        }

        $lines = [
            'SLIP GAJI',
            'Periode: '.$this->text($snapshot['namaPeriode']),
            'Periode ID: '.$this->text($snapshot['periodeId']),
            'Employee ID: '.$this->text($snapshot['employeeId']),
            '',
            'PENDAPATAN',
            'Gaji pokok: '.$this->rupiah($snapshot['gajiPokok']),
            'Bonus (termasuk dalam total pendapatan): '.$this->rupiah($snapshot['bonus']),
        ];

        foreach ($snapshot['komponen'] as $component) {
            if (! is_array($component) || ! isset($component['nama'], $component['jenis'], $component['nominal'])) {
                throw new InvalidArgumentException('Slip snapshot contains an invalid component detail.');
            }

            $lines[] = $this->text($component['jenis']).' - '.$this->text($component['nama']).': '.$this->rupiah($component['nominal']);
        }

        array_push(
            $lines,
            'Total komponen pendapatan: '.$this->rupiah($snapshot['komponenPendapatan']),
            'Total pendapatan: '.$this->rupiah($snapshot['totalPendapatan']),
            '',
            'POTONGAN',
            'BPJS karyawan: '.$this->rupiah($snapshot['bpjsKaryawan']),
            'Total potongan komponen: '.$this->rupiah($snapshot['totalPotongan']),
            'Gaji bersih: '.$this->rupiah($snapshot['totalGajiBersih']),
            '',
            'KONTRIBUSI PERUSAHAAN',
            'BPJS perusahaan: '.$this->rupiah($snapshot['bpjsPerusahaan']),
        );

        $wrappedLines = [];
        foreach ($lines as $line) {
            foreach (explode("\n", wordwrap($line, 82, "\n", true)) as $wrappedLine) {
                $wrappedLines[] = $this->encodeText($wrappedLine);
            }
        }

        $pageLines = array_chunk($wrappedLines, 38);
        $objects = [
            1 => '<< /Type /Catalog /Pages 2 0 R >>',
            3 => '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>',
        ];
        $pageReferences = [];
        $nextObjectId = 4;

        foreach ($pageLines as $pageIndex => $linesOnPage) {
            $pageObjectId = $nextObjectId++;
            $contentObjectId = $nextObjectId++;
            $pageReferences[] = $pageObjectId.' 0 R';
            $stream = '';

            foreach ($linesOnPage as $lineIndex => $line) {
                $fontSize = $pageIndex === 0 && $lineIndex === 0 ? 16 : 11;
                $y = 760 - ($lineIndex * 18);
                $escapedLine = str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $line);
                $stream .= "BT /F1 {$fontSize} Tf 50 {$y} Td ({$escapedLine}) Tj ET\n";
            }

            $objects[$pageObjectId] = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 612 792] /Resources << /Font << /F1 3 0 R >> >> /Contents '.$contentObjectId.' 0 R >>';
            $objects[$contentObjectId] = '<< /Length '.strlen($stream)." >>\nstream\n".$stream.'endstream';
        }

        $objects[2] = '<< /Type /Pages /Kids ['.implode(' ', $pageReferences).'] /Count '.count($pageReferences).' >>';
        ksort($objects);

        $pdf = "%PDF-1.4\n";
        $offsets = [0];
        foreach ($objects as $objectId => $objectBody) {
            $offsets[$objectId] = strlen($pdf);
            $pdf .= $objectId." 0 obj\n".$objectBody."\nendobj\n";
        }

        $xrefOffset = strlen($pdf);
        $pdf .= "xref\n0 ".(count($objects) + 1)."\n";
        $pdf .= "0000000000 65535 f \n";
        for ($objectId = 1; $objectId <= count($objects); $objectId++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$objectId]);
        }

        $pdf .= "trailer\n<< /Size ".(count($objects) + 1)." /Root 1 0 R >>\n";
        $pdf .= "startxref\n".$xrefOffset."\n%%EOF\n";

        return $pdf;
    }

    private function text(mixed $value): string
    {
        if (! is_string($value) && ! is_numeric($value)) {
            throw new InvalidArgumentException('Slip snapshot text values must be strings or numbers.');
        }

        $cleaned = preg_replace('/[\r\n\x00-\x1F]+/u', ' ', (string) $value);
        if ($cleaned === null) {
            throw new InvalidArgumentException('Slip snapshot text is not valid UTF-8.');
        }

        return trim($cleaned);
    }

    private function rupiah(mixed $amount): string
    {
        if (! is_numeric($amount)) {
            throw new InvalidArgumentException('Slip snapshot amount must be numeric.');
        }

        return 'Rp '.number_format((float) $amount, 2, ',', '.');
    }

    private function encodeText(string $text): string
    {
        $encoded = iconv('UTF-8', 'Windows-1252//TRANSLIT', $text);
        if ($encoded === false) {
            throw new RuntimeException('Unable to encode slip text for the PDF font.');
        }

        return $encoded;
    }
}
