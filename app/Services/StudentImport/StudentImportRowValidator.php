<?php

namespace App\Services\StudentImport;

use App\Models\ClassGroup;
use App\Models\Student;
use App\Models\StudentEnrollment;

class StudentImportRowValidator
{
    public const REQUIRED_HEADERS = [
        'student_code',
        'prefix',
        'first_name',
        'last_name',
        'class_code',
        'student_number',
    ];

    public const OPTIONAL_HEADERS = [
        'gender',
        'status',
    ];

    public const TEMPLATE_HEADERS = [
        'student_code',
        'prefix',
        'gender',
        'first_name',
        'last_name',
        'class_code',
        'student_number',
        'status',
    ];

    public const LEGACY_CLASS_HEADERS = [
        'grade_level',
        'room_number',
    ];

    public const ALLOWED_HEADERS = [
        ...self::REQUIRED_HEADERS,
        ...self::OPTIONAL_HEADERS,
        ...self::LEGACY_CLASS_HEADERS,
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

        $requiredIdentityHeaders = array_values(array_diff(self::REQUIRED_HEADERS, ['class_code']));
        $missing = array_diff($requiredIdentityHeaders, $headers);
        if (! empty($missing)) {
            $errors[] = 'ไฟล์ไม่มีคอลัมน์ที่จำเป็น: '.implode(', ', $missing);
        }

        $hasClassCode = in_array('class_code', $headers, true);
        $hasLegacyClassColumns = empty(array_diff(self::LEGACY_CLASS_HEADERS, $headers));

        if (! $hasClassCode && ! $hasLegacyClassColumns) {
            $errors[] = 'ไฟล์ต้องมีคอลัมน์ class_code หรือมี grade_level และ room_number ครบทั้งสองคอลัมน์';
        }

        $unknown = array_diff($headers, self::ALLOWED_HEADERS);
        if (! empty($unknown)) {
            $errors[] = 'พบคอลัมน์ที่ระบบไม่รองรับ: '.implode(', ', $unknown);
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
            $gender = $normalized['gender'];
            $gradeLevel = $normalized['grade_level'];
            $roomNumber = $normalized['room_number'];
            $studentNumber = $normalized['student_number'];
            $status = $normalized['status'];

            if ($studentCode === null || $studentCode === '') {
                $errors[] = 'กรุณากรอก student_code';
            } elseif (! preg_match('/^\d{5}$/', $studentCode)) {
                $errors[] = 'student_code ต้องเป็นตัวเลข 5 หลัก';
            } else {
                if (isset($seenCodes[$studentCode])) {
                    $errors[] = "student_code '{$studentCode}' ซ้ำกับแถว {$seenCodes[$studentCode]}";
                } else {
                    $seenCodes[$studentCode] = $rowNumber;
                }
            }

            if ($prefix === null || $prefix === '') {
                $errors[] = 'กรุณากรอก prefix';
            } elseif (mb_strlen($prefix) > 50) {
                $errors[] = 'prefix ต้องไม่เกิน 50 ตัวอักษร';
            }

            if (! in_array($gender, Student::ALLOWED_GENDERS, true)) {
                $errors[] = 'gender ต้องเป็นค่า male, female, unspecified, ชาย, หญิง หรือ ไม่ระบุ';
            }

            if ($firstName === null || $firstName === '') {
                $errors[] = 'กรุณากรอก first_name';
            } elseif (mb_strlen($firstName) > 255) {
                $errors[] = 'first_name ต้องไม่เกิน 255 ตัวอักษร';
            }

            if ($lastName === null || $lastName === '') {
                $errors[] = 'กรุณากรอก last_name';
            } elseif (mb_strlen($lastName) > 255) {
                $errors[] = 'last_name ต้องไม่เกิน 255 ตัวอักษร';
            }

            if ($normalized['has_class_code_column']) {
                if ($normalized['class_code_raw'] === null || $normalized['class_code_raw'] === '') {
                    $errors[] = 'กรุณากรอก class_code';
                } elseif ($normalized['class_code'] === null) {
                    $errors[] = 'class_code ต้องเป็นรูปแบบ 101 หรือ ม.101';
                }
            } else {
                if ($gradeLevel === null) {
                    $errors[] = 'กรุณากรอก grade_level';
                } elseif ($gradeLevel < self::MIN_GRADE_LEVEL || $gradeLevel > self::MAX_GRADE_LEVEL) {
                    $errors[] = 'grade_level ต้องอยู่ระหว่าง 1 ถึง 6';
                }

                if ($roomNumber === null) {
                    $errors[] = 'กรุณากรอก room_number';
                } elseif ($roomNumber < self::MIN_ROOM_NUMBER || $roomNumber > self::MAX_ROOM_NUMBER) {
                    $errors[] = 'room_number ต้องอยู่ระหว่าง 1 ถึง 99';
                }
            }

            if ($normalized['student_number_raw'] === null || $normalized['student_number_raw'] === '') {
                $errors[] = 'กรุณากรอก student_number';
            } elseif ($studentNumber === null) {
                $errors[] = 'student_number ต้องเป็นจำนวนเต็มบวก';
            } elseif ($studentNumber !== null && $studentNumber <= 0) {
                $errors[] = 'student_number ต้องไม่น้อยกว่า 1';
            } elseif ($studentNumber !== null && $studentNumber > StudentEnrollment::MAX_STUDENT_NUMBER) {
                $errors[] = 'student_number มีค่ามากเกินกว่าที่ระบบรองรับ';
            } elseif ($studentNumber !== null && $gradeLevel !== null && $roomNumber !== null) {
                $classKey = "{$gradeLevel}-{$roomNumber}-{$studentNumber}";
                if (isset($seenNumbersByClass[$classKey])) {
                    $errors[] = "student_number '{$studentNumber}' ซ้ำในห้องเดียวกันกับแถว {$seenNumbersByClass[$classKey]}";
                } else {
                    $seenNumbersByClass[$classKey] = $rowNumber;
                }
            }

            if (! in_array($status, StudentEnrollment::ALLOWED_STATUSES, true)) {
                $errors[] = 'status ต้องเป็นค่าใดค่าหนึ่ง: '.implode(', ', StudentEnrollment::ALLOWED_STATUSES);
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
        $hasClassCodeColumn = array_key_exists('class_code', $row);
        $classCodeRaw = $trim($row['class_code'] ?? null);
        $parsedClassCode = ClassGroup::parseClassCode($classCodeRaw);
        $gradeLevelRaw = $trim($row['grade_level'] ?? null);
        $roomNumberRaw = $trim($row['room_number'] ?? null);
        $studentNumberRaw = $trim($row['student_number'] ?? null);
        $prefix = $trim($row['prefix'] ?? null);
        $genderRaw = $trim($row['gender'] ?? null);
        $statusRaw = $trim($row['status'] ?? null);

        $gradeLevel = $parsedClassCode['grade_level'] ?? $this->toInt($gradeLevelRaw);
        $roomNumber = $parsedClassCode['room_number'] ?? $this->toInt($roomNumberRaw);

        return [
            'student_code' => $studentCode,
            'prefix' => $prefix,
            'gender' => $this->normalizeGender($genderRaw, $prefix),
            'first_name' => $trim($row['first_name'] ?? null),
            'last_name' => $trim($row['last_name'] ?? null),
            'class_code' => $parsedClassCode['class_code'] ?? null,
            'class_code_raw' => $classCodeRaw,
            'has_class_code_column' => $hasClassCodeColumn,
            'grade_level' => $gradeLevel,
            'room_number' => $roomNumber,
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

    private function normalizeGender(?string $value, ?string $prefix): ?string
    {
        if ($value === null || $value === '') {
            return Student::genderFromPrefix($prefix);
        }

        return match (mb_strtolower(trim($value))) {
            Student::GENDER_MALE, 'm', 'ชาย' => Student::GENDER_MALE,
            Student::GENDER_FEMALE, 'f', 'หญิง' => Student::GENDER_FEMALE,
            Student::GENDER_UNSPECIFIED, 'unknown', 'u', 'ไม่ระบุ', 'ไม่ทราบ' => Student::GENDER_UNSPECIFIED,
            default => null,
        };
    }
}
