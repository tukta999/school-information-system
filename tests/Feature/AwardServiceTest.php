<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\Award;
use App\Models\ClassGroup;
use App\Models\HistoricalEntryWindow;
use App\Models\Personnel;
use App\Models\StudentEnrollment;
use App\Models\User;
use App\Services\AwardService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

class AwardServiceTest extends TestCase
{
    use RefreshDatabase;

    private AwardService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\RolePermissionSeeder::class);
        $this->service = app(AwardService::class);
    }

    private function staffUser(): User
    {
        $user = User::factory()->create();
        $user->assignRole('staff');

        return $user;
    }

    private function adminUser(): User
    {
        $user = User::factory()->create();
        $user->assignRole('admin');

        return $user;
    }

    private function enrollmentInYear(AcademicYear $year): StudentEnrollment
    {
        $classGroup = ClassGroup::factory()->create(['academic_year_id' => $year->id]);

        return StudentEnrollment::factory()->withClassGroupInYear($classGroup)->create();
    }

    public function test_creating_student_award_publishes_immediately(): void
    {
        $staff = $this->staffUser();
        $year = AcademicYear::factory()->create();
        $enrollment = $this->enrollmentInYear($year);
        $personnel = Personnel::factory()->create();

        $award = $this->service->createStudentAward($staff, [
            'academic_year_id' => $year->id,
            'title' => 'รางวัลคณิตศาสตร์',
            'award_level' => Award::LEVEL_SCHOOL,
            'result' => 'ชนะเลิศ',
            'organizer' => 'โรงเรียน',
            'award_date' => now()->toDateString(),
        ], [$enrollment->id], [
            ['personnel_id' => $personnel->id, 'duty_role' => 'ครูผู้ฝึกสอน'],
        ]);

        $this->assertEquals(Award::STATUS_PUBLISHED, $award->status);
        $this->assertNotNull($award->published_at);
        $this->assertEquals($staff->id, $award->created_by);
        $this->assertCount(1, $award->studentRecipients);
        $this->assertCount(1, $award->personnel);
    }

    public function test_student_award_requires_at_least_one_recipient(): void
    {
        $staff = $this->staffUser();
        $year = AcademicYear::factory()->create();

        $this->expectException(InvalidArgumentException::class);

        $this->service->createStudentAward($staff, [
            'academic_year_id' => $year->id,
            'title' => 'รางวัลคณิตศาสตร์',
            'award_level' => Award::LEVEL_SCHOOL,
            'result' => 'ชนะเลิศ',
            'organizer' => 'โรงเรียน',
            'award_date' => now()->toDateString(),
        ], []);
    }

    public function test_teacher_cannot_edit_another_teachers_student_award(): void
    {
        $owner = $this->staffUser();
        $other = $this->staffUser();
        $year = AcademicYear::factory()->create();
        $enrollment = $this->enrollmentInYear($year);

        $award = $this->service->createStudentAward($owner, [
            'academic_year_id' => $year->id,
            'title' => 'รางวัลคณิตศาสตร์',
            'award_level' => Award::LEVEL_SCHOOL,
            'result' => 'ชนะเลิศ',
            'organizer' => 'โรงเรียน',
            'award_date' => now()->toDateString(),
        ], [$enrollment->id]);

        $this->expectException(InvalidArgumentException::class);

        $this->service->updateStudentAward($other, $award, [
            'academic_year_id' => $year->id,
            'title' => 'แก้ไขแล้ว',
            'award_level' => Award::LEVEL_SCHOOL,
            'result' => 'ชนะเลิศ',
            'organizer' => 'โรงเรียน',
            'award_date' => now()->toDateString(),
        ], [$enrollment->id]);
    }

    public function test_admin_can_edit_any_student_award(): void
    {
        $owner = $this->staffUser();
        $admin = $this->adminUser();
        $year = AcademicYear::factory()->create();
        $enrollment = $this->enrollmentInYear($year);

        $award = $this->service->createStudentAward($owner, [
            'academic_year_id' => $year->id,
            'title' => 'รางวัลคณิตศาสตร์',
            'award_level' => Award::LEVEL_SCHOOL,
            'result' => 'ชนะเลิศ',
            'organizer' => 'โรงเรียน',
            'award_date' => now()->toDateString(),
        ], [$enrollment->id]);

        $updated = $this->service->updateStudentAward($admin, $award, [
            'academic_year_id' => $year->id,
            'title' => 'แก้ไขโดยแอดมิน',
            'award_level' => Award::LEVEL_SCHOOL,
            'result' => 'ชนะเลิศ',
            'organizer' => 'โรงเรียน',
            'award_date' => now()->toDateString(),
        ], [$enrollment->id]);

        $this->assertEquals('แก้ไขโดยแอดมิน', $updated->title);
    }

    public function test_school_award_draft_to_pending_to_approved_workflow(): void
    {
        $staff = $this->staffUser();
        $admin = $this->adminUser();
        $year = AcademicYear::factory()->create();

        $award = $this->service->createSchoolAwardDraft($staff, [
            'academic_year_id' => $year->id,
            'title' => 'รางวัลโรงเรียนดีเด่น',
            'award_level' => Award::LEVEL_PROVINCE,
            'result' => 'ชนะเลิศ',
            'organizer' => 'สพฐ',
            'award_date' => now()->toDateString(),
            'school_name_snapshot' => 'โรงเรียนทดสอบ',
        ]);

        $this->assertEquals(Award::STATUS_DRAFT, $award->status);

        $submitted = $this->service->submitSchoolAward($staff, $award);
        $this->assertEquals(Award::STATUS_PENDING, $submitted->status);
        $this->assertEquals($staff->id, $submitted->submitted_by);

        $approved = $this->service->approveSchoolAward($admin, $submitted);
        $this->assertEquals(Award::STATUS_APPROVED, $approved->status);
        $this->assertEquals($admin->id, $approved->approved_by);
    }

    public function test_school_award_rejection_can_be_edited_and_resubmitted(): void
    {
        $staff = $this->staffUser();
        $admin = $this->adminUser();
        $year = AcademicYear::factory()->create();

        $award = $this->service->createSchoolAwardDraft($staff, [
            'academic_year_id' => $year->id,
            'title' => 'รางวัลโรงเรียนดีเด่น',
            'award_level' => Award::LEVEL_PROVINCE,
            'result' => 'ชนะเลิศ',
            'organizer' => 'สพฐ',
            'award_date' => now()->toDateString(),
            'school_name_snapshot' => 'โรงเรียนทดสอบ',
        ]);

        $this->service->submitSchoolAward($staff, $award);
        $rejected = $this->service->rejectSchoolAward($admin, $award->refresh(), 'ข้อมูลไม่ครบถ้วน');

        $this->assertEquals(Award::STATUS_REJECTED, $rejected->status);
        $this->assertEquals('ข้อมูลไม่ครบถ้วน', $rejected->rejection_reason);

        $updated = $this->service->updateSchoolAward($staff, $rejected, [
            'academic_year_id' => $year->id,
            'title' => 'รางวัลโรงเรียนดีเด่น (แก้ไข)',
            'award_level' => Award::LEVEL_PROVINCE,
            'result' => 'ชนะเลิศ',
            'organizer' => 'สพฐ',
            'award_date' => now()->toDateString(),
            'school_name_snapshot' => 'โรงเรียนทดสอบ',
        ]);

        $resubmitted = $this->service->submitSchoolAward($staff, $updated);
        $this->assertEquals(Award::STATUS_PENDING, $resubmitted->status);
        $this->assertNull($resubmitted->rejection_reason);
    }

    public function test_staff_cannot_approve_school_award(): void
    {
        $staff = $this->staffUser();
        $year = AcademicYear::factory()->create();

        $award = $this->service->createSchoolAwardDraft($staff, [
            'academic_year_id' => $year->id,
            'title' => 'รางวัลโรงเรียนดีเด่น',
            'award_level' => Award::LEVEL_PROVINCE,
            'result' => 'ชนะเลิศ',
            'organizer' => 'สพฐ',
            'award_date' => now()->toDateString(),
            'school_name_snapshot' => 'โรงเรียนทดสอบ',
        ]);
        $this->service->submitSchoolAward($staff, $award);

        $this->expectException(InvalidArgumentException::class);
        $this->service->approveSchoolAward($staff, $award->refresh());
    }

    public function test_executive_cannot_approve_school_award(): void
    {
        $staff = $this->staffUser();
        $executive = User::factory()->create();
        $executive->assignRole('executive');
        $year = AcademicYear::factory()->create();

        $award = $this->service->createSchoolAwardDraft($staff, [
            'academic_year_id' => $year->id,
            'title' => 'รางวัลโรงเรียนดีเด่น',
            'award_level' => Award::LEVEL_PROVINCE,
            'result' => 'ชนะเลิศ',
            'organizer' => 'สพฐ',
            'award_date' => now()->toDateString(),
            'school_name_snapshot' => 'โรงเรียนทดสอบ',
        ]);
        $this->service->submitSchoolAward($staff, $award);

        $this->expectException(InvalidArgumentException::class);
        $this->service->approveSchoolAward($executive, $award->refresh());
    }

    public function test_admin_created_school_award_still_requires_approval(): void
    {
        $admin = $this->adminUser();
        $year = AcademicYear::factory()->create();

        $award = $this->service->createSchoolAwardDraft($admin, [
            'academic_year_id' => $year->id,
            'title' => 'รางวัลโรงเรียนดีเด่น',
            'award_level' => Award::LEVEL_PROVINCE,
            'result' => 'ชนะเลิศ',
            'organizer' => 'สพฐ',
            'award_date' => now()->toDateString(),
            'school_name_snapshot' => 'โรงเรียนทดสอบ',
        ]);

        $this->assertEquals(Award::STATUS_DRAFT, $award->status);

        $submitted = $this->service->submitSchoolAward($admin, $award);
        $this->assertEquals(Award::STATUS_PENDING, $submitted->status);

        $approved = $this->service->approveSchoolAward($admin, $submitted);
        $this->assertEquals(Award::STATUS_APPROVED, $approved->status);
    }

    public function test_pending_school_award_cannot_be_edited_by_owner(): void
    {
        $staff = $this->staffUser();
        $year = AcademicYear::factory()->create();

        $award = $this->service->createSchoolAwardDraft($staff, [
            'academic_year_id' => $year->id,
            'title' => 'รางวัลโรงเรียนดีเด่น',
            'award_level' => Award::LEVEL_PROVINCE,
            'result' => 'ชนะเลิศ',
            'organizer' => 'สพฐ',
            'award_date' => now()->toDateString(),
            'school_name_snapshot' => 'โรงเรียนทดสอบ',
        ]);
        $this->service->submitSchoolAward($staff, $award);

        $this->expectException(InvalidArgumentException::class);

        $this->service->updateSchoolAward($staff, $award->refresh(), [
            'academic_year_id' => $year->id,
            'title' => 'แก้ไขไม่ได้',
            'award_level' => Award::LEVEL_PROVINCE,
            'result' => 'ชนะเลิศ',
            'organizer' => 'สพฐ',
            'award_date' => now()->toDateString(),
            'school_name_snapshot' => 'โรงเรียนทดสอบ',
        ]);
    }

    public function test_approved_school_award_cannot_be_edited_by_owner(): void
    {
        $staff = $this->staffUser();
        $admin = $this->adminUser();
        $year = AcademicYear::factory()->create();

        $award = $this->service->createSchoolAwardDraft($staff, [
            'academic_year_id' => $year->id,
            'title' => 'รางวัลโรงเรียนดีเด่น',
            'award_level' => Award::LEVEL_PROVINCE,
            'result' => 'ชนะเลิศ',
            'organizer' => 'สพฐ',
            'award_date' => now()->toDateString(),
            'school_name_snapshot' => 'โรงเรียนทดสอบ',
        ]);
        $this->service->submitSchoolAward($staff, $award);
        $this->service->approveSchoolAward($admin, $award->refresh());

        $this->expectException(InvalidArgumentException::class);

        $this->service->updateSchoolAward($staff, $award->refresh(), [
            'academic_year_id' => $year->id,
            'title' => 'แก้ไขไม่ได้',
            'award_level' => Award::LEVEL_PROVINCE,
            'result' => 'ชนะเลิศ',
            'organizer' => 'สพฐ',
            'award_date' => now()->toDateString(),
            'school_name_snapshot' => 'โรงเรียนทดสอบ',
        ]);
    }

    public function test_closed_year_without_window_blocks_student_award_creation(): void
    {
        $staff = $this->staffUser();
        $year = AcademicYear::factory()->closed()->create();
        $enrollment = $this->enrollmentInYear($year);

        $this->expectException(InvalidArgumentException::class);

        $this->service->createStudentAward($staff, [
            'academic_year_id' => $year->id,
            'title' => 'รางวัลคณิตศาสตร์',
            'award_level' => Award::LEVEL_SCHOOL,
            'result' => 'ชนะเลิศ',
            'organizer' => 'โรงเรียน',
            'award_date' => now()->toDateString(),
        ], [$enrollment->id]);
    }

    public function test_active_historical_entry_window_allows_student_award_creation(): void
    {
        $staff = $this->staffUser();
        Personnel::factory()->create(['user_id' => $staff->id]);
        $year = AcademicYear::factory()->closed()->create();
        $enrollment = $this->enrollmentInYear($year);

        $window = HistoricalEntryWindow::factory()->create(['academic_year_id' => $year->id]);
        $window->modules()->create(['module' => 'student_awards']);

        $award = $this->service->createStudentAward($staff, [
            'academic_year_id' => $year->id,
            'title' => 'รางวัลคณิตศาสตร์',
            'award_level' => Award::LEVEL_SCHOOL,
            'result' => 'ชนะเลิศ',
            'organizer' => 'โรงเรียน',
            'award_date' => now()->toDateString(),
        ], [$enrollment->id]);

        $this->assertEquals(Award::STATUS_PUBLISHED, $award->status);
    }

    public function test_student_awards_window_does_not_allow_school_award_creation(): void
    {
        $staff = $this->staffUser();
        Personnel::factory()->create(['user_id' => $staff->id]);
        $year = AcademicYear::factory()->closed()->create();

        $window = HistoricalEntryWindow::factory()->create(['academic_year_id' => $year->id]);
        $window->modules()->create(['module' => 'student_awards']);

        $this->expectException(InvalidArgumentException::class);

        $this->service->createSchoolAwardDraft($staff, [
            'academic_year_id' => $year->id,
            'title' => 'รางวัลโรงเรียนดีเด่น',
            'award_level' => Award::LEVEL_PROVINCE,
            'result' => 'ชนะเลิศ',
            'organizer' => 'สพฐ',
            'award_date' => now()->toDateString(),
            'school_name_snapshot' => 'โรงเรียนทดสอบ',
        ]);
    }

    public function test_school_awards_window_does_not_allow_student_award_creation(): void
    {
        $staff = $this->staffUser();
        Personnel::factory()->create(['user_id' => $staff->id]);
        $year = AcademicYear::factory()->closed()->create();
        $enrollment = $this->enrollmentInYear($year);

        $window = HistoricalEntryWindow::factory()->create(['academic_year_id' => $year->id]);
        $window->modules()->create(['module' => 'school_awards']);

        $this->expectException(InvalidArgumentException::class);

        $this->service->createStudentAward($staff, [
            'academic_year_id' => $year->id,
            'title' => 'รางวัลคณิตศาสตร์',
            'award_level' => Award::LEVEL_SCHOOL,
            'result' => 'ชนะเลิศ',
            'organizer' => 'โรงเรียน',
            'award_date' => now()->toDateString(),
        ], [$enrollment->id]);
    }

    public function test_school_awards_window_allows_school_award_creation(): void
    {
        $staff = $this->staffUser();
        Personnel::factory()->create(['user_id' => $staff->id]);
        $year = AcademicYear::factory()->closed()->create();

        $window = HistoricalEntryWindow::factory()->create(['academic_year_id' => $year->id]);
        $window->modules()->create(['module' => 'school_awards']);

        $award = $this->service->createSchoolAwardDraft($staff, [
            'academic_year_id' => $year->id,
            'title' => 'รางวัลโรงเรียนดีเด่น',
            'award_level' => Award::LEVEL_PROVINCE,
            'result' => 'ชนะเลิศ',
            'organizer' => 'สพฐ',
            'award_date' => now()->toDateString(),
            'school_name_snapshot' => 'โรงเรียนทดสอบ',
        ]);

        $this->assertEquals(Award::STATUS_DRAFT, $award->status);
    }

    public function test_closed_year_without_review_window_blocks_school_award_approval(): void
    {
        $staff = $this->staffUser();
        $admin = $this->adminUser();
        $openYear = AcademicYear::factory()->create();

        $award = $this->service->createSchoolAwardDraft($staff, [
            'academic_year_id' => $openYear->id,
            'title' => 'รางวัลโรงเรียนดีเด่น',
            'award_level' => Award::LEVEL_PROVINCE,
            'result' => 'ชนะเลิศ',
            'organizer' => 'สพฐ',
            'award_date' => now()->toDateString(),
            'school_name_snapshot' => 'โรงเรียนทดสอบ',
        ]);
        $this->service->submitSchoolAward($staff, $award);

        $openYear->update(['status' => 'closed']);

        $this->expectException(InvalidArgumentException::class);
        $this->service->approveSchoolAward($admin, $award->refresh());
    }
}
