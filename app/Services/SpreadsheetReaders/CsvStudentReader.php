<?php

namespace App\Services\SpreadsheetReaders;

use RuntimeException;

class CsvStudentReader implements SpreadsheetReaderInterface
{
    public function read(string $absolutePath): array
    {
        $handle = fopen($absolutePath, 'rb');

        if ($handle === false) {
            throw new RuntimeException('Unable to open CSV file for reading.');
        }

        // ตัด UTF-8 BOM ถ้ามี เพื่อไม่ให้ header คอลัมน์แรกเพี้ยน
        $bom = fread($handle, 3);
        if ($bom !== "\xEF\xBB\xBF") {
            rewind($handle);
        }

        try {
            $headerLine = fgetcsv($handle);

            if ($headerLine === false || $headerLine === null) {
                return ['headers' => [], 'rows' => []];
            }

            $headers = array_map(fn ($value) => trim((string) $value), $headerLine);

            $rows = [];
            $rowNumber = 0;

            while (($line = fgetcsv($handle)) !== false) {
                $rowNumber++;

                // ข้ามแถวว่างสนิท (fgetcsv คืน [null] สำหรับบรรทัดเปล่า)
                if ($line === [null] || $line === []) {
                    continue;
                }

                $row = [];
                foreach ($headers as $index => $header) {
                    $row[$header] = isset($line[$index]) ? trim((string) $line[$index]) : null;
                }

                $rows[$rowNumber] = $row;
            }

            return ['headers' => $headers, 'rows' => $rows];
        } finally {
            fclose($handle);
        }
    }
}
