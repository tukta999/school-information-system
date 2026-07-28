<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\ClassGroup;
use App\Models\Personnel;
use App\Models\Position;
use App\Models\School;
use App\Models\Student;
use App\Models\StudentEnrollment;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardControllerTest extends TestCase
{
    use RefreshDatabase;

    private School $school;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
        $this->school = School::query()->default()->active()->firstOrFail();
    }

    public function test_dashboard_defaults_to_latest_year_with_enrollments_and_counts_snapshots_only_for_that_year(): void
    {
        $olderYear = AcademicYear::factory()->create([
            'school_id' => $this->school->id,
            'year_be' => 2568,
            'year_ce' => 2025,
        ]);
        $latestYearWithData = AcademicYear::factory()->create([
            'school_id' => $this->school->id,
            'year_be' => 2569,
            'year_ce' => 2026,
        ]);
        AcademicYear::factory()->create([
            'school_id' => $this->school->id,
            'year_be' => 2570,
            'year_ce' => 2027,
        ]);

        $sameStudent = Student::factory()->create([
            'student_code' => '00001',
            'gender' => Student::GENDER_MALE,
        ]);
        $maleStudent = Student::factory()->create([
            'student_code' => '00002',
            'gender' => Student::GENDER_MALE,
        ]);

        $this->createEnrollment($sameStudent, $olderYear, Student::GENDER_MALE, 1);
        $this->createEnrollment($sameStudent, $latestYearWithData, Student::GENDER_FEMALE, 1);
        $this->createEnrollment($maleStudent, $latestYearWithData, Student::GENDER_MALE, 2);

        $response = $this->actingAs($this->userWithRole('general_user'))->get(route('dashboard'));

        $response->assertOk();
        $response->assertViewHas('selectedYear', fn (AcademicYear $year) => $year->is($latestYearWithData));
        $response->assertViewHas('totalStudents', 2);
        $response->assertViewHas('genderCounts', fn (array $counts) => $counts[Student::GENDER_MALE] === 1
            && $counts[Student::GENDER_FEMALE] === 1
            && ! array_key_exists(Student::GENDER_UNSPECIFIED, $counts)
        );
        $response->assertViewHas('classReport', fn (array $report) => $report['total'] === 2
            && $report['room_count'] === 2
            && $report['gender_totals'][Student::GENDER_MALE] === 1
            && $report['gender_totals'][Student::GENDER_FEMALE] === 1
            && ! array_key_exists(Student::GENDER_UNSPECIFIED, $report['gender_totals'])
        );
        $response->assertSee('studentGenderChart');
        $response->assertSee('studentGradeChart');
        $response->assertDontSee('ภาพรวมข้อมูลโรงเรียน');
        $response->assertDontSee('dashboard-year-status', false);
        $response->assertSeeInOrder(['นักเรียน', 'ครู', 'ผู้บริหาร', 'ครูต่างชาติ']);
        $response->assertSee('จำนวนนักเรียนแยกตามห้องและเพศ');
        $response->assertSee('dashboard-report-summary', false);
        $response->assertSeeInOrder(['จำนวนห้อง', 'ชายทั้งหมด', 'หญิงทั้งหมด', 'นักเรียนรวม']);
        $response->assertSeeInOrder(['ห้องเรียน', 'ชาย', 'หญิง', 'รวม']);
        $response->assertSee('report-room-row', false);
        $response->assertDontSee('ไม่ระบุ');
        $response->assertSee('ม.101');
        $response->assertSee('รวมระดับชั้น ม.1');
        $response->assertSee('รวมทั้งปีการศึกษา');
        $response->assertDontSee('กำลังศึกษา');
        $response->assertDontSee('จบการศึกษา');
        $response->assertDontSee('ดูรายชื่อ');
        $response->assertDontSee('ส่งออก Excel');
    }

    public function test_dashboard_year_selector_returns_counts_for_requested_academic_year(): void
    {
        $olderYear = AcademicYear::factory()->create([
            'school_id' => $this->school->id,
            'year_be' => 2568,
            'year_ce' => 2025,
        ]);
        $newerYear = AcademicYear::factory()->create([
            'school_id' => $this->school->id,
            'year_be' => 2569,
            'year_ce' => 2026,
        ]);
        $student = Student::factory()->create(['student_code' => '00003']);

        $this->createEnrollment($student, $olderYear, Student::GENDER_MALE, 1);
        $this->createEnrollment($student, $newerYear, Student::GENDER_FEMALE, 1);

        $response = $this->actingAs($this->userWithRole('general_user'))->get(route('dashboard', [
            'academic_year_id' => $olderYear->id,
        ]));

        $response->assertOk();
        $response->assertViewHas('selectedYear', fn (AcademicYear $year) => $year->is($olderYear));
        $response->assertViewHas('totalStudents', 1);
        $response->assertViewHas('genderCounts', fn (array $counts) => $counts[Student::GENDER_MALE] === 1
            && $counts[Student::GENDER_FEMALE] === 0
            && ! array_key_exists(Student::GENDER_UNSPECIFIED, $counts)
        );
    }

    public function test_roleless_user_cannot_access_dashboard(): void
    {
        $this->actingAs(User::factory()->create())
            ->get(route('dashboard'))
            ->assertForbidden();
    }

    public function test_guest_can_view_public_dashboard_but_not_protected_actions(): void
    {
        $year = AcademicYear::factory()->valid()->create(['school_id' => $this->school->id]);

        $this->get(route('public.dashboard', ['academic_year_id' => $year->id]))
            ->assertOk()
            ->assertSee('จำนวนนักเรียนแยกตามห้องและเพศ')
            ->assertSee('เข้าสู่ระบบ')
            ->assertDontSee('ดูรายชื่อ')
            ->assertDontSee('ส่งออก Excel')
            ->assertDontSee('รางวัลนักเรียน')
            ->assertDontSee('รางวัลสถานศึกษา');
    }

    public function test_guest_still_cannot_open_the_protected_dashboard_route(): void
    {
        $this->get(route('dashboard'))
            ->assertRedirect(route('login'));
    }

    public function test_authenticated_user_can_still_view_the_public_report_on_homepage(): void
    {
        AcademicYear::factory()->valid()->create(['school_id' => $this->school->id]);

        $this->actingAs($this->userWithRole('staff'))
            ->get(route('public.dashboard'))
            ->assertOk()
            ->assertSee('จำนวนนักเรียนแยกตามห้องและเพศ');
    }

    public function test_dashboard_hides_aggregate_report_without_reports_view_permission(): void
    {
        AcademicYear::factory()->valid()->create(['school_id' => $this->school->id]);

        $this->actingAs($this->userWithRole('staff'))
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('จำนวนนักเรียนแยกตามห้องและเพศ');
    }

    public function test_dashboard_summarizes_current_personnel_without_overlap_or_other_school_data(): void
    {
        AcademicYear::factory()->valid()->create(['school_id' => $this->school->id]);
        $otherSchool = School::factory()->create();
        $teacherPosition = Position::factory()->create([
            'position_type' => Position::TYPE_TEACHER,
            'is_management' => false,
        ]);
        $administratorPosition = Position::factory()->management()->create();

        $teacher = Personnel::factory()->create(['school_id' => $this->school->id]);
        $administrator = Personnel::factory()->create(['school_id' => $this->school->id]);
        Personnel::factory()->create([
            'school_id' => $this->school->id,
            'is_foreign_teacher' => true,
        ]);
        $retiredTeacher = Personnel::factory()->create([
            'school_id' => $this->school->id,
            'employment_status' => Personnel::EMPLOYMENT_STATUS_RETIRED,
        ]);
        $inactiveAdministrator = Personnel::factory()->create([
            'school_id' => $this->school->id,
            'status' => 'inactive',
        ]);
        Personnel::factory()->create([
            'school_id' => $otherSchool->id,
            'is_foreign_teacher' => true,
        ]);

        foreach ([
            [$teacher, $teacherPosition],
            [$administrator, $administratorPosition],
            [$retiredTeacher, $teacherPosition],
            [$inactiveAdministrator, $administratorPosition],
        ] as [$personnel, $position]) {
            $personnel->positionHistories()->create([
                'position_id' => $position->id,
                'start_date' => today()->subYear(),
            ]);
        }

        $this->get(route('public.dashboard'))
            ->assertOk()
            ->assertViewHas('personnelCounts', fn (array $counts) => $counts === [
                'teachers' => 1,
                'administrators' => 1,
                'foreign_teachers' => 1,
            ])
            ->assertSee('dashboard-kpi', false)
            ->assertSee('ครูต่างชาติ');
    }

    public function test_dashboard_limits_academic_years_to_the_default_school(): void
    {
        $defaultSchoolYear = AcademicYear::factory()->valid()->create([
            'school_id' => $this->school->id,
        ]);
        $otherSchool = School::factory()->create();
        $otherSchoolYear = AcademicYear::factory()->valid()->create([
            'school_id' => $otherSchool->id,
        ]);

        $this->get(route('public.dashboard', ['academic_year_id' => $otherSchoolYear->id]))
            ->assertOk()
            ->assertViewHas('academicYears', fn ($years) => $years->every(
                fn (AcademicYear $year) => $year->school_id === $this->school->id,
            ))
            ->assertViewHas('selectedYear', fn (AcademicYear $year) => $year->is($defaultSchoolYear));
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

    private function userWithRole(string $role): User
    {
        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }
}
