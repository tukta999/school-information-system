<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\ClassGroup;
use App\Models\Student;
use App\Models\StudentEnrollment;
use App\Models\StudentImportBatch;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Style\NumberFormat;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class StudentPromotionControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
        Storage::fake('local');
    }

    public function test_only_super_admin_can_access_promotion_page(): void
    {
        $admin = $this->userWithRole('admin');
        $superAdmin = $this->userWithRole('super_admin');

        $this->actingAs($admin)
            ->get(route('students.promotions.create'))
            ->assertForbidden();

        $this->actingAs($superAdmin)
            ->get(route('students.promotions.create'))
            ->assertOk()
            ->assertSee('เตรียมไฟล์เลื่อนชั้น');
    }

    public function test_admin_cannot_download_promotion_workbook(): void
    {
        $sourceYear = $this->academicYear(2569);
        $targetYear = $this->academicYear(2570);

        $this->actingAs($this->userWithRole('admin'))
            ->post(route('students.promotions.workbook'), [
                'source_academic_year_id' => $sourceYear->id,
                'target_academic_year_id' => $targetYear->id,
            ])
            ->assertForbidden();
    }

    public function test_only_super_admin_sees_promotion_action_on_student_index(): void
    {
        $route = route('students.promotions.create');

        $this->actingAs($this->userWithRole('admin'))
            ->get(route('students.index'))
            ->assertOk()
            ->assertDontSee($route);

        $this->actingAs($this->userWithRole('super_admin'))
            ->get(route('students.index'))
            ->assertOk()
            ->assertSee($route);
    }

    public function test_target_year_must_immediately_follow_source_year(): void
    {
        $sourceYear = $this->academicYear(2568);
        $this->academicYear(2569);
        $targetYear = $this->academicYear(2570);

        $this->actingAs($this->userWithRole('super_admin'))
            ->from(route('students.promotions.create'))
            ->post(route('students.promotions.workbook'), [
                'source_academic_year_id' => $sourceYear->id,
                'target_academic_year_id' => $targetYear->id,
            ])
            ->assertRedirect(route('students.promotions.create'))
            ->assertSessionHasErrors('target_academic_year_id');
    }

    public function test_closed_target_year_without_historical_window_is_rejected(): void
    {
        $sourceYear = $this->academicYear(2568);
        $targetYear = $this->academicYear(2569, AcademicYear::STATUS_CLOSED);

        $this->actingAs($this->userWithRole('super_admin'))
            ->from(route('students.promotions.create'))
            ->post(route('students.promotions.workbook'), [
                'source_academic_year_id' => $sourceYear->id,
                'target_academic_year_id' => $targetYear->id,
            ])
            ->assertRedirect(route('students.promotions.create'))
            ->assertSessionHasErrors('target_academic_year_id');
    }

    public function test_empty_source_year_returns_actionable_error(): void
    {
        $sourceYear = $this->academicYear(2569);
        $targetYear = $this->academicYear(2570);

        $this->actingAs($this->userWithRole('super_admin'))
            ->from(route('students.promotions.create'))
            ->post(route('students.promotions.workbook'), [
                'source_academic_year_id' => $sourceYear->id,
                'target_academic_year_id' => $targetYear->id,
            ])
            ->assertRedirect(route('students.promotions.create'))
            ->assertSessionHas('error', 'ไม่พบข้อมูลนักเรียนในปีการศึกษา 2569');
    }

    public function test_workbook_separates_students_and_does_not_write_database(): void
    {
        $sourceYear = $this->academicYear(2569);
        $targetYear = $this->academicYear(2570);

        $promotedFromGradeOne = $this->enrollment(
            $sourceYear,
            gradeLevel: 1,
            roomNumber: 1,
            studentCode: '00001',
            studentNumber: 4,
        );
        $promotedFromGradeOne->update([
            'prefix_snapshot' => 'เด็กหญิง',
            'gender_snapshot' => Student::GENDER_FEMALE,
            'first_name_snapshot' => 'ชื่อในปีเดิม',
            'last_name_snapshot' => 'นามสกุลในปีเดิม',
        ]);
        $promotedFromGradeOne->student->update([
            'prefix' => 'นาย',
            'gender' => Student::GENDER_MALE,
            'first_name' => 'ชื่อข้อมูลหลัก',
            'last_name' => 'นามสกุลข้อมูลหลัก',
        ]);
        $this->enrollment(
            $sourceYear,
            gradeLevel: 5,
            roomNumber: 1,
            studentCode: '00002',
            studentNumber: 8,
        );
        $this->enrollment(
            $sourceYear,
            gradeLevel: 6,
            roomNumber: 1,
            studentCode: '00003',
            studentNumber: 9,
        );
        $this->enrollment(
            $sourceYear,
            gradeLevel: 2,
            roomNumber: 1,
            studentCode: '00004',
            studentNumber: 10,
            enrollmentStatus: StudentEnrollment::STATUS_TRANSFERRED,
        );
        $this->enrollment(
            $sourceYear,
            gradeLevel: 3,
            roomNumber: 1,
            studentCode: '00005',
            studentNumber: 11,
            studentStatus: Student::STATUS_INACTIVE,
        );
        $alreadyPrepared = $this->enrollment(
            $sourceYear,
            gradeLevel: 4,
            roomNumber: 1,
            studentCode: '00006',
            studentNumber: 12,
        );

        $targetGradeFive = $this->classGroup($targetYear, 5, 1);
        $this->createEnrollment($alreadyPrepared->student, $targetYear, $targetGradeFive, 12);

        $targetGradeTwo = $this->classGroup($targetYear, 2, 1);
        $occupiedStudent = Student::factory()->create(['student_code' => '00007']);
        $this->createEnrollment($occupiedStudent, $targetYear, $targetGradeTwo, 4);
        $this->classGroup($targetYear, 6, 1, active: false);

        $beforeCounts = [
            'students' => Student::count(),
            'enrollments' => StudentEnrollment::count(),
            'class_groups' => ClassGroup::count(),
        ];

        $response = $this->actingAs($this->userWithRole('super_admin'))
            ->post(route('students.promotions.workbook'), [
                'source_academic_year_id' => $sourceYear->id,
                'target_academic_year_id' => $targetYear->id,
            ]);

        $response->assertOk();
        $this->assertStringContainsString(
            'student-promotion-2569-to-2570.xlsx',
            $response->headers->get('content-disposition'),
        );

        $path = tempnam(sys_get_temp_dir(), 'promotion-workbook-');

        try {
            file_put_contents($path, $response->streamedContent());
            $spreadsheet = IOFactory::load($path);
            $promotionSheet = $spreadsheet->getSheetByName('เลื่อนชั้น');
            $graduateSheet = $spreadsheet->getSheetByName('จบการศึกษา');
            $excludedSheet = $spreadsheet->getSheetByName('ไม่นำเข้า');

            $this->assertNotNull($promotionSheet);
            $this->assertNotNull($graduateSheet);
            $this->assertNotNull($excludedSheet);
            $this->assertSame(
                ['student_code', 'prefix', 'gender', 'first_name', 'last_name', 'class_code', 'student_number', 'status'],
                $promotionSheet->rangeToArray('A1:H1')[0],
            );
            $this->assertSame('00001', $promotionSheet->getCell('A2')->getValue());
            $this->assertSame(DataType::TYPE_STRING, $promotionSheet->getCell('A2')->getDataType());
            $this->assertSame('เด็กหญิง', $promotionSheet->getCell('B2')->getValue());
            $this->assertSame('หญิง', $promotionSheet->getCell('C2')->getValue());
            $this->assertSame('"ชาย,หญิง"', $promotionSheet->getCell('C2')->getDataValidation()->getFormula1());
            $this->assertSame('ชื่อในปีเดิม', $promotionSheet->getCell('D2')->getValue());
            $this->assertSame('นามสกุลในปีเดิม', $promotionSheet->getCell('E2')->getValue());
            $this->assertSame('201', $promotionSheet->getCell('F2')->getValue());
            $this->assertSame(4, $promotionSheet->getCell('G2')->getValue());
            $this->assertSame('enrolled', $promotionSheet->getCell('H2')->getValue());
            $this->assertNotSame('', $promotionSheet->getComment('G2')->getText()->getPlainText());
            $this->assertSame('00002', $promotionSheet->getCell('A3')->getValue());
            $this->assertSame('601', $promotionSheet->getCell('F3')->getValue());
            $this->assertNotSame('', $promotionSheet->getComment('F3')->getText()->getPlainText());
            $this->assertSame(
                NumberFormat::FORMAT_TEXT,
                $promotionSheet->getStyle('A2')->getNumberFormat()->getFormatCode(),
            );
            $this->assertSame('00003', $graduateSheet->getCell('A2')->getValue());
            $this->assertSame(
                ['00004', '00005', '00006'],
                $this->columnValues($excludedSheet, 'A'),
            );
            $this->assertSame(2569, (int) $spreadsheet->getProperties()->getCustomPropertyValue('source_academic_year_be'));
            $this->assertSame(2570, (int) $spreadsheet->getProperties()->getCustomPropertyValue('target_academic_year_be'));
        } finally {
            if (is_file($path)) {
                unlink($path);
            }
        }

        $this->assertSame($beforeCounts, [
            'students' => Student::count(),
            'enrollments' => StudentEnrollment::count(),
            'class_groups' => ClassGroup::count(),
        ]);
        $this->assertDatabaseMissing('student_enrollments', [
            'student_id' => $promotedFromGradeOne->student_id,
            'academic_year_id' => $targetYear->id,
        ]);
    }

    public function test_workbook_with_only_grade_six_students_has_empty_import_sheet(): void
    {
        $sourceYear = $this->academicYear(2569);
        $targetYear = $this->academicYear(2570);
        $this->enrollment(
            $sourceYear,
            gradeLevel: 6,
            roomNumber: 1,
            studentCode: '00011',
            studentNumber: 1,
        );

        $response = $this->actingAs($this->userWithRole('super_admin'))
            ->post(route('students.promotions.workbook'), [
                'source_academic_year_id' => $sourceYear->id,
                'target_academic_year_id' => $targetYear->id,
            ]);

        $response->assertOk();
        $path = tempnam(sys_get_temp_dir(), 'promotion-grade-six-');

        try {
            file_put_contents($path, $response->streamedContent());
            $spreadsheet = IOFactory::load($path);

            $this->assertSame(1, $spreadsheet->getSheetByName('เลื่อนชั้น')->getHighestDataRow());
            $this->assertSame('00011', $spreadsheet->getSheetByName('จบการศึกษา')->getCell('A2')->getValue());
        } finally {
            if (is_file($path)) {
                unlink($path);
            }
        }
    }

    public function test_generated_workbook_is_accepted_by_existing_import_preview(): void
    {
        $sourceYear = $this->academicYear(2569);
        $targetYear = $this->academicYear(2570);
        $sourceEnrollment = $this->enrollment(
            $sourceYear,
            gradeLevel: 1,
            roomNumber: 2,
            studentCode: '00012',
            studentNumber: 7,
        );
        $superAdmin = $this->userWithRole('super_admin');

        $workbookResponse = $this->actingAs($superAdmin)
            ->post(route('students.promotions.workbook'), [
                'source_academic_year_id' => $sourceYear->id,
                'target_academic_year_id' => $targetYear->id,
            ]);

        $path = tempnam(sys_get_temp_dir(), 'promotion-import-');

        try {
            file_put_contents($path, $workbookResponse->streamedContent());
            $generatedWorkbook = IOFactory::load($path);
            $generatedWorkbook->setActiveSheetIndexByName('จบการศึกษา');
            (new Xlsx($generatedWorkbook))->save($path);
            $generatedWorkbook->disconnectWorksheets();

            $upload = new UploadedFile(
                $path,
                'student-promotion-2569-to-2570.xlsx',
                'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
                null,
                true,
            );

            $response = $this->actingAs($superAdmin)->post(route('students.import.store'), [
                'academic_year_id' => $targetYear->id,
                'import_mode' => StudentImportBatch::MODE_UPSERT,
                'file' => $upload,
            ]);

            $batch = StudentImportBatch::latest('id')->firstOrFail();
            $response->assertRedirect(route('students.import.preview', $batch));
            $this->assertSame(StudentImportBatch::STATUS_READY, $batch->status);
            $this->assertSame(1, $batch->total_rows);
            $this->assertSame(1, $batch->valid_rows);
            $this->assertSame(0, $batch->invalid_rows);
            $this->assertSame('202', $batch->rows()->firstOrFail()->normalized_data['class_code']);
            $this->assertDatabaseMissing('student_enrollments', [
                'student_id' => $sourceEnrollment->student_id,
                'academic_year_id' => $targetYear->id,
            ]);
        } finally {
            if (is_file($path)) {
                unlink($path);
            }
        }
    }

    private function userWithRole(string $role): User
    {
        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }

    private function academicYear(int $yearBe, string $status = AcademicYear::STATUS_SETUP): AcademicYear
    {
        return AcademicYear::factory()->create([
            'year_be' => $yearBe,
            'year_ce' => $yearBe - 543,
            'status' => $status,
            'closed_at' => $status === AcademicYear::STATUS_CLOSED ? now() : null,
        ]);
    }

    private function classGroup(AcademicYear $year, int $gradeLevel, int $roomNumber, bool $active = true): ClassGroup
    {
        return ClassGroup::create([
            'academic_year_id' => $year->id,
            'grade_level' => $gradeLevel,
            'room_number' => $roomNumber,
            'is_active' => $active,
        ]);
    }

    private function enrollment(
        AcademicYear $year,
        int $gradeLevel,
        int $roomNumber,
        string $studentCode,
        int $studentNumber,
        string $enrollmentStatus = StudentEnrollment::STATUS_ENROLLED,
        string $studentStatus = Student::STATUS_ACTIVE,
    ): StudentEnrollment {
        $student = Student::factory()->create([
            'student_code' => $studentCode,
            'status' => $studentStatus,
        ]);
        $classGroup = $this->classGroup($year, $gradeLevel, $roomNumber);

        return $this->createEnrollment($student, $year, $classGroup, $studentNumber, $enrollmentStatus);
    }

    private function createEnrollment(
        Student $student,
        AcademicYear $year,
        ClassGroup $classGroup,
        int $studentNumber,
        string $status = StudentEnrollment::STATUS_ENROLLED,
    ): StudentEnrollment {
        return StudentEnrollment::create([
            'student_id' => $student->id,
            'academic_year_id' => $year->id,
            'class_group_id' => $classGroup->id,
            'student_number' => $studentNumber,
            'status' => $status,
            'prefix_snapshot' => $student->prefix,
            'gender_snapshot' => $student->gender,
            'first_name_snapshot' => $student->first_name,
            'last_name_snapshot' => $student->last_name,
        ]);
    }

    /** @return array<int, string> */
    private function columnValues($sheet, string $column): array
    {
        $values = [];

        for ($row = 2; $row <= $sheet->getHighestDataRow(); $row++) {
            $value = $sheet->getCell("{$column}{$row}")->getValue();

            if ($value !== null && $value !== '') {
                $values[] = (string) $value;
            }
        }

        return $values;
    }
}
