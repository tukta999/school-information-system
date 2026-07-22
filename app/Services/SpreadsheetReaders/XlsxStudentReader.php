<?php

namespace App\Services\SpreadsheetReaders;

use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\IOFactory;

class XlsxStudentReader implements SpreadsheetReaderInterface
{
    private const PROMOTION_SHEET_NAME = 'เลื่อนชั้น';

    public function read(string $absolutePath): array
    {
        $reader = IOFactory::createReaderForFile($absolutePath);
        // Number formats are required to preserve codes entered as 00123 or formatted with 00000.
        $reader->setReadDataOnly(false);

        $spreadsheet = $reader->load($absolutePath);
        $sheet = $spreadsheet->getSheetByName(self::PROMOTION_SHEET_NAME)
            ?? $spreadsheet->getActiveSheet();

        $headers = [];
        $rows = [];
        $highestRow = $sheet->getHighestDataRow();
        $highestColumn = $sheet->getHighestDataColumn();

        foreach ($sheet->getRowIterator(1, $highestRow) as $rowIndex => $sheetRow) {
            $cellIterator = $sheetRow->getCellIterator('A', $highestColumn);
            $cellIterator->setIterateOnlyExistingCells(false);

            $values = [];
            foreach ($cellIterator as $cell) {
                $values[] = $this->cellToString($cell);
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

    private function cellToString(Cell $cell): ?string
    {
        $value = $cell->getValue();

        if ($value === null) {
            return null;
        }

        if (is_float($value) || is_int($value)) {
            $formattedValue = trim($cell->getFormattedValue());

            if (preg_match('/^\d+$/', $formattedValue)) {
                return $formattedValue;
            }

            if (is_float($value) && floor($value) === $value) {
                return (string) (int) $value;
            }

            return rtrim(rtrim(sprintf('%.10F', $value), '0'), '.');
        }

        return trim((string) $value);
    }
}
