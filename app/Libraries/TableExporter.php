<?php

declare(strict_types=1);

namespace App\Libraries;

use CodeIgniter\HTTP\ResponseInterface;
use Dompdf\Dompdf;
use Dompdf\Options;
use RuntimeException;
use ZipArchive;

/**
 * Turns a titled table (headers + rows of scalar cells) into a CSV, XLSX or
 * PDF download, or a printable HTML page.
 *
 * Cells that are int/float are written as numbers in CSV/XLSX; strings are
 * written as text. Formula-like strings are neutralised against CSV/Excel
 * formula injection.
 */
final class TableExporter
{
    public const FORMATS = ['csv', 'xlsx', 'pdf', 'print'];

    /**
     * @param list<string>                       $headers
     * @param list<list<int|float|string|null>> $rows
     */
    public function __construct(
        private readonly string $title,
        private readonly array $headers,
        private readonly array $rows,
        private readonly string $subtitle = '',
    ) {
    }

    public function respond(string $format): ResponseInterface
    {
        $response = service('response');

        return match ($format) {
            'csv'   => $this->download($response, $this->csv(), 'csv', 'text/csv; charset=UTF-8'),
            'xlsx'  => $this->download($response, $this->xlsx(), 'xlsx', 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet'),
            'pdf'   => $this->download($response, $this->pdf(), 'pdf', 'application/pdf'),
            'print' => $response->setContentType('text/html')->setBody($this->html(true)),
            default => throw new RuntimeException('Unsupported export format.'),
        };
    }

    public function csv(): string
    {
        $out = fopen('php://temp', 'w+b');
        fwrite($out, "\xEF\xBB\xBF"); // BOM so Excel reads UTF-8 (₹, Bengali, Hindi)
        fputcsv($out, $this->headers, ',', '"', '');

        foreach ($this->rows as $row) {
            fputcsv($out, array_map(fn ($cell) => is_string($cell) ? $this->safeText($cell) : $cell, $row), ',', '"', '');
        }

        rewind($out);
        $csv = (string) stream_get_contents($out);
        fclose($out);

        return $csv;
    }

    public function xlsx(): string
    {
        $path = tempnam(WRITEPATH . 'cache', 'xlsx');
        $zip  = new ZipArchive();

        if ($path === false || $zip->open($path, ZipArchive::OVERWRITE) !== true) {
            throw new RuntimeException('Cannot create spreadsheet.');
        }

        $zip->addFromString('[Content_Types].xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Types xmlns="http://schemas.openxmlformats.org/package/2006/content-types">'
            . '<Default Extension="rels" ContentType="application/vnd.openxmlformats-package.relationships+xml"/>'
            . '<Default Extension="xml" ContentType="application/xml"/>'
            . '<Override PartName="/xl/workbook.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.sheet.main+xml"/>'
            . '<Override PartName="/xl/worksheets/sheet1.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.worksheet+xml"/>'
            . '<Override PartName="/xl/styles.xml" ContentType="application/vnd.openxmlformats-officedocument.spreadsheetml.styles+xml"/>'
            . '</Types>');
        $zip->addFromString('_rels/.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/officeDocument" Target="xl/workbook.xml"/>'
            . '</Relationships>');
        $zip->addFromString('xl/workbook.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<workbook xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main" xmlns:r="http://schemas.openxmlformats.org/officeDocument/2006/relationships">'
            . '<sheets><sheet name="' . $this->xml($this->sheetName()) . '" sheetId="1" r:id="rId1"/></sheets></workbook>');
        $zip->addFromString('xl/_rels/workbook.xml.rels', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<Relationships xmlns="http://schemas.openxmlformats.org/package/2006/relationships">'
            . '<Relationship Id="rId1" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/worksheet" Target="worksheets/sheet1.xml"/>'
            . '<Relationship Id="rId2" Type="http://schemas.openxmlformats.org/officeDocument/2006/relationships/styles" Target="styles.xml"/>'
            . '</Relationships>');
        // Style 1 = bold header with a light fill.
        $zip->addFromString('xl/styles.xml', '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<styleSheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<fonts count="2"><font><sz val="11"/><name val="Calibri"/></font><font><b/><sz val="11"/><name val="Calibri"/></font></fonts>'
            . '<fills count="3"><fill><patternFill patternType="none"/></fill><fill><patternFill patternType="gray125"/></fill>'
            . '<fill><patternFill patternType="solid"><fgColor rgb="FFE8F1EC"/><bgColor indexed="64"/></patternFill></fill></fills>'
            . '<borders count="1"><border><left/><right/><top/><bottom/><diagonal/></border></borders>'
            . '<cellStyleXfs count="1"><xf numFmtId="0" fontId="0" fillId="0" borderId="0"/></cellStyleXfs>'
            . '<cellXfs count="2"><xf numFmtId="0" fontId="0" fillId="0" borderId="0" xfId="0"/>'
            . '<xf numFmtId="0" fontId="1" fillId="2" borderId="0" xfId="0" applyFont="1" applyFill="1"/></cellXfs>'
            . '</styleSheet>');
        $zip->addFromString('xl/worksheets/sheet1.xml', $this->sheetXml());
        $zip->close();

        $data = (string) file_get_contents($path);
        @unlink($path);

        return $data;
    }

    public function pdf(): string
    {
        // Hardened PHP builds refuse PCRE JIT memory; dompdf's regexes would
        // then raise a warning (an exception under CodeIgniter). JIT only
        // speeds things up, so turn it off for this render.
        ini_set('pcre.jit', '0');

        $options = new Options();
        $options->set('defaultFont', 'DejaVu Sans');
        $options->set('isRemoteEnabled', false);
        $options->set('chroot', FCPATH);

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($this->html(false), 'UTF-8');
        $dompdf->setPaper('A4', count($this->headers) > 6 ? 'landscape' : 'portrait');
        $dompdf->render();

        return (string) $dompdf->output();
    }

    public function html(bool $forPrint): string
    {
        return view('exports/table', [
            'title'    => $this->title,
            'subtitle' => $this->subtitle,
            'headers'  => $this->headers,
            'rows'     => $this->rows,
            'forPrint' => $forPrint,
        ]);
    }

    private function download(ResponseInterface $response, string $body, string $ext, string $mime): ResponseInterface
    {
        $name = $this->fileName() . '.' . $ext;

        return $response
            ->setHeader('Content-Type', $mime)
            ->setHeader('Content-Disposition', 'attachment; filename="' . $name . '"')
            ->setHeader('Cache-Control', 'no-store')
            ->setBody($body);
    }

    private function sheetXml(): string
    {
        $xml = '<?xml version="1.0" encoding="UTF-8" standalone="yes"?>'
            . '<worksheet xmlns="http://schemas.openxmlformats.org/spreadsheetml/2006/main">'
            . '<sheetViews><sheetView workbookViewId="0"><pane ySplit="1" topLeftCell="A2" activePane="bottomLeft" state="frozen"/></sheetView></sheetViews>'
            . '<cols>';

        foreach ($this->headers as $i => $header) {
            $width = max(8, min(50, mb_strlen($header) + 4));

            foreach (array_slice($this->rows, 0, 200) as $row) {
                $width = max($width, min(50, mb_strlen((string) ($row[$i] ?? '')) + 2));
            }

            $xml .= '<col min="' . ($i + 1) . '" max="' . ($i + 1) . '" width="' . $width . '" customWidth="1"/>';
        }

        $xml .= '</cols><sheetData>';
        $xml .= $this->rowXml(1, $this->headers, 1);

        foreach ($this->rows as $r => $row) {
            $xml .= $this->rowXml($r + 2, $row, 0);
        }

        return $xml . '</sheetData></worksheet>';
    }

    /**
     * @param list<int|float|string|null> $cells
     */
    private function rowXml(int $rowNumber, array $cells, int $style): string
    {
        $xml = '<row r="' . $rowNumber . '">';

        foreach (array_values($cells) as $col => $cell) {
            $ref = self::column($col) . $rowNumber;
            $s   = $style > 0 ? ' s="' . $style . '"' : '';

            if (is_int($cell) || is_float($cell)) {
                $xml .= '<c r="' . $ref . '"' . $s . '><v>' . $cell . '</v></c>';
            } elseif ($cell !== null && $cell !== '') {
                $xml .= '<c r="' . $ref . '"' . $s . ' t="inlineStr"><is><t xml:space="preserve">' . $this->xml($this->safeText((string) $cell)) . '</t></is></c>';
            }
        }

        return $xml . '</row>';
    }

    public static function column(int $index): string
    {
        $name = '';

        for ($n = $index + 1; $n > 0; $n = intdiv($n - 1, 26)) {
            $name = chr(65 + (($n - 1) % 26)) . $name;
        }

        return $name;
    }

    private function xml(string $text): string
    {
        // Strip control characters that are illegal in XML 1.0.
        $text = (string) preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/u', '', $text);

        return htmlspecialchars($text, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }

    /**
     * Prefix values a spreadsheet would run as a formula (=, +, -, @, tab, CR).
     */
    private function safeText(string $text): string
    {
        if ($text !== '' && in_array($text[0], ['=', '+', '-', '@', "\t", "\r"], true) && ! is_numeric($text)) {
            return "'" . $text;
        }

        return $text;
    }

    private function sheetName(): string
    {
        $name = trim((string) preg_replace('/[\\\\\/\?\*\[\]:]/', ' ', $this->title));

        return mb_substr($name !== '' ? $name : 'Sheet1', 0, 31);
    }

    private function fileName(): string
    {
        $slug = strtolower(trim((string) preg_replace('/[^A-Za-z0-9]+/', '-', $this->title), '-'));

        return ($slug !== '' ? $slug : 'export') . '-' . date('Ymd-His');
    }
}
