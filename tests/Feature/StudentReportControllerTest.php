<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\ClassGroup;
use App\Models\Student;
use App\Models\StudentEnrollment;
use App\Models\User;
use App\Services\StudentReportService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class StudentReportControllerTest extends TestCase
{
    use RefreshDatabase;

    private int $nextStudentCode = 10000;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
    }

    public function test_report_summarizes_every_room_gender_grade_and_selected_year(): void
    {
        [$year, $otherYear] = $this->academicYears();
        $class101 = $this->classGroup($year, 1, 1);
        $class102 = $this->classGroup($year, 1, 2, active: false);
        $class201 = $this->classGroup($year, 2, 1);
        $otherClass = $this->classGroup($otherYear, 1, 1);

        $this->enroll($class101, Student::GENDER_MALE, 1);
        $this->enroll($class101, Student::GENDER_MALE, 2);
        $this->enroll($class101, Student::GENDER_FEMALE, 3);
        $this->enroll($class102, Student::GENDER_FEMALE, 1);
        $this->enroll($class102, Student::GENDER_UNSPECIFIED, 2);
        $this->enroll($otherClass, Student::GENDER_MALE, 1);

        $report = app(StudentReportService::class)->summary($year);

        $this->assertSame(3, $report['room_count']);
        $this->assertSame(1, $report['inactive_room_count']);
        $this->assertSame(5, $report['total']);
        $this->assertSame([
            Student::GENDER_MALE => 2,
            Student::GENDER_FEMALE => 2,
            Student::GENDER_UNSPECIFIED => 1,
        ], $report['gender_totals']);
        $this->assertSame(['101', '102', '201'], array_column($report['rows'], 'class_code'));
        $this->assertSame([
            Student::GENDER_MALE => 2,
            Student::GENDER_FEMALE => 1,
            Student::GENDER_UNSPECIFIED => 0,
        ], $report['rows'][0]['gender_counts']);
        $this->assertSame(5, $report['grades'][0]['total']);
        $this->assertSame(2, $report['grades'][0]['room_count']);
        $this->assertSame(0, $report['grades'][1]['total']);
        $this->assertSame(1, $report['grades'][1]['room_count']);
        $this->assertSame(0, $report['rows'][2]['total']);
        $this->assertTrue($class201->is_active);
    }

    public function test_authorized_user_can_export_two_sheet_excel_report(): void
    {
        [$year] = $this->academicYears();
        $class101 = $this->classGroup($year, 1, 1);
        $class102 = $this->classGroup($year, 1, 2, active: false);
        $this->classGroup($year, 2, 1);

        $this->enroll($class101, Student::GENDER_MALE, 1);
        $this->enroll($class101, Student::GENDER_MALE, 2);
        $this->enroll($class101, Student::GENDER_FEMALE, 3);
        $this->enroll($class102, Student::GENDER_FEMALE, 1);
        $this->enroll($class102, Student::GENDER_UNSPECIFIED, 2);

        $response = $this->actingAs($this->userWithRole('executive'))->get(route('students.reports.summary.export', [
            'academic_year_id' => $year->id,
        ]));

        $response->assertOk();
        $this->assertStringContainsString(
            'student-summary-2569.xlsx',
            $response->headers->get('content-disposition'),
        );

        $path = tempnam(sys_get_temp_dir(), 'student-summary-');

        try {
            file_put_contents($path, $response->streamedContent());
            $spreadsheet = IOFactory::load($path);
            $classSheet = $spreadsheet->getSheetByName('สรุปรายห้อง');
            $gradeSheet = $spreadsheet->getSheetByName('สรุประดับชั้น');

            $this->assertNotNull($classSheet);
            $this->assertNotNull($gradeSheet);
            $this->assertSame(
                ['ห้องเรียน', 'ชาย', 'หญิง', 'ไม่ระบุ', 'รวม'],
                $classSheet->rangeToArray('A4:E4')[0],
            );
            $this->assertSame('ม.101', $classSheet->getCell('A5')->getValue());
            $this->assertSame(2, $classSheet->getCell('B5')->getValue());
            $this->assertSame(1, $classSheet->getCell('C5')->getValue());
            $this->assertSame(0, $classSheet->getCell('D5')->getValue());
            $this->assertSame(3, $classSheet->getCell('E5')->getValue());
            $this->assertSame('ม.102', $classSheet->getCell('A6')->getValue());
            $this->assertSame(1, $classSheet->getCell('C6')->getValue());
            $this->assertSame(1, $classSheet->getCell('D6')->getValue());
            $this->assertSame('รวมทั้งปีการศึกษา', $classSheet->getCell('A8')->getValue());
            $this->assertSame(2, $classSheet->getCell('B8')->getValue());
            $this->assertSame(2, $classSheet->getCell('C8')->getValue());
            $this->assertSame(1, $classSheet->getCell('D8')->getValue());
            $this->assertSame(5, $classSheet->getCell('E8')->getValue());
            $this->assertSame('E5F2F8', $classSheet->getStyle('B5')->getFill()->getStartColor()->getRGB());
            $this->assertSame('FAE8ED', $classSheet->getStyle('C5')->getFill()->getStartColor()->getRGB());
            $this->assertSame('EEF1F4', $classSheet->getStyle('D5')->getFill()->getStartColor()->getRGB());
            $this->assertSame(
                ['ระดับชั้น', 'จำนวนห้อง', 'ชาย', 'หญิง', 'ไม่ระบุ', 'รวม'],
                $gradeSheet->rangeToArray('A4:F4')[0],
            );
            $this->assertSame('ม.1', $gradeSheet->getCell('A5')->getValue());
            $this->assertSame(2, $gradeSheet->getCell('B5')->getValue());
            $this->assertSame(2, $gradeSheet->getCell('C5')->getValue());
            $this->assertSame(2, $gradeSheet->getCell('D5')->getValue());
            $this->assertSame(1, $gradeSheet->getCell('E5')->getValue());
            $this->assertSame(5, $gradeSheet->getCell('F5')->getValue());
            $this->assertSame(5, $gradeSheet->getCell('F11')->getValue());
            $this->assertSame(2569, (int) $spreadsheet->getProperties()->getCustomPropertyValue('academic_year_be'));

            $spreadsheet->disconnectWorksheets();
        } finally {
            if (is_file($path)) {
                unlink($path);
            }
        }
    }

    public function test_staff_without_export_permission_is_forbidden(): void
    {
        [$year] = $this->academicYears();

        $this->actingAs($this->userWithRole('staff'))
            ->get(route('students.reports.summary.export', ['academic_year_id' => $year->id]))
            ->assertForbidden();
    }

    public function test_export_rejects_academic_year_outside_supported_range(): void
    {
        $invalidYear = AcademicYear::factory()->create(['year_be' => 2571, 'year_ce' => 2028]);

        $this->actingAs($this->userWithRole('executive'))
            ->get(route('students.reports.summary.export', ['academic_year_id' => $invalidYear->id]))
            ->assertNotFound();
    }

    /** @return array{AcademicYear, AcademicYear} */
    private function academicYears(): array
    {
        return [
            AcademicYear::factory()->create(['year_be' => 2569, 'year_ce' => 2026]),
            AcademicYear::factory()->create(['year_be' => 2568, 'year_ce' => 2025]),
        ];
    }

    private function classGroup(AcademicYear $year, int $gradeLevel, int $roomNumber, bool $active = true): ClassGroup
    {
        return ClassGroup::factory()->create([
            'academic_year_id' => $year->id,
            'grade_level' => $gradeLevel,
            'room_number' => $roomNumber,
            'is_active' => $active,
        ]);
    }

    private function enroll(ClassGroup $classGroup, string $gender, int $studentNumber): StudentEnrollment
    {
        $student = Student::factory()->create([
            'student_code' => (string) ++$this->nextStudentCode,
            'gender' => $gender,
        ]);

        return StudentEnrollment::create([
            'student_id' => $student->id,
            'academic_year_id' => $classGroup->academic_year_id,
            'class_group_id' => $classGroup->id,
            'student_number' => $studentNumber,
            'status' => StudentEnrollment::STATUS_ENROLLED,
            'prefix_snapshot' => $student->prefix,
            'gender_snapshot' => $gender,
            'first_name_snapshot' => $student->first_name,
            'last_name_snapshot' => $student->last_name,
        ]);
    }

    private function userWithRole(string $role): User
    {
        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }
}
