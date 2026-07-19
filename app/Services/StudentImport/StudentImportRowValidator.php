<?php

namespace App\Services\StudentImport;

use App\Models\StudentEnrollment;

class StudentImportRowValidator
{
    public const REQUIRED_HEADERS = [
        'student_code',
        'prefix',
        'first_name',
        'last_name',
        'grade_level',
        'room_number',
    ];

    public const OPTIONAL_HEADERS = [
        'student_number',
        'status',
    ];

    public const ALLOWED_HEADERS = [
        ...self::REQUIRED_HEADERS,
        ...self::OPTIONAL_HEADERS,
    ];

    public const MIN_GRADE_LEVEL = 1;

    public const MAX_GRADE_LEVEL = 6;

    public const MIN_ROOM_NUMBER = 1;

    public const MAX_ROOM_NUMBER = 99;

    /**
     * @return array<int, string> รายการ error ของ header ทั้งไฟล์ (ว่างแปลว่า header ผ่าน)
     */
    public function validateHeaders(array $headers): array
    {
        $errors = [];

        $missing = array_diff(self::REQUIRED_HEADERS, $headers);
        if (! empty($missing)) {
            $errors[] = 'Missing required column(s): '.implode(', ', $missing);
        }

        $unknown = array_diff($headers, self::ALLOWED_HEADERS);
        if (! empty($unknown)) {
            $errors[] = 'Unknown column(s): '.implode(', ', $unknown);
        }

        return $errors;
    }

    /**
     * ตรวจทุกแถวของไฟล์ รวม cross-row checks (duplicate student_code, duplicate student_number ต่อห้อง)
     *
     * @param  array<int, array<string, string|null>>  $rows  key คือ row_number
     * @return array<int, array{errors: array<int, string>, normalized: array<string, mixed>|null}>
     */
    public function validateRows(array $rows): array
    {
        $seenCodes = [];
        $seenNumbersByClass = [];

        $result = [];

        foreach ($rows as $rowNumber => $row) {
            $errors = [];
            $normalized = $this->normalize($row);

            $studentCode = $normalized['student_code'];
            $firstName = $normalized['first_name'];
            $lastName = $normalized['last_name'];
            $prefix = $normalized['prefix'];
            $gradeLevel = $normalized['grade_level'];
            $roomNumber = $normalized['room_number'];
            $studentNumber = $normalized['student_number'];
            $status = $normalized['status'];

            if ($studentCode === null || $studentCode === '') {
                $errors[] = 'student_code is required.';
            } else {
                if (isset($seenCodes[$studentCode])) {
                    $errors[] = "Duplicate student_code '{$studentCode}' within file (also on row {$seenCodes[$studentCode]}).";
                } else {
                    $seenCodes[$studentCode] = $rowNumber;
                }
            }

            if ($prefix === null || $prefix === '') {
                $errors[] = 'prefix is required.';
            }

            if ($firstName === null || $firstName === '') {
                $errors[] = 'first_name is required.';
            }

            if ($lastName === null || $lastName === '') {
                $errors[] = 'last_name is required.';
            }

            if ($gradeLevel === null) {
                $errors[] = 'grade_level is required.';
            } elseif ($gradeLevel < self::MIN_GRADE_LEVEL || $gradeLevel > self::MAX_GRADE_LEVEL) {
                $errors[] = 'grade_level must be between 1 and 6.';
            }

            if ($roomNumber === null) {
                $errors[] = 'room_number is required.';
            } elseif ($roomNumber < self::MIN_ROOM_NUMBER || $roomNumber > self::MAX_ROOM_NUMBER) {
                $errors[] = 'room_number must be between 1 and 99.';
            }

            if ($normalized['student_number_raw'] !== null && $studentNumber === null) {
                $errors[] = 'student_number must be a positive integer.';
            } elseif ($studentNumber !== null && $studentNumber <= 0) {
                $errors[] = 'student_number must be greater than 0.';
            } elseif ($studentNumber !== null && $gradeLevel !== null && $roomNumber !== null) {
                $classKey = "{$gradeLevel}-{$roomNumber}-{$studentNumber}";
                if (isset($seenNumbersByClass[$classKey])) {
                    $errors[] = "Duplicate student_number '{$studentNumber}' within the same class (also on row {$seenNumbersByClass[$classKey]}).";
                } else {
                    $seenNumbersByClass[$classKey] = $rowNumber;
                }
            }

            if (! in_array($status, StudentEnrollment::ALLOWED_STATUSES, true)) {
                $errors[] = "status must be one of: ".implode(', ', StudentEnrollment::ALLOWED_STATUSES).'.';
            }

            $result[$rowNumber] = [
                'errors' => $errors,
                'normalized' => empty($errors) ? $normalized : null,
            ];
        }

        return $result;
    }

    /**
     * ตัดช่องว่างหัวท้ายทุก field แต่รักษา student_code เป็น string (เลขศูนย์นำหน้า)
     * แปลง grade_level/room_number/student_number เป็น int เมื่อเป็นตัวเลขที่ถูกต้อง
     */
    private function normalize(array $row): array
    {
        $trim = fn ($value) => $value === null ? null : trim((string) $value);

        $studentCode = $trim($row['student_code'] ?? null);
        $gradeLevelRaw = $trim($row['grade_level'] ?? null);
        $roomNumberRaw = $trim($row['room_number'] ?? null);
        $studentNumberRaw = $trim($row['student_number'] ?? null);
        $statusRaw = $trim($row['status'] ?? null);

        return [
            'student_code' => $studentCode,
            'prefix' => $trim($row['prefix'] ?? null),
            'first_name' => $trim($row['first_name'] ?? null),
            'last_name' => $trim($row['last_name'] ?? null),
            'grade_level' => $this->toInt($gradeLevelRaw),
            'room_number' => $this->toInt($roomNumberRaw),
            'student_number' => $this->toInt($studentNumberRaw),
            'student_number_raw' => ($studentNumberRaw === null || $studentNumberRaw === '') ? null : $studentNumberRaw,
            'status' => ($statusRaw === null || $statusRaw === '') ? StudentEnrollment::STATUS_ENROLLED : $statusRaw,
        ];
    }

    private function toInt(?string $value): ?int
    {
        if ($value === null || $value === '' || ! ctype_digit($value)) {
            return null;
        }

        return (int) $value;
    }
}
