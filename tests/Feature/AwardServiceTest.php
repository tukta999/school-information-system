<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\Award;
use App\Models\ClassGroup;
use App\Models\HistoricalEntryWindow;
use App\Models\OrganizationalUnit;
use App\Models\Personnel;
use App\Models\School;
use App\Models\StudentEnrollment;
use App\Models\User;
use App\Services\AwardService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

class AwardServiceTest extends TestCase
{
    use RefreshDatabase;

    private AwardService $service;

    private School $school;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
        $this->service = app(AwardService::class);
        $this->school = School::query()->default()->active()->firstOrFail();
        $this->school->update(['name_th' => 'โรงเรียนต้นแบบ']);
    }

    private function userWithRole(string $role): User
    {
        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }

    private function enrollmentInYear(AcademicYear $year): StudentEnrollment
    {
        $classGroup = ClassGroup::factory()->create(['academic_year_id' => $year->id]);

        return StudentEnrollment::factory()->withClassGroupInYear($classGroup)->create();
    }

    private function studentAwardData(AcademicYear $year, array $overrides = []): array
    {
        return [
            'academic_year_id' => $year->id,
            'title' => 'รางวัลคณิตศาสตร์',
            'award_level' => Award::LEVEL_SCHOOL,
            'result' => 'ชนะเลิศ',
            'organizer' => 'โรงเรียน',
            'award_date' => now()->toDateString(),
            ...$overrides,
        ];
    }

    private function schoolAwardData(AcademicYear $year, array $overrides = []): array
    {
        return [
            'academic_year_id' => $year->id,
            'title' => 'รางวัลโรงเรียนดีเด่น',
            'award_level' => Award::LEVEL_PROVINCE,
            'result' => 'ชนะเลิศ',
            'organizer' => 'สพฐ.',
            'award_date' => now()->toDateString(),
            ...$overrides,
        ];
    }

    private function schoolYear(array $overrides = []): AcademicYear
    {
        return AcademicYear::factory()->valid()->create([
            'school_id' => $this->school->id,
            ...$overrides,
        ]);
    }

    private function closedSchoolYear(): AcademicYear
    {
        return AcademicYear::factory()->valid()->closed()->create(['school_id' => $this->school->id]);
    }

    public function test_creating_student_award_publishes_immediately(): void
    {
        $staff = $this->userWithRole('staff');
        $year = AcademicYear::factory()->create();
        $enrollment = $this->enrollmentInYear($year);
        $personnel = Personnel::factory()->create();

        $award = $this->service->createStudentAward(
            $staff,
            $this->studentAwardData($year),
            [$enrollment->id],
            [['personnel_id' => $personnel->id, 'duty_role' => 'ครูผู้ฝึกสอน']],
        );

        $this->assertSame(Award::STATUS_PUBLISHED, $award->status);
        $this->assertNotNull($award->published_at);
        $this->assertSame($staff->id, $award->created_by);
        $this->assertCount(1, $award->studentRecipients);
        $this->assertCount(1, $award->personnel);
    }

    public function test_student_award_requires_at_least_one_recipient(): void
    {
        $staff = $this->userWithRole('staff');
        $year = AcademicYear::factory()->create();

        $this->expectException(InvalidArgumentException::class);

        $this->service->createStudentAward(
            $staff,
            $this->studentAwardData($year),
            [],
        );
    }

    public function test_teacher_cannot_edit_another_teachers_student_award(): void
    {
        $owner = $this->userWithRole('staff');
        $other = $this->userWithRole('staff');
        $year = AcademicYear::factory()->create();
        $enrollment = $this->enrollmentInYear($year);
        $award = $this->service->createStudentAward(
            $owner,
            $this->studentAwardData($year),
            [$enrollment->id],
        );

        $this->expectException(InvalidArgumentException::class);

        $this->service->updateStudentAward(
            $other,
            $award,
            $this->studentAwardData($year, ['title' => 'พยายามแก้ไข']),
            [$enrollment->id],
        );
    }

    public function test_admin_can_edit_any_student_award(): void
    {
        $owner = $this->userWithRole('staff');
        $admin = $this->userWithRole('admin');
        $year = AcademicYear::factory()->create();
        $enrollment = $this->enrollmentInYear($year);
        $award = $this->service->createStudentAward(
            $owner,
            $this->studentAwardData($year),
            [$enrollment->id],
        );

        $updated = $this->service->updateStudentAward(
            $admin,
            $award,
            $this->studentAwardData($year, ['title' => 'แก้ไขโดยแอดมิน']),
            [$enrollment->id],
        );

        $this->assertSame('แก้ไขโดยแอดมิน', $updated->title);
    }

    public function test_admin_creating_school_award_is_approved_immediately(): void
    {
        $admin = $this->userWithRole('admin');
        $year = $this->schoolYear();

        $award = $this->service->createSchoolAward(
            $admin,
            $this->schoolAwardData($year),
        );

        $this->assertSame(Award::STATUS_APPROVED, $award->status);
        $this->assertSame($admin->id, $award->created_by);
        $this->assertSame($admin->id, $award->updated_by);
        $this->assertSame($admin->id, $award->approved_by);
        $this->assertNotNull($award->approved_at);
        $this->assertSame('โรงเรียนต้นแบบ', $award->school_name_snapshot);
        $this->assertCount(0, $award->personnel);
    }

    public function test_school_award_accepts_optional_same_school_personnel_and_unit(): void
    {
        $admin = $this->userWithRole('admin');
        $year = $this->schoolYear();
        $unit = OrganizationalUnit::factory()->create(['school_id' => $this->school->id]);
        $personnel = Personnel::factory()->create(['school_id' => $this->school->id]);

        $award = $this->service->createSchoolAward(
            $admin,
            $this->schoolAwardData($year, ['organizational_unit_id' => $unit->id]),
            [['personnel_id' => $personnel->id, 'duty_role' => 'ผู้ประสานงาน']],
        );

        $this->assertSame($unit->id, $award->organizational_unit_id);
        $this->assertCount(1, $award->personnel);
        $this->assertSame('ผู้ประสานงาน', $award->personnel->first()->pivot->duty_role);
    }

    public function test_school_award_service_rejects_academic_year_from_another_school(): void
    {
        $admin = $this->userWithRole('admin');
        $otherSchool = School::factory()->create();
        $otherYear = AcademicYear::factory()->valid()->create(['school_id' => $otherSchool->id]);

        $this->expectException(InvalidArgumentException::class);

        $this->service->createSchoolAward($admin, $this->schoolAwardData($otherYear));
    }

    public function test_school_award_service_rejects_unit_and_personnel_from_another_school(): void
    {
        $admin = $this->userWithRole('admin');
        $year = $this->schoolYear();
        $otherSchool = School::factory()->create();
        $otherUnit = OrganizationalUnit::factory()->create(['school_id' => $otherSchool->id]);
        $otherPersonnel = Personnel::factory()->create(['school_id' => $otherSchool->id]);

        try {
            $this->service->createSchoolAward(
                $admin,
                $this->schoolAwardData($year, ['organizational_unit_id' => $otherUnit->id]),
            );
            $this->fail('An organizational unit from another school must be rejected.');
        } catch (InvalidArgumentException) {
            $this->assertDatabaseCount('awards', 0);
        }

        try {
            $this->service->createSchoolAward(
                $admin,
                $this->schoolAwardData($year),
                [['personnel_id' => $otherPersonnel->id]],
            );
            $this->fail('Personnel from another school must be rejected.');
        } catch (InvalidArgumentException) {
            $this->assertDatabaseCount('awards', 0);
        }
    }

    public function test_school_award_service_rejects_date_outside_academic_year(): void
    {
        $admin = $this->userWithRole('admin');
        $year = $this->schoolYear([
            'start_date' => '2025-05-01',
            'end_date' => '2026-03-31',
        ]);

        $this->expectException(InvalidArgumentException::class);

        $this->service->createSchoolAward(
            $admin,
            $this->schoolAwardData($year, ['award_date' => '2025-04-30']),
        );
    }

    public function test_staff_cannot_create_school_award(): void
    {
        $staff = $this->userWithRole('staff');
        $year = $this->schoolYear();

        $this->expectException(InvalidArgumentException::class);

        $this->service->createSchoolAward(
            $staff,
            $this->schoolAwardData($year),
        );
    }

    public function test_admin_can_update_school_award_and_preserve_approval_metadata(): void
    {
        $creator = $this->userWithRole('admin');
        $editor = $this->userWithRole('admin');
        $year = $this->schoolYear();
        $award = $this->service->createSchoolAward(
            $creator,
            $this->schoolAwardData($year),
        );
        $approvedAt = $award->approved_at;

        $updated = $this->service->updateSchoolAward(
            $editor,
            $award,
            $this->schoolAwardData($year, [
                'title' => 'รางวัลโรงเรียนดีเด่น ฉบับแก้ไข',
                'school_name_snapshot' => 'ชื่อปลอมจากคำขอแก้ไข',
            ]),
        );

        $this->assertSame('รางวัลโรงเรียนดีเด่น ฉบับแก้ไข', $updated->title);
        $this->assertSame(Award::STATUS_APPROVED, $updated->status);
        $this->assertSame($creator->id, $updated->approved_by);
        $this->assertTrue($approvedAt->equalTo($updated->approved_at));
        $this->assertSame($editor->id, $updated->updated_by);
        $this->assertSame('โรงเรียนต้นแบบ', $updated->school_name_snapshot);
    }

    public function test_staff_cannot_update_school_award(): void
    {
        $admin = $this->userWithRole('admin');
        $staff = $this->userWithRole('staff');
        $year = $this->schoolYear();
        $award = $this->service->createSchoolAward(
            $admin,
            $this->schoolAwardData($year),
        );

        $this->expectException(InvalidArgumentException::class);

        $this->service->updateSchoolAward(
            $staff,
            $award,
            $this->schoolAwardData($year, ['title' => 'พยายามแก้ไข']),
        );
    }

    public function test_admin_can_delete_school_award_but_staff_cannot(): void
    {
        $admin = $this->userWithRole('admin');
        $staff = $this->userWithRole('staff');
        $year = $this->schoolYear();
        $protectedAward = $this->service->createSchoolAward(
            $admin,
            $this->schoolAwardData($year),
        );

        try {
            $this->service->deleteSchoolAward($staff, $protectedAward);
            $this->fail('Staff must not be allowed to delete a school award.');
        } catch (InvalidArgumentException) {
            $this->assertDatabaseHas('awards', ['id' => $protectedAward->id]);
        }

        $this->service->deleteSchoolAward($admin, $protectedAward);
        $this->assertSoftDeleted('awards', ['id' => $protectedAward->id]);
    }

    public function test_closed_year_without_window_blocks_student_award_creation(): void
    {
        $staff = $this->userWithRole('staff');
        $year = AcademicYear::factory()->closed()->create();
        $enrollment = $this->enrollmentInYear($year);

        $this->expectException(InvalidArgumentException::class);

        $this->service->createStudentAward(
            $staff,
            $this->studentAwardData($year),
            [$enrollment->id],
        );
    }

    public function test_active_student_awards_window_allows_student_award_creation(): void
    {
        $staff = $this->userWithRole('staff');
        Personnel::factory()->create(['user_id' => $staff->id]);
        $year = AcademicYear::factory()->closed()->create();
        $enrollment = $this->enrollmentInYear($year);
        $window = HistoricalEntryWindow::factory()->create(['academic_year_id' => $year->id]);
        $window->modules()->create(['module' => AwardService::MODULE_STUDENT_AWARDS]);

        $award = $this->service->createStudentAward(
            $staff,
            $this->studentAwardData($year),
            [$enrollment->id],
        );

        $this->assertSame(Award::STATUS_PUBLISHED, $award->status);
    }

    public function test_legacy_student_awards_window_allows_school_award_creation(): void
    {
        $admin = $this->userWithRole('admin');
        Personnel::factory()->create(['user_id' => $admin->id]);
        $year = $this->closedSchoolYear();
        $window = HistoricalEntryWindow::factory()->create(['academic_year_id' => $year->id]);
        $window->modules()->create(['module' => AwardService::MODULE_STUDENT_AWARDS]);

        $award = $this->service->createSchoolAward(
            $admin,
            $this->schoolAwardData($year),
        );

        $this->assertSame(Award::STATUS_APPROVED, $award->status);
    }

    public function test_legacy_school_awards_window_allows_student_award_creation(): void
    {
        $staff = $this->userWithRole('staff');
        Personnel::factory()->create(['user_id' => $staff->id]);
        $year = AcademicYear::factory()->closed()->create();
        $enrollment = $this->enrollmentInYear($year);
        $window = HistoricalEntryWindow::factory()->create(['academic_year_id' => $year->id]);
        $window->modules()->create(['module' => AwardService::MODULE_SCHOOL_AWARDS]);

        $award = $this->service->createStudentAward(
            $staff,
            $this->studentAwardData($year),
            [$enrollment->id],
        );

        $this->assertSame(Award::STATUS_PUBLISHED, $award->status);
    }

    public function test_school_awards_window_allows_admin_to_create_approved_award(): void
    {
        $admin = $this->userWithRole('admin');
        Personnel::factory()->create(['user_id' => $admin->id]);
        $year = $this->closedSchoolYear();
        $window = HistoricalEntryWindow::factory()->create(['academic_year_id' => $year->id]);
        $window->modules()->create(['module' => AwardService::MODULE_SCHOOL_AWARDS]);

        $award = $this->service->createSchoolAward(
            $admin,
            $this->schoolAwardData($year),
        );

        $this->assertSame(Award::STATUS_APPROVED, $award->status);
        $this->assertSame($admin->id, $award->approved_by);
    }

    public function test_closed_year_without_window_blocks_school_award_creation(): void
    {
        $admin = $this->userWithRole('admin');
        Personnel::factory()->create(['user_id' => $admin->id]);
        $year = $this->closedSchoolYear();

        $this->expectException(InvalidArgumentException::class);

        $this->service->createSchoolAward(
            $admin,
            $this->schoolAwardData($year),
        );
    }
}
