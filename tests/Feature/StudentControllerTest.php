<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\ClassGroup;
use App\Models\HistoricalEntryWindow;
use App\Models\Student;
use App\Models\StudentEnrollment;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StudentControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
    }

    private function userWithRole(string $role): User
    {
        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }

    private function enrolledStudent(AcademicYear $year): StudentEnrollment
    {
        $classGroup = ClassGroup::factory()->create(['academic_year_id' => $year->id]);

        return StudentEnrollment::factory()->create([
            'academic_year_id' => $year->id,
            'class_group_id' => $classGroup->id,
        ]);
    }

    // --- RBAC: index/view ---

    public function test_staff_can_view_index(): void
    {
        $year = AcademicYear::factory()->open()->create();
        $this->enrolledStudent($year);

        $response = $this->actingAs($this->userWithRole('staff'))
            ->get(route('students.index', ['academic_year_id' => $year->id]));

        $response->assertOk();
    }

    public function test_guest_cannot_view_index(): void
    {
        $response = $this->get(route('students.index'));

        $response->assertRedirect(route('login'));
    }

    public function test_staff_cannot_export(): void
    {
        $year = AcademicYear::factory()->open()->create();

        $response = $this->actingAs($this->userWithRole('staff'))
            ->get(route('students.export', ['academic_year_id' => $year->id]));

        $response->assertForbidden();
    }

    public function test_executive_can_export(): void
    {
        $year = AcademicYear::factory()->open()->create();
        $this->enrolledStudent($year);

        $response = $this->actingAs($this->userWithRole('executive'))
            ->get(route('students.export', ['academic_year_id' => $year->id]));

        $response->assertOk();
        $response->assertHeader('Content-Type', 'text/csv; charset=UTF-8');
    }

    public function test_staff_cannot_access_create_form(): void
    {
        $response = $this->actingAs($this->userWithRole('staff'))
            ->get(route('students.create'));

        $response->assertForbidden();
    }

    public function test_executive_cannot_access_create_form(): void
    {
        $response = $this->actingAs($this->userWithRole('executive'))
            ->get(route('students.create'));

        $response->assertForbidden();
    }

    public function test_admin_can_access_create_form(): void
    {
        AcademicYear::factory()->open()->create();

        $response = $this->actingAs($this->userWithRole('admin'))
            ->get(route('students.create'));

        $response->assertOk();
    }

    // --- Academic year dropdown filtering ---

    public function test_index_academic_year_dropdown_excludes_years_before_2566(): void
    {
        $validYear = AcademicYear::create([
            'year_be' => 2567,
            'status' => 'open',
        ]);
        $this->enrolledStudent($validYear);

        $invalidYear = AcademicYear::factory()->open()->create();

        $response = $this->actingAs($this->userWithRole('admin'))
            ->get(route('students.index'));

        $response->assertOk();
        $academicYears = $response->viewData('academicYears');

        $this->assertTrue($academicYears->contains('id', $validYear->id));
        $this->assertFalse($academicYears->contains('id', $invalidYear->id));
        $this->assertTrue($academicYears->every(fn (AcademicYear $year) => $year->year_be >= 2566));
    }

    public function test_create_form_academic_year_dropdown_excludes_years_before_2566(): void
    {
        $validYear = AcademicYear::create([
            'year_be' => 2568,
            'status' => 'open',
        ]);
        $invalidYear = AcademicYear::factory()->open()->create();

        $response = $this->actingAs($this->userWithRole('admin'))
            ->get(route('students.create'));

        $response->assertOk();
        $academicYears = $response->viewData('academicYears');

        $this->assertTrue($academicYears->contains('id', $validYear->id));
        $this->assertFalse($academicYears->contains('id', $invalidYear->id));
    }

    public function test_show_available_years_dropdown_excludes_years_before_2566(): void
    {
        $year = AcademicYear::create(['year_be' => 2566, 'status' => 'open']);
        $enrollment = $this->enrolledStudent($year);

        $invalidYear = AcademicYear::factory()->open()->create();

        $response = $this->actingAs($this->userWithRole('admin'))
            ->get(route('students.show', $enrollment->student_id));

        $response->assertOk();
        $availableYears = $response->viewData('availableYears');

        $this->assertFalse($availableYears->contains('id', $invalidYear->id));
        $this->assertTrue($availableYears->every(fn (AcademicYear $year) => $year->year_be >= 2566));
    }

    public function test_create_class_group_modal_has_no_nested_form_and_buttons_are_type_button(): void
    {
        AcademicYear::factory()->open()->create();

        $response = $this->actingAs($this->userWithRole('admin'))
            ->get(route('students.create'));

        $response->assertOk();

        $html = $response->getContent();
        $modalStart = strpos($html, 'id="createClassGroupModal-create"');
        $this->assertNotFalse($modalStart, 'ไม่พบ modal สร้างห้องเรียนในหน้า create');

        $modalEnd = strpos($html, '</main>', $modalStart);
        $modalHtml = substr($html, $modalStart, ($modalEnd ?: strlen($html)) - $modalStart);

        $this->assertStringNotContainsString('<form', $modalHtml, 'Modal สร้างห้องเรียนต้องไม่มี <form> ซ้อนอยู่ในฟอร์มนักเรียนหลัก');

        preg_match_all('/<button[^>]*data-(?:create-submit|bs-dismiss="modal")[^>]*>/', $modalHtml, $modalButtons);
        $this->assertNotEmpty($modalButtons[0], 'ไม่พบปุ่มภายใน modal สร้างห้องเรียน');
        foreach ($modalButtons[0] as $buttonTag) {
            $this->assertMatchesRegularExpression('/type="button"/', $buttonTag, "ปุ่มใน modal ต้องเป็น type=\"button\": {$buttonTag}");
        }

        $this->assertMatchesRegularExpression(
            '/<button[^>]*data-bs-toggle="modal"[^>]*type="button"|<button[^>]*type="button"[^>]*data-bs-toggle="modal"/',
            $html,
            'ปุ่มเปิด modal (+ สร้างห้องเรียน) ต้องเป็น type="button"'
        );
    }

    public function test_edit_class_group_modal_fields_have_no_required_attribute(): void
    {
        $year = AcademicYear::factory()->open()->create();
        $enrollment = $this->enrolledStudent($year);

        // Modal สร้างห้องเรียนถูก include อยู่ภายในฟอร์มแก้ไขนักเรียนหลัก (ไม่มี <form> ซ้อน)
        // และซ่อนด้วย display:none จนกว่าจะเปิด modal ถ้าฟิลด์ในนี้มี required
        // browser จะ block การ submit ฟอร์มหลักแบบเงียบ ๆ เพราะ focus ฟิลด์ที่ถูกซ่อนไม่ได้
        $response = $this->actingAs($this->userWithRole('admin'))
            ->get(route('students.edit', $enrollment->student));

        $response->assertOk();

        $html = $response->getContent();
        $modalStart = strpos($html, 'id="createClassGroupModal-edit"');
        $this->assertNotFalse($modalStart, 'ไม่พบ modal สร้างห้องเรียนในหน้า edit');

        $modalEnd = strpos($html, '</main>', $modalStart);
        $modalHtml = substr($html, $modalStart, ($modalEnd ?: strlen($html)) - $modalStart);

        preg_match('/<select[^>]*data-new-grade-level[^>]*>/', $modalHtml, $gradeLevelTag);
        preg_match('/<input[^>]*data-new-room-number[^>]*>/', $modalHtml, $roomNumberTag);

        $this->assertNotEmpty($gradeLevelTag, 'ไม่พบฟิลด์ชั้นในโมดัลสร้างห้องเรียน');
        $this->assertNotEmpty($roomNumberTag, 'ไม่พบฟิลด์เลขห้องในโมดัลสร้างห้องเรียน');
        $this->assertDoesNotMatchRegularExpression('/\brequired\b/', $gradeLevelTag[0], 'ฟิลด์ชั้นในโมดัลต้องไม่มี required เพราะจะ block การ submit ฟอร์มหลัก');
        $this->assertDoesNotMatchRegularExpression('/\brequired\b/', $roomNumberTag[0], 'ฟิลด์เลขห้องในโมดัลต้องไม่มี required เพราะจะ block การ submit ฟอร์มหลัก');
    }

    public function test_super_admin_bypasses_all_permission_checks(): void
    {
        $superAdmin = $this->userWithRole('super_admin');

        $response = $this->actingAs($superAdmin)->get(route('students.create'));

        $response->assertOk();
    }

    // --- CRUD ---

    public function test_admin_can_create_student_with_enrollment(): void
    {
        $admin = $this->userWithRole('admin');
        $year = AcademicYear::factory()->open()->create();
        $classGroup = ClassGroup::factory()->create([
            'academic_year_id' => $year->id,
            'grade_level' => 2,
            'room_number' => 3,
        ]);

        $response = $this->actingAs($admin)->post(route('students.store'), [
            'student_code' => '99999',
            'prefix' => 'เด็กชาย',
            'first_name' => 'ทดสอบ',
            'last_name' => 'ระบบ',
            'status' => Student::STATUS_ACTIVE,
            'academic_year_id' => $year->id,
            'class_group_id' => $classGroup->id,
            'student_number' => 5,
            'enrollment_status' => StudentEnrollment::STATUS_ENROLLED,
        ]);

        $student = Student::byCode('99999')->first();
        $response->assertRedirect(route('students.index'));
        $this->assertNotNull($student);
        $this->assertDatabaseHas('student_enrollments', [
            'student_id' => $student->id,
            'academic_year_id' => $year->id,
            'class_group_id' => $classGroup->id,
        ]);
    }

    public function test_create_rejects_duplicate_student_code(): void
    {
        $admin = $this->userWithRole('admin');
        $year = AcademicYear::factory()->open()->create();
        $classGroup = ClassGroup::factory()->create(['academic_year_id' => $year->id]);
        $existing = Student::factory()->create();

        $response = $this->actingAs($admin)->post(route('students.store'), [
            'student_code' => $existing->student_code,
            'prefix' => 'เด็กชาย',
            'first_name' => 'ทดสอบ',
            'last_name' => 'ระบบ',
            'status' => Student::STATUS_ACTIVE,
            'academic_year_id' => $year->id,
            'class_group_id' => $classGroup->id,
            'student_number' => 1,
            'enrollment_status' => StudentEnrollment::STATUS_ENROLLED,
        ]);

        $response->assertSessionHasErrors('student_code');
    }

    public function test_create_rejects_class_group_not_in_selected_year(): void
    {
        $admin = $this->userWithRole('admin');
        $year = AcademicYear::factory()->open()->create();
        $otherYear = AcademicYear::factory()->open()->create();
        $classGroup = ClassGroup::factory()->create(['academic_year_id' => $otherYear->id]);

        $response = $this->actingAs($admin)->post(route('students.store'), [
            'student_code' => '88888',
            'prefix' => 'เด็กชาย',
            'first_name' => 'ทดสอบ',
            'last_name' => 'ระบบ',
            'status' => Student::STATUS_ACTIVE,
            'academic_year_id' => $year->id,
            'class_group_id' => $classGroup->id,
            'student_number' => 1,
            'enrollment_status' => StudentEnrollment::STATUS_ENROLLED,
        ]);

        $response->assertSessionHasErrors('class_group_id');
    }

    public function test_staff_cannot_create_student(): void
    {
        $staff = $this->userWithRole('staff');
        $year = AcademicYear::factory()->open()->create();
        $classGroup = ClassGroup::factory()->create(['academic_year_id' => $year->id]);

        $response = $this->actingAs($staff)->post(route('students.store'), [
            'student_code' => '77777',
            'prefix' => 'เด็กชาย',
            'first_name' => 'ทดสอบ',
            'last_name' => 'ระบบ',
            'status' => Student::STATUS_ACTIVE,
            'academic_year_id' => $year->id,
            'class_group_id' => $classGroup->id,
            'student_number' => 1,
            'enrollment_status' => StudentEnrollment::STATUS_ENROLLED,
        ]);

        $response->assertForbidden();
    }

    public function test_admin_can_update_student(): void
    {
        $admin = $this->userWithRole('admin');
        $year = AcademicYear::factory()->open()->create();
        $enrollment = $this->enrolledStudent($year);
        $student = $enrollment->student;
        $newClassGroup = ClassGroup::factory()->create(['academic_year_id' => $year->id]);

        $response = $this->actingAs($admin)->put(route('students.update', $student), [
            'student_code' => $student->student_code,
            'prefix' => $student->prefix,
            'first_name' => 'ชื่อใหม่',
            'last_name' => $student->last_name,
            'status' => Student::STATUS_ACTIVE,
            'academic_year_id' => $year->id,
            'class_group_id' => $newClassGroup->id,
            'student_number' => 99,
            'enrollment_status' => StudentEnrollment::STATUS_TRANSFERRED,
        ]);

        $response->assertRedirect(route('students.show', $student));
        $response->assertSessionHasNoErrors();
        $this->assertEquals('ชื่อใหม่', $student->refresh()->first_name);

        $enrollment->refresh();
        $this->assertEquals($newClassGroup->id, $enrollment->class_group_id);
        $this->assertEquals(99, $enrollment->student_number);
        $this->assertEquals(StudentEnrollment::STATUS_TRANSFERRED, $enrollment->status);
    }

    public function test_toggle_status_flips_active_and_inactive_without_deleting(): void
    {
        $admin = $this->userWithRole('admin');
        $student = Student::factory()->create(['status' => Student::STATUS_ACTIVE]);

        $response = $this->actingAs($admin)->patch(route('students.toggle-status', $student));

        $response->assertRedirect(route('students.show', $student));
        $this->assertEquals(Student::STATUS_INACTIVE, $student->refresh()->status);
        $this->assertDatabaseHas('students', ['id' => $student->id]);
    }

    public function test_show_displays_enrollment_history(): void
    {
        $year = AcademicYear::factory()->open()->create();
        $enrollment = $this->enrolledStudent($year);

        $response = $this->actingAs($this->userWithRole('staff'))
            ->get(route('students.show', $enrollment->student));

        $response->assertOk();
        $response->assertSee($enrollment->student->student_code);
    }

    // --- Search / filter / sort / pagination ---

    public function test_index_search_filters_by_student_code(): void
    {
        $year = AcademicYear::factory()->open()->create();
        $classGroup = ClassGroup::factory()->create(['academic_year_id' => $year->id]);

        $matching = Student::factory()->create(['student_code' => 'FINDME01']);
        StudentEnrollment::factory()->create([
            'student_id' => $matching->id,
            'academic_year_id' => $year->id,
            'class_group_id' => $classGroup->id,
        ]);

        $other = Student::factory()->create(['student_code' => 'OTHER02']);
        StudentEnrollment::factory()->create([
            'student_id' => $other->id,
            'academic_year_id' => $year->id,
            'class_group_id' => ClassGroup::factory()->create(['academic_year_id' => $year->id])->id,
        ]);

        $response = $this->actingAs($this->userWithRole('staff'))
            ->get(route('students.index', ['academic_year_id' => $year->id, 'q' => 'FINDME01']));

        $response->assertOk();
        $response->assertSee('FINDME01');
        $response->assertDontSee('OTHER02');
    }

    public function test_index_filters_by_grade_level_and_room_number(): void
    {
        $year = AcademicYear::factory()->open()->create();
        $classGroupA = ClassGroup::factory()->create(['academic_year_id' => $year->id, 'grade_level' => 1, 'room_number' => 1]);
        $classGroupB = ClassGroup::factory()->create(['academic_year_id' => $year->id, 'grade_level' => 2, 'room_number' => 2]);

        $enrollmentA = StudentEnrollment::factory()->create(['academic_year_id' => $year->id, 'class_group_id' => $classGroupA->id]);
        $enrollmentB = StudentEnrollment::factory()->create(['academic_year_id' => $year->id, 'class_group_id' => $classGroupB->id]);

        $response = $this->actingAs($this->userWithRole('staff'))
            ->get(route('students.index', ['academic_year_id' => $year->id, 'grade_level' => 1, 'room_number' => 1]));

        $response->assertOk();
        $response->assertSee($enrollmentA->student->student_code);
        $response->assertDontSee($enrollmentB->student->student_code);
    }

    public function test_index_paginates_results(): void
    {
        $year = AcademicYear::factory()->open()->create();
        $classGroup = ClassGroup::factory()->create(['academic_year_id' => $year->id]);

        StudentEnrollment::factory()->count(25)->create([
            'academic_year_id' => $year->id,
            'class_group_id' => $classGroup->id,
        ]);

        $response = $this->actingAs($this->userWithRole('staff'))
            ->get(route('students.index', ['academic_year_id' => $year->id]));

        $response->assertOk();
        $response->assertViewHas('enrollments', fn ($paginator) => $paginator->count() === 20 && $paginator->total() === 25);
    }

    // --- Closed year / historical entry window gate ---

    public function test_cannot_edit_student_in_closed_year_without_window(): void
    {
        $admin = $this->userWithRole('admin');
        $year = AcademicYear::factory()->closed()->create();
        $classGroup = ClassGroup::factory()->create(['academic_year_id' => $year->id]);
        $enrollment = StudentEnrollment::factory()->create([
            'academic_year_id' => $year->id,
            'class_group_id' => $classGroup->id,
        ]);
        $student = $enrollment->student;

        $response = $this->actingAs($admin)->put(route('students.update', $student), [
            'student_code' => $student->student_code,
            'prefix' => $student->prefix,
            'first_name' => 'ใหม่',
            'last_name' => $student->last_name,
            'status' => Student::STATUS_ACTIVE,
            'academic_year_id' => $year->id,
            'class_group_id' => $classGroup->id,
            'student_number' => $enrollment->student_number,
            'enrollment_status' => StudentEnrollment::STATUS_ENROLLED,
        ]);

        $response->assertForbidden();
    }

    public function test_can_edit_student_in_closed_year_with_active_window_in_scope(): void
    {
        $admin = $this->userWithRole('admin');
        \App\Models\Personnel::factory()->create(['user_id' => $admin->id]);
        $year = AcademicYear::factory()->closed()->create();
        $classGroup = ClassGroup::factory()->create(['academic_year_id' => $year->id]);
        $enrollment = StudentEnrollment::factory()->create([
            'academic_year_id' => $year->id,
            'class_group_id' => $classGroup->id,
        ]);
        $student = $enrollment->student;

        $window = HistoricalEntryWindow::factory()->create(['academic_year_id' => $year->id]);
        $window->modules()->create(['module' => 'students']);

        $response = $this->actingAs($admin)->put(route('students.update', $student), [
            'student_code' => $student->student_code,
            'prefix' => $student->prefix,
            'first_name' => 'ใหม่',
            'last_name' => $student->last_name,
            'status' => Student::STATUS_ACTIVE,
            'academic_year_id' => $year->id,
            'class_group_id' => $classGroup->id,
            'student_number' => $enrollment->student_number,
            'enrollment_status' => StudentEnrollment::STATUS_ENROLLED,
        ]);

        $response->assertRedirect(route('students.show', $student));
        $this->assertEquals('ใหม่', $student->refresh()->first_name);
    }
}
