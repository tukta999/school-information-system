<?php

namespace Tests\Unit;

use App\Services\SpreadsheetReaders\XlsxStudentReader;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PHPUnit\Framework\TestCase;

class XlsxStudentReaderTest extends TestCase
{
    private array $temporaryFiles = [];

    protected function tearDown(): void
    {
        foreach ($this->temporaryFiles as $path) {
            if (is_file($path)) {
                unlink($path);
            }
        }

        parent::tearDown();
    }

    public function test_numeric_student_code_preserves_leading_zeros_from_number_format(): void
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->fromArray([
            ['student_code', 'prefix', 'first_name', 'last_name', 'grade_level', 'room_number'],
            [123, 'เด็กชาย', 'สมชาย', 'ใจดี', 1, 1],
        ]);
        $sheet->getStyle('A2')->getNumberFormat()->setFormatCode('00000');

        $path = tempnam(sys_get_temp_dir(), 'student-reader-');
        $this->temporaryFiles[] = $path;
        (new Xlsx($spreadsheet))->save($path);

        $result = (new XlsxStudentReader)->read($path);

        $this->assertSame('00123', $result['rows'][1]['student_code']);
    }
}
