<?php

namespace Tests\Unit;

use App\Models\Student;
use App\Models\StudentEnrollment;
use App\Services\StudentImport\StudentImportRowValidator;
use PHPUnit\Framework\TestCase;

class StudentImportRowValidatorTest extends TestCase
{
    private StudentImportRowValidator $validator;

    protected function setUp(): void
    {
        parent::setUp();

        $this->validator = new StudentImportRowValidator;
    }

    private function validRow(array $overrides = []): array
    {
        return array_merge([
            'student_code' => '00123',
            'prefix' => 'เด็กชาย',
            'gender' => 'ชาย',
            'first_name' => 'สมชาย',
            'last_name' => 'ใจดี',
            'grade_level' => '1',
            'room_number' => '1',
            'student_number' => '5',
            'status' => 'enrolled',
        ], $overrides);
    }

    public function test_valid_headers_pass(): void
    {
        $errors = $this->validator->validateHeaders(StudentImportRowValidator::ALLOWED_HEADERS);

        $this->assertEmpty($errors);
    }

    public function test_new_template_class_code_is_normalized(): void
    {
        $row = $this->validRow([
            'class_code' => 'ม.101',
        ]);
        unset($row['grade_level'], $row['room_number']);

        $result = $this->validator->validateRows([1 => $row]);

        $this->assertEmpty($result[1]['errors']);
        $this->assertSame('101', $result[1]['normalized']['class_code']);
        $this->assertSame(1, $result[1]['normalized']['grade_level']);
        $this->assertSame(1, $result[1]['normalized']['room_number']);
    }

    public function test_legacy_grade_and_room_headers_remain_supported(): void
    {
        $headers = [
            'student_code',
            'prefix',
            'first_name',
            'last_name',
            'grade_level',
            'room_number',
            'student_number',
            'status',
        ];

        $this->assertEmpty($this->validator->validateHeaders($headers));
    }

    public function test_invalid_class_code_is_rejected(): void
    {
        $row = $this->validRow(['class_code' => 'ม.1/1']);
        unset($row['grade_level'], $row['room_number']);

        $result = $this->validator->validateRows([1 => $row]);

        $this->assertNotEmpty($result[1]['errors']);
        $this->assertStringContainsString('class_code', implode(' ', $result[1]['errors']));
    }

    public function test_missing_required_header_fails(): void
    {
        $headers = array_diff(StudentImportRowValidator::ALLOWED_HEADERS, ['class_code', 'grade_level']);

        $errors = $this->validator->validateHeaders(array_values($headers));

        $this->assertNotEmpty($errors);
        $this->assertStringContainsString('class_code', implode(' ', $errors));
    }

    public function test_unknown_header_fails(): void
    {
        $headers = array_merge(StudentImportRowValidator::REQUIRED_HEADERS, ['unexpected_column']);

        $errors = $this->validator->validateHeaders($headers);

        $this->assertNotEmpty($errors);
    }

    public function test_student_code_preserves_leading_zeros_after_normalize(): void
    {
        $result = $this->validator->validateRows([1 => $this->validRow(['student_code' => '  00042  '])]);

        $this->assertEmpty($result[1]['errors']);
        $this->assertSame('00042', $result[1]['normalized']['student_code']);
    }

    public function test_thai_utf8_names_are_preserved(): void
    {
        $result = $this->validator->validateRows([1 => $this->validRow([
            'first_name' => 'ณัฐวุฒิ',
            'last_name' => 'เจริญสุข',
        ])]);

        $this->assertEmpty($result[1]['errors']);
        $this->assertSame('ณัฐวุฒิ', $result[1]['normalized']['first_name']);
        $this->assertSame('เจริญสุข', $result[1]['normalized']['last_name']);
    }

    public function test_thai_gender_is_normalized(): void
    {
        $result = $this->validator->validateRows([1 => $this->validRow([
            'prefix' => 'เด็กชาย',
            'gender' => 'หญิง',
        ])]);

        $this->assertEmpty($result[1]['errors']);
        $this->assertSame(Student::GENDER_FEMALE, $result[1]['normalized']['gender']);
    }

    public function test_legacy_row_without_gender_infers_only_from_clear_prefix(): void
    {
        $row = $this->validRow(['prefix' => 'เด็กชาย']);
        unset($row['gender']);

        $result = $this->validator->validateRows([1 => $row]);

        $this->assertEmpty($result[1]['errors']);
        $this->assertSame(Student::GENDER_MALE, $result[1]['normalized']['gender']);
    }

    public function test_invalid_gender_is_rejected(): void
    {
        $result = $this->validator->validateRows([1 => $this->validRow(['gender' => 'อื่น ๆ'])]);

        $this->assertNotEmpty($result[1]['errors']);
        $this->assertStringContainsString('gender', implode(' ', $result[1]['errors']));
    }

    public function test_unspecified_gender_is_rejected(): void
    {
        $result = $this->validator->validateRows([1 => $this->validRow(['gender' => 'ไม่ระบุ'])]);

        $this->assertNotEmpty($result[1]['errors']);
        $this->assertStringContainsString('ชาย หรือ หญิง', implode(' ', $result[1]['errors']));
    }

    public function test_duplicate_student_code_within_file_is_invalid(): void
    {
        $rows = [
            1 => $this->validRow(['student_code' => '00001']),
            2 => $this->validRow(['student_code' => '00001']),
        ];

        $result = $this->validator->validateRows($rows);

        $this->assertEmpty($result[1]['errors']);
        $this->assertNotEmpty($result[2]['errors']);
        $this->assertStringContainsString('student_code', $result[2]['errors'][0]);
        $this->assertStringContainsString('ซ้ำกับแถว 1', $result[2]['errors'][0]);
    }

    public function test_empty_student_code_is_invalid(): void
    {
        $result = $this->validator->validateRows([1 => $this->validRow(['student_code' => ''])]);

        $this->assertNotEmpty($result[1]['errors']);
    }

    public function test_student_code_must_be_exactly_five_numeric_digits(): void
    {
        foreach (['1234', '123456', '12A45'] as $studentCode) {
            $result = $this->validator->validateRows([1 => $this->validRow(['student_code' => $studentCode])]);

            $this->assertNotEmpty($result[1]['errors']);
        }
    }

    public function test_grade_level_out_of_range_is_invalid(): void
    {
        $result = $this->validator->validateRows([1 => $this->validRow(['grade_level' => '7'])]);

        $this->assertNotEmpty($result[1]['errors']);
    }

    public function test_room_number_out_of_range_is_invalid(): void
    {
        $result = $this->validator->validateRows([1 => $this->validRow(['room_number' => '100'])]);

        $this->assertNotEmpty($result[1]['errors']);
    }

    public function test_student_number_must_be_greater_than_zero(): void
    {
        $result = $this->validator->validateRows([1 => $this->validRow(['student_number' => '0'])]);

        $this->assertNotEmpty($result[1]['errors']);
    }

    public function test_student_number_is_required(): void
    {
        $result = $this->validator->validateRows([1 => $this->validRow(['student_number' => ''])]);

        $this->assertNotEmpty($result[1]['errors']);
        $this->assertStringContainsString('student_number', implode(' ', $result[1]['errors']));
    }

    public function test_student_number_above_database_limit_is_invalid(): void
    {
        $result = $this->validator->validateRows([1 => $this->validRow([
            'student_number' => (string) (StudentEnrollment::MAX_STUDENT_NUMBER + 1),
        ])]);

        $this->assertNotEmpty($result[1]['errors']);
    }

    public function test_duplicate_student_number_within_same_class_is_invalid(): void
    {
        $rows = [
            1 => $this->validRow(['grade_level' => '2', 'room_number' => '3', 'student_number' => '10']),
            2 => $this->validRow(['student_code' => '99999', 'grade_level' => '2', 'room_number' => '3', 'student_number' => '10']),
        ];

        $result = $this->validator->validateRows($rows);

        $this->assertEmpty($result[1]['errors']);
        $this->assertNotEmpty($result[2]['errors']);
    }

    public function test_same_student_number_in_different_class_is_valid(): void
    {
        $rows = [
            1 => $this->validRow(['grade_level' => '2', 'room_number' => '3', 'student_number' => '10']),
            2 => $this->validRow(['student_code' => '99999', 'grade_level' => '2', 'room_number' => '4', 'student_number' => '10']),
        ];

        $result = $this->validator->validateRows($rows);

        $this->assertEmpty($result[1]['errors']);
        $this->assertEmpty($result[2]['errors']);
    }

    public function test_status_must_be_in_allowlist(): void
    {
        $result = $this->validator->validateRows([1 => $this->validRow(['status' => 'not_a_status'])]);

        $this->assertNotEmpty($result[1]['errors']);
    }

    public function test_status_defaults_to_enrolled_when_blank(): void
    {
        $result = $this->validator->validateRows([1 => $this->validRow(['status' => ''])]);

        $this->assertEmpty($result[1]['errors']);
        $this->assertSame(StudentEnrollment::STATUS_ENROLLED, $result[1]['normalized']['status']);
    }

    public function test_missing_required_field_is_invalid(): void
    {
        $result = $this->validator->validateRows([1 => $this->validRow(['first_name' => ''])]);

        $this->assertNotEmpty($result[1]['errors']);
    }
}
