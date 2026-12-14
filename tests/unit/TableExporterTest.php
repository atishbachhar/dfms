<?php

declare(strict_types=1);

use App\Libraries\TableExporter;
use CodeIgniter\Test\CIUnitTestCase;

/**
 * @internal
 */
final class TableExporterTest extends CIUnitTestCase
{
    public function testColumnLetters(): void
    {
        $this->assertSame('A', TableExporter::column(0));
        $this->assertSame('Z', TableExporter::column(25));
        $this->assertSame('AA', TableExporter::column(26));
        $this->assertSame('AZ', TableExporter::column(51));
        $this->assertSame('BA', TableExporter::column(52));
    }

    public function testCsvNeutralisesFormulasButKeepsNumbers(): void
    {
        $csv = (new TableExporter('T', ['A', 'B'], [[1, '=HYPERLINK("x")'], [2, '-5'], [3, '+cmd'], [4.5, 'plain']]))->csv();
        $lines = explode("\n", trim(substr($csv, 3))); // skip BOM

        $this->assertSame('A,B', $lines[0]);
        $this->assertStringStartsWith("1,\"'=HYPERLINK", $lines[1]);
        $this->assertSame('2,-5', $lines[2]);       // numeric text is not a formula
        $this->assertSame("3,'+cmd", $lines[3]);
        $this->assertSame('4.5,plain', $lines[4]);
    }

    public function testXlsxIsAValidWorkbook(): void
    {
        $data = (new TableExporter('Stock on hand', ['SL', 'Name', 'Value'], [[1, 'Feed & <mix>', 12.5]]))->xlsx();
        $path = tempnam(sys_get_temp_dir(), 'x');
        file_put_contents($path, $data);

        $zip = new ZipArchive();
        $this->assertTrue($zip->open($path));
        $sheet = (string) $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();
        unlink($path);

        $xml = simplexml_load_string($sheet);
        $this->assertNotFalse($xml, 'sheet XML must parse');
        $this->assertStringContainsString('Feed &amp; &lt;mix&gt;', $sheet);
        $this->assertStringContainsString('<c r="C2"><v>12.5</v></c>', $sheet);
    }
}
