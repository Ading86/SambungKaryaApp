<?php

namespace App\Services;

use Illuminate\Support\Collection;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Layanan ekspor tabel serbaguna ke format CSV, Excel (.xlsx), dan PDF (.pdf)
 * tanpa ketergantungan ekstensi ZipArchive atau library pihak ketiga.
 */
class TabularExportService
{
    /**
     * @param  array<int, string>  $headers
     * @param  iterable<int, array<int, mixed>>  $rows
     */
    public function download(string $title, string $filenameBase, array $headers, iterable $rows, string $format = 'csv'): Response
    {
        $format = in_array($format, ['csv', 'xlsx', 'pdf'], true) ? $format : 'csv';
        $rowList = $rows instanceof Collection ? $rows->values()->all() : iterator_to_array($rows, false);
        $stamp = now()->format('Ymd');

        return match ($format) {
            'xlsx' => $this->downloadXlsx($title, "{$filenameBase}-{$stamp}.xlsx", $headers, $rowList),
            'pdf' => $this->downloadPdf($title, "{$filenameBase}-{$stamp}.pdf", $headers, $rowList),
            default => $this->downloadCsv("{$filenameBase}-{$stamp}.csv", $headers, $rowList),
        };
    }

    /**
     * @param  array<int, string>  $headers
     * @param  array<int, array<int, mixed>>  $rows
     */
    private function downloadCsv(string $filename, array $headers, array $rows): StreamedResponse
    {
        return response()->streamDownload(function () use ($headers, $rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            fputcsv($out, $headers);
            foreach ($rows as $row) {
                fputcsv($out, array_map(fn ($v) => $this->sanitizeFormula($this->stringify($v)), $row));
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    /**
     * @param  array<int, string>  $headers
     * @param  array<int, array<int, mixed>>  $rows
     */
    private function downloadXlsx(string $title, string $filename, array $headers, array $rows): Response
    {
        $colCount = max(1, count($headers));
        $widths = array_fill(0, $colCount, 12);
        foreach ($headers as $idx => $h) {
            $widths[$idx] = max($widths[$idx], min(44, mb_strlen((string) $h) + 4));
        }
        foreach ($rows as $r) {
            foreach ($r as $idx => $val) {
                if ($idx < $colCount) {
                    $widths[$idx] = max($widths[$idx], min(44, mb_strlen($this->stringify($val)) + 3));
                }
            }
        }

        $colsXml = '';
        foreach ($widths as $idx => $w) {
            $n = $idx + 1;
            $colsXml .= '<col min="'.$n.'" max="'.$n.'" width="'.$w.'" customWidth="1"/>';
        }

        $sheetRows = $this->xlsxRow(1, $headers, 1, true);
        foreach ($rows as $rIndex => $r) {
            $sheetRows .= $this->xlsxRow($rIndex + 2, $r, 0, false);
        }

        $lastCol = $this->colLetter($colCount - 1);
        $lastRow = count($rows) + 1;

        $files = [
            '[Content_Types].xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                .'<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
                .'<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
                .'<Default Extension="xml" ContentType="application/xml"/>'
                .'<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
                .'<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
                .'<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
                .'</Types>',
            '_rels/.rels' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
                .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
                .'</Relationships>',
            'xl/workbook.xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                .'<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
                .'<sheets><sheet name="'.$this->xmlEsc(mb_substr($title, 0, 31)).'" sheetId="1" r:id="rId1"/></sheets>'
                .'</workbook>',
            'xl/_rels/workbook.xml.rels' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                .'<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
                .'<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
                .'<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
                .'</Relationships>',
            'xl/styles.xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                .'<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
                .'<fonts count="2">'
                .'<font><sz val="10"/><color rgb="FF0F3B2B"/><name val="Calibri"/></font>'
                .'<font><b/><sz val="10"/><color rgb="FFFFFFFF"/><name val="Calibri"/></font>'
                .'</fonts>'
                .'<fills count="3">'
                .'<fill><patternFill patternType="none"/></fill>'
                .'<fill><patternFill patternType="gray125"/></fill>'
                .'<fill><patternFill patternType="solid"><fgColor rgb="FF14573F"/></patternFill></fill>'
                .'</fills>'
                .'<borders count="2">'
                .'<border><left style="thin"><color rgb="FFE2EAE5"/></left><right style="thin"><color rgb="FFE2EAE5"/></right><top style="thin"><color rgb="FFE2EAE5"/></top><bottom style="thin"><color rgb="FFE2EAE5"/></bottom></border>'
                .'<border><left style="thin"><color rgb="FF14573F"/></left><right style="thin"><color rgb="FF14573F"/></right><top style="thin"><color rgb="FF14573F"/></top><bottom style="thin"><color rgb="FF14573F"/></bottom></border>'
                .'</borders>'
                .'<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
                .'<cellXfs count="2">'
                .'<xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0" applyBorder="1" applyAlignment="1"><alignment vertical="center" wrapText="1"/></xf>'
                .'<xf numFmtId="0" fontId="1" fillId="2" borderId="1" xfId="0" applyFont="1" applyFill="1" applyBorder="1" applyAlignment="1"><alignment vertical="center" horizontal="left"/></xf>'
                .'</cellXfs>'
                .'</styleSheet>',
            'xl/worksheets/sheet1.xml' => '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
                .'<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
                .'<dimension ref="A1:'.$lastCol.$lastRow.'"/>'
                .'<sheetViews><sheetView workbookViewId="0"><pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews>'
                .'<cols>'.$colsXml.'</cols>'
                .'<sheetData>'.$sheetRows.'</sheetData>'
                .'</worksheet>',
        ];

        $zipBinary = $this->buildZip($files);

        return response($zipBinary, 200, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            'Cache-Control' => 'max-age=0',
        ]);
    }

    /**
     * @param  array<int, mixed>  $values
     */
    private function xlsxRow(int $rowNum, array $values, int $style, bool $isHeader): string
    {
        $xml = '<row r="'.$rowNum.'"'.($isHeader ? ' ht="24" customHeight="1"' : '').'>';
        foreach (array_values($values) as $colIndex => $val) {
            $ref = $this->colLetter($colIndex).$rowNum;
            if (! $isHeader && (is_int($val) || is_float($val))) {
                $xml .= '<c r="'.$ref.'" s="'.$style.'" t="n"><v>'.$val.'</v></c>';
            } else {
                $str = $this->sanitizeFormula($this->stringify($val));
                $xml .= '<c r="'.$ref.'" s="'.$style.'" t="inlineStr"><is><t xml:space="preserve">'.$this->xmlEsc($str).'</t></is></c>';
            }
        }

        return $xml.'</row>';
    }

    private function colLetter(int $index): string
    {
        $letter = '';
        $n = $index;
        while ($n >= 0) {
            $letter = chr(65 + ($n % 26)).$letter;
            $n = intdiv($n, 26) - 1;
        }

        return $letter;
    }

    /**
     * Bangun arsip ZIP standar (PKZIP) murni dengan gzdeflate agar tidak bergantung ext-zip.
     *
     * @param  array<string, string>  $files
     */
    private function buildZip(array $files): string
    {
        $data = '';
        $central = '';
        $offset = 0;
        $count = 0;
        $dosTime = ((int) date('H') << 11) | ((int) date('i') << 5) | ((int) date('s') >> 1);
        $dosDate = (((max(1980, (int) date('Y')) - 1980) << 9) | ((int) date('n') << 5) | (int) date('j'));

        foreach ($files as $name => $content) {
            $uncompLen = strlen($content);
            $crc = crc32($content);
            $comp = gzdeflate($content, 6);
            $compLen = strlen($comp);
            $nameLen = strlen($name);

            $localHeader = pack('VvvvvvVVVvv', 0x04034B50, 20, 0, 8, $dosTime, $dosDate, $crc, $compLen, $uncompLen, $nameLen, 0)
                .$name;
            $data .= $localHeader.$comp;

            $central .= pack('VvvvvvvVVVvvvvvVV', 0x02014B50, 20, 20, 0, 8, $dosTime, $dosDate, $crc, $compLen, $uncompLen, $nameLen, 0, 0, 0, 0, 0, $offset)
                .$name;

            $offset += strlen($localHeader) + $compLen;
            $count++;
        }

        $eocd = pack('VvvvvVVv', 0x06054B50, 0, 0, $count, $count, strlen($central), $offset, 0);

        return $data.$central.$eocd;
    }

    /**
     * Bangun dokumen PDF Landscape A4 murni dengan tabel terpaginasi otomatis.
     *
     * @param  array<int, string>  $headers
     * @param  array<int, array<int, mixed>>  $rows
     */
    private function downloadPdf(string $title, string $filename, array $headers, array $rows): Response
    {
        $pageW = 841.89;
        $pageH = 595.28;
        $marginX = 32.0;
        $usableW = $pageW - ($marginX * 2);
        $colWidths = $this->computePdfColumnWidths($headers, $rows, $usableW);
        $printedAt = now()->translatedFormat('j M Y, H:i');

        $pages = [];
        $stream = '';
        $y = 0.0;

        $startPage = function () use (&$stream, &$y, $pageW, $pageH, $marginX, $usableW, $title, $printedAt, $headers, $colWidths, $rows) {
            $stream = '';
            // Banner header atas berwarna hijau hutan (#14573F)
            $bannerY = $pageH - 68;
            $stream .= "0.078 0.341 0.247 rg {$marginX} {$bannerY} {$usableW} 40 re f\n";
            $stream .= 'BT /F2 13 Tf 1 1 1 rg '.($marginX + 14).' '.($bannerY + 18).' Td ('.$this->pdfEsc('SambungKarya - '.$title).") Tj ET\n";
            $meta = 'Dicetak: '.$printedAt.' | Total: '.count($rows).' baris';
            $metaX = $pageW - $marginX - 14 - (strlen($meta) * 4.2);
            $stream .= "BT /F1 8.5 Tf 0.85 0.94 0.90 rg {$metaX} ".($bannerY + 18).' Td ('.$this->pdfEsc($meta).") Tj ET\n";

            // Baris header tabel
            $y = $bannerY - 8;
            $headerH = 22.0;
            $stream .= '0.906 0.953 0.933 rg '.$marginX.' '.($y - $headerH)." {$usableW} {$headerH} re f\n";
            $stream .= "0.078 0.341 0.247 RG 0.8 w {$marginX} ".($y - $headerH).' m '.($marginX + $usableW).' '.($y - $headerH)." l S\n";
            $cx = $marginX;
            foreach ($headers as $idx => $h) {
                $cw = $colWidths[$idx];
                $maxChars = max(4, (int) floor(($cw - 10) / 4.6));
                $label = mb_strimwidth($this->stringify($h), 0, $maxChars, '..');
                $stream .= 'BT /F2 8.5 Tf 0.059 0.231 0.169 rg '.($cx + 5).' '.($y - 14).' Td ('.$this->pdfEsc($label).") Tj ET\n";
                $cx += $cw;
            }
            $y -= $headerH;
        };

        $startPage();

        if ($rows === []) {
            $stream .= 'BT /F1 10 Tf 0.318 0.400 0.361 rg '.$marginX.' '.($y - 26).' Td ('.$this->pdfEsc('Tidak ada data untuk diekspor.').") Tj ET\n";
            $pages[] = $stream;
        } else {
            foreach ($rows as $rowIndex => $row) {
                $wrappedCells = [];
                $maxLines = 1;
                foreach ($headers as $idx => $unused) {
                    $cw = $colWidths[$idx];
                    $maxChars = max(6, (int) floor(($cw - 10) / 4.25));
                    $lines = $this->wrapLines($this->stringify($row[$idx] ?? ''), $maxChars, 4);
                    $wrappedCells[$idx] = $lines;
                    $maxLines = max($maxLines, count($lines));
                }

                $rowH = ($maxLines * 10.5) + 8.0;
                if (($y - $rowH) < 42.0) {
                    $pages[] = $stream;
                    $startPage();
                }

                $rowBottom = $y - $rowH;
                if ($rowIndex % 2 === 1) {
                    $stream .= "1.000 0.976 0.945 rg {$marginX} {$rowBottom} {$usableW} {$rowH} re f\n";
                }
                $stream .= "0.886 0.918 0.898 RG 0.4 w {$marginX} {$rowBottom} m ".($marginX + $usableW)." {$rowBottom} l S\n";

                $cx = $marginX;
                foreach ($wrappedCells as $idx => $lines) {
                    foreach ($lines as $li => $lineText) {
                        $ty = $y - 12.0 - ($li * 10.5);
                        $stream .= 'BT /F1 8 Tf 0.059 0.231 0.169 rg '.($cx + 5)." {$ty} Td (".$this->pdfEsc($lineText).") Tj ET\n";
                    }
                    $cx += $colWidths[$idx];
                }
                $y = $rowBottom;
            }
            $pages[] = $stream;
        }

        // Tambahkan nomor halaman di footer setiap halaman
        $totalPages = count($pages);
        foreach ($pages as $pi => &$pageStream) {
            $pageNumText = 'Halaman '.($pi + 1).' dari '.$totalPages;
            $pageStream .= 'BT /F1 8 Tf 0.318 0.400 0.361 rg '.$marginX.' 18 Td ('.$this->pdfEsc('SambungKarya - Laporan Ekspor Data Admin').") Tj ET\n";
            $rightX = $pageW - $marginX - (strlen($pageNumText) * 4.0);
            $pageStream .= "BT /F1 8 Tf 0.318 0.400 0.361 rg {$rightX} 18 Td (".$this->pdfEsc($pageNumText).") Tj ET\n";
        }
        unset($pageStream);

        $pdfBinary = $this->assemblePdf($pages, $pageW, $pageH);

        return response($pdfBinary, 200, [
            'Content-Type' => 'application/pdf',
            'Content-Disposition' => 'attachment; filename="'.$filename.'"',
            'Cache-Control' => 'max-age=0',
        ]);
    }

    /**
     * @param  array<int, string>  $headers
     * @param  array<int, array<int, mixed>>  $rows
     * @return array<int, float>
     */
    private function computePdfColumnWidths(array $headers, array $rows, float $usableW): array
    {
        $weights = [];
        $sample = array_slice($rows, 0, 50);
        foreach ($headers as $idx => $h) {
            $len = max(6, mb_strlen((string) $h));
            foreach ($sample as $r) {
                $len = max($len, mb_strlen($this->stringify($r[$idx] ?? '')));
            }
            $weights[$idx] = min(38, $len);
        }

        $sum = max(1, array_sum($weights));
        $widths = [];
        foreach ($weights as $idx => $w) {
            $widths[$idx] = round(($w / $sum) * $usableW, 2);
        }

        return $widths;
    }

    /** @return array<int, string> */
    private function wrapLines(string $text, int $maxChars, int $maxLines): array
    {
        $clean = preg_replace('/\s+/u', ' ', trim($text)) ?? '';
        if ($clean === '') {
            return ['-'];
        }

        $wrapped = explode("\n", wordwrap($clean, $maxChars, "\n", true));
        if (count($wrapped) <= $maxLines) {
            return $wrapped;
        }

        $kept = array_slice($wrapped, 0, $maxLines);
        $kept[$maxLines - 1] = mb_strimwidth($kept[$maxLines - 1], 0, max(3, $maxChars - 2), '..');

        return $kept;
    }

    /** @param array<int, string> $pageStreams */
    private function assemblePdf(array $pageStreams, float $pageW, float $pageH): string
    {
        $objects = [];
        $objects[1] = '<< /Type /Catalog /Pages 2 0 R >>';
        $objects[3] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>';
        $objects[4] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>';

        $kids = [];
        $nextId = 5;
        foreach ($pageStreams as $stream) {
            $pageId = $nextId++;
            $contentId = $nextId++;
            $kids[] = "{$pageId} 0 R";
            $objects[$pageId] = "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 {$pageW} {$pageH}] /Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents {$contentId} 0 R >>";
            $objects[$contentId] = '<< /Length '.strlen($stream)." >>\nstream\n".$stream."endstream";
        }
        $objects[2] = '<< /Type /Pages /Kids ['.implode(' ', $kids).'] /Count '.count($kids).' >>';

        ksort($objects);
        $pdf = "%PDF-1.4\n";
        $offsets = [0 => 0];
        foreach ($objects as $id => $body) {
            $offsets[$id] = strlen($pdf);
            $pdf .= "{$id} 0 obj\n{$body}\nendobj\n";
        }

        $xrefOffset = strlen($pdf);
        $totalObjs = count($objects) + 1;
        $pdf .= "xref\n0 {$totalObjs}\n0000000000 65535 f \n";
        for ($i = 1; $i < $totalObjs; $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
        }
        $pdf .= "trailer\n<< /Size {$totalObjs} /Root 1 0 R >>\nstartxref\n{$xrefOffset}\n%%EOF";

        return $pdf;
    }

    private function pdfEsc(string $text): string
    {
        $latin = @iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $text);
        if ($latin === false) {
            $latin = preg_replace('/[^\x20-\x7E]/', ' ', $text) ?? '';
        }

        return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $latin);
    }

    private function xmlEsc(string $text): string
    {
        return htmlspecialchars($text, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    private function stringify(mixed $value): string
    {
        if ($value instanceof \DateTimeInterface) {
            return $value->format('Y-m-d H:i:s');
        }
        if (is_bool($value)) {
            return $value ? 'ya' : 'tidak';
        }

        return (string) ($value ?? '');
    }

    private function sanitizeFormula(string $value): string
    {
        return preg_match('/^[=+\-@]/', $value) ? "'".$value : $value;
    }
}
