<?php

namespace App\Services\SpreadsheetReaders;

interface SpreadsheetReaderInterface
{
    /**
     * อ่านไฟล์และคืนค่าเป็น header row (แถวแรก) กับ data rows ที่เหลือ
     * key ของ 'rows' คือเลขแถวข้อมูล (แถวแรกหลัง header = 1) เพื่อให้ตรงกับ
     * row_number ที่จะบันทึกใน student_import_rows
     *
     * @return array{headers: array<int, string>, rows: array<int, array<string, string|null>>}
     */
    public function read(string $absolutePath): array;
}
