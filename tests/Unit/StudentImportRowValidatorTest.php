<?php

namespace Tests\Unit;

use App\Models\StudentEnrollment;
use App\Services\StudentImport\StudentImportRowValidator;
use PHPUnit\Framework\TestCase;

class StudentImportRowValidatorTest extends TestCase
{
    private StudentImportRowValidator $validator;

    protected function setUp(): void
    {
        parent::setUp();

        $this->validator = new StudentImportRowValidator();
    }

    private function validRow(array $overrides = []): array
    {
        return array_merge([
            'student_code' => '00123',
            'prefix' => 'เด็กชาย',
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

    public function test_missing_required_header_fails(): void
    {
        $headers = array_diff(StudentImportRowValidator::ALLOWED_HEADERS, ['grade_level']);

        $errors = $this->validator->validateHeaders(array_values($headers));

        $this->assertNotEmpty($errors);
        $this->assertStringContainsString('grade_level', $errors[0]);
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

    public function test_duplicate_student_code_within_file_is_invalid(): void
    {
        $rows = [
            1 => $this->validRow(['student_code' => '00001']),
            2 => $this->validRow(['student_code' => '00001']),
        ];

        $result = $this->validator->validateRows($rows);

        $this->assertEmpty($result[1]['errors']);
        $this->assertNotEmpty($result[2]['errors']);
        $this->assertStringContainsString('Duplicate student_code', $result[2]['errors'][0]);
    }

    public function test_empty_student_code_is_invalid(): void
    {
        $result = $this->validator->validateRows([1 => $this->validRow(['student_code' => ''])]);

        $this->assertNotEmpty($result[1]['errors']);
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

    public function test_student_number_optional_and_null_is_valid(): void
    {
        $result = $this->validator->validateRows([1 => $this->validRow(['student_number' => ''])]);

        $this->assertEmpty($result[1]['errors']);
        $this->assertNull($result[1]['normalized']['student_number']);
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
