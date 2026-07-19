<?php

namespace App\Services\SpreadsheetReaders;

use PhpOffice\PhpSpreadsheet\IOFactory;

class XlsxStudentReader implements SpreadsheetReaderInterface
{
    public function read(string $absolutePath): array
    {
        $reader = IOFactory::createReaderForFile($absolutePath);
        $reader->setReadDataOnly(true);

        $spreadsheet = $reader->load($absolutePath);
        $sheet = $spreadsheet->getActiveSheet();

        $headers = [];
        $rows = [];
        $highestRow = $sheet->getHighestDataRow();
        $highestColumn = $sheet->getHighestDataColumn();

        foreach ($sheet->getRowIterator(1, $highestRow) as $rowIndex => $sheetRow) {
            $cellIterator = $sheetRow->getCellIterator('A', $highestColumn);
            $cellIterator->setIterateOnlyExistingCells(false);

            $values = [];
            foreach ($cellIterator as $cell) {
                $values[] = $this->cellToString($cell->getValue());
            }

            if ($rowIndex === 1) {
                $headers = array_map(fn ($value) => trim((string) $value), $values);

                continue;
            }

            // ข้ามแถวว่างสนิท
            if (count(array_filter($values, fn ($v) => $v !== null && $v !== '')) === 0) {
                continue;
            }

            $rowNumber = $rowIndex - 1;
            $row = [];
            foreach ($headers as $index => $header) {
                $row[$header] = $values[$index] ?? null;
            }

            $rows[$rowNumber] = $row;
        }

        return ['headers' => $headers, 'rows' => $rows];
    }

    private function cellToString(mixed $value): ?string
    {
        if ($value === null) {
            return null;
        }

        if (is_float($value) || is_int($value)) {
            // เก็บเลขเต็มโดยไม่มีทศนิยม/scientific notation เพื่อรักษารูปแบบ student_code/room_number
            if (is_float($value) && floor($value) === $value) {
                return (string) (int) $value;
            }

            return rtrim(rtrim(sprintf('%.10F', $value), '0'), '.');
        }

        return trim((string) $value);
    }
}
