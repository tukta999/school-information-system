<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\ClassGroup;
use App\Models\Student;
use App\Models\StudentEnrollment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_defaults_to_latest_year_with_enrollments_and_counts_snapshots_only_for_that_year(): void
    {
        $olderYear = AcademicYear::factory()->create(['year_be' => 2568, 'year_ce' => 2025]);
        $latestYearWithData = AcademicYear::factory()->create(['year_be' => 2569, 'year_ce' => 2026]);
        AcademicYear::factory()->create(['year_be' => 2570, 'year_ce' => 2027]);

        $sameStudent = Student::factory()->create([
            'student_code' => '00001',
            'gender' => Student::GENDER_MALE,
        ]);
        $unspecifiedStudent = Student::factory()->create([
            'student_code' => '00002',
            'gender' => Student::GENDER_UNSPECIFIED,
        ]);

        $this->createEnrollment($sameStudent, $olderYear, Student::GENDER_MALE, 1);
        $this->createEnrollment($sameStudent, $latestYearWithData, Student::GENDER_FEMALE, 1);
        $this->createEnrollment($unspecifiedStudent, $latestYearWithData, Student::GENDER_UNSPECIFIED, 2);

        $response = $this->actingAs(User::factory()->create())->get(route('dashboard'));

        $response->assertOk();
        $response->assertViewHas('selectedYear', fn (AcademicYear $year) => $year->is($latestYearWithData));
        $response->assertViewHas('totalStudents', 2);
        $response->assertViewHas('genderCounts', fn (array $counts) => $counts[Student::GENDER_MALE] === 0
            && $counts[Student::GENDER_FEMALE] === 1
            && $counts[Student::GENDER_UNSPECIFIED] === 1
        );
        $response->assertViewHas('classReport', fn (array $report) => $report['total'] === 2
            && $report['room_count'] === 2
            && $report['gender_totals'][Student::GENDER_MALE] === 0
            && $report['gender_totals'][Student::GENDER_FEMALE] === 1
            && $report['gender_totals'][Student::GENDER_UNSPECIFIED] === 1
        );
        $response->assertSee('studentGenderChart');
        $response->assertSee('จำนวนนักเรียนแยกตามห้องและเพศ');
        $response->assertSeeInOrder(['ห้องเรียน', 'ชาย', 'หญิง', 'ไม่ระบุ', 'รวม']);
        $response->assertSee('ม.101');
        $response->assertSee('รวมระดับชั้น ม.1');
        $response->assertSee('รวมทั้งปีการศึกษา');
        $response->assertDontSee('กำลังศึกษา');
        $response->assertDontSee('จบการศึกษา');
    }

    public function test_dashboard_year_selector_returns_counts_for_requested_academic_year(): void
    {
        $olderYear = AcademicYear::factory()->create(['year_be' => 2568, 'year_ce' => 2025]);
        $newerYear = AcademicYear::factory()->create(['year_be' => 2569, 'year_ce' => 2026]);
        $student = Student::factory()->create(['student_code' => '00003']);

        $this->createEnrollment($student, $olderYear, Student::GENDER_MALE, 1);
        $this->createEnrollment($student, $newerYear, Student::GENDER_FEMALE, 1);

        $response = $this->actingAs(User::factory()->create())->get(route('dashboard', [
            'academic_year_id' => $olderYear->id,
        ]));

        $response->assertOk();
        $response->assertViewHas('selectedYear', fn (AcademicYear $year) => $year->is($olderYear));
        $response->assertViewHas('totalStudents', 1);
        $response->assertViewHas('genderCounts', fn (array $counts) => $counts[Student::GENDER_MALE] === 1
            && $counts[Student::GENDER_FEMALE] === 0
            && $counts[Student::GENDER_UNSPECIFIED] === 0
        );
    }

    private function createEnrollment(
        Student $student,
        AcademicYear $year,
        string $genderSnapshot,
        int $studentNumber,
    ): StudentEnrollment {
        $classGroup = ClassGroup::factory()->create([
            'academic_year_id' => $year->id,
            'grade_level' => 1,
            'room_number' => $studentNumber,
        ]);

        return StudentEnrollment::create([
            'student_id' => $student->id,
            'academic_year_id' => $year->id,
            'class_group_id' => $classGroup->id,
            'student_number' => $studentNumber,
            'status' => StudentEnrollment::STATUS_ENROLLED,
            'prefix_snapshot' => $student->prefix,
            'gender_snapshot' => $genderSnapshot,
            'first_name_snapshot' => $student->first_name,
            'last_name_snapshot' => $student->last_name,
        ]);
    }
}
