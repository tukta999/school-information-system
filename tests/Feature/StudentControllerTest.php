<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\ClassGroup;
use App\Models\HistoricalEntryWindow;
use App\Models\Personnel;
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
        $year = AcademicYear::factory()->valid()->open()->create();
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
        $year = AcademicYear::factory()->valid()->open()->create();

        $response = $this->actingAs($this->userWithRole('staff'))
            ->get(route('students.export', ['academic_year_id' => $year->id]));

        $response->assertForbidden();
    }

    public function test_executive_can_export(): void
    {
        $year = AcademicYear::factory()->valid()->open()->create();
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
        AcademicYear::factory()->valid()->open()->create();

        $response = $this->actingAs($this->userWithRole('admin'))
            ->get(route('students.create'));

        $response->assertOk();
        $response->assertSee('value="male"', false);
        $response->assertSee('value="female"', false);
        $response->assertDontSee('value="unspecified"', false);
    }

    // --- Academic year dropdown filtering ---

    public function test_index_academic_year_dropdown_excludes_years_before_2565(): void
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
        $this->assertTrue($academicYears->every(fn (AcademicYear $year) => $year->year_be >= 2565));
    }

    public function test_create_form_academic_year_dropdown_excludes_years_before_2565(): void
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

    public function test_show_available_years_dropdown_excludes_years_before_2565(): void
    {
        $year = AcademicYear::create(['year_be' => 2565, 'status' => 'open']);
        $enrollment = $this->enrolledStudent($year);

        $invalidYear = AcademicYear::factory()->open()->create();

        $response = $this->actingAs($this->userWithRole('admin'))
            ->get(route('students.show', $enrollment->student_id));

        $response->assertOk();
        $availableYears = $response->viewData('availableYears');

        $this->assertFalse($availableYears->contains('id', $invalidYear->id));
        $this->assertTrue($availableYears->every(fn (AcademicYear $year) => $year->year_be >= 2565));
    }

    public function test_create_class_group_modal_has_no_nested_form_and_buttons_are_type_button(): void
    {
        AcademicYear::factory()->valid()->open()->create();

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
        $year = AcademicYear::factory()->valid()->open()->create();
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

        preg_match('/<input[^>]*data-new-class-code[^>]*>/', $modalHtml, $classCodeTag);

        $this->assertNotEmpty($classCodeTag, 'ไม่พบฟิลด์รหัสห้องในโมดัลสร้างห้องเรียน');
        $this->assertDoesNotMatchRegularExpression('/\brequired\b/', $classCodeTag[0], 'ฟิลด์รหัสห้องในโมดัลต้องไม่มี required เพราะจะ block การ submit ฟอร์มหลัก');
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
        $year = AcademicYear::factory()->valid()->open()->create();
        $classGroup = ClassGroup::factory()->create([
            'academic_year_id' => $year->id,
            'grade_level' => 2,
            'room_number' => 3,
        ]);

        $response = $this->actingAs($admin)->post(route('students.store'), [
            'student_code' => '99999',
            'prefix' => 'เด็กชาย',
            'gender' => Student::GENDER_MALE,
            'first_name' => 'ทดสอบ',
            'last_name' => 'ระบบ',
            'status' => Student::STATUS_ACTIVE,
            'academic_year_id' => $year->id,
            'class_group_id' => $classGroup->id,
            'student_number' => 5,
            'enrollment_status' => StudentEnrollment::STATUS_ENROLLED,
        ]);

        $student = Student::byCode('99999')->first();
        $response->assertRedirect(route('students.index', ['academic_year_id' => $year->id]));
        $this->assertNotNull($student);
        $this->assertSame(Student::GENDER_MALE, $student->gender);
        $this->assertDatabaseHas('student_enrollments', [
            'student_id' => $student->id,
            'academic_year_id' => $year->id,
            'class_group_id' => $classGroup->id,
            'gender_snapshot' => Student::GENDER_MALE,
        ]);
    }

    public function test_create_rejects_duplicate_student_code(): void
    {
        $admin = $this->userWithRole('admin');
        $year = AcademicYear::factory()->valid()->open()->create();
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
        $year = AcademicYear::factory()->valid()->open()->create();
        $otherYear = AcademicYear::factory()->valid()->open()->create();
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
        $year = AcademicYear::factory()->valid()->open()->create();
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
        $year = AcademicYear::factory()->valid()->open()->create();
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

    public function test_editing_yearly_name_does_not_change_master_identity_by_default(): void
    {
        $admin = $this->userWithRole('admin');
        $year = AcademicYear::factory()->valid()->open()->create();
        $enrollment = $this->enrolledStudent($year);
        $student = $enrollment->student;
        $student->update(['gender' => Student::GENDER_MALE]);
        $masterFirstName = $student->first_name;

        $response = $this->actingAs($admin)->put(route('students.update', $student), [
            'student_code' => $student->student_code,
            'prefix_snapshot' => 'เด็กชาย',
            'gender_snapshot' => Student::GENDER_FEMALE,
            'first_name_snapshot' => 'ชื่อเฉพาะปี',
            'last_name_snapshot' => 'นามสกุลเฉพาะปี',
            'status' => $student->status,
            'academic_year_id' => $year->id,
            'class_group_id' => $enrollment->class_group_id,
            'student_number' => $enrollment->student_number,
            'enrollment_status' => $enrollment->status,
        ]);

        $response->assertSessionHasNoErrors();
        $this->assertSame($masterFirstName, $student->refresh()->first_name);
        $this->assertSame(Student::GENDER_MALE, $student->gender);
        $this->assertSame('ชื่อเฉพาะปี', $enrollment->refresh()->first_name_snapshot);
        $this->assertSame(Student::GENDER_FEMALE, $enrollment->gender_snapshot);
        $this->assertSame('นามสกุลเฉพาะปี', $enrollment->last_name_snapshot);
    }

    public function test_yearly_name_can_be_explicitly_synced_to_master_identity(): void
    {
        $admin = $this->userWithRole('admin');
        $year = AcademicYear::factory()->valid()->open()->create();
        $enrollment = $this->enrolledStudent($year);
        $student = $enrollment->student;

        $response = $this->actingAs($admin)->put(route('students.update', $student), [
            'student_code' => $student->student_code,
            'prefix_snapshot' => 'เด็กหญิง',
            'gender_snapshot' => Student::GENDER_FEMALE,
            'first_name_snapshot' => 'ชื่อปัจจุบัน',
            'last_name_snapshot' => 'นามสกุลปัจจุบัน',
            'sync_master_identity' => '1',
            'status' => $student->status,
            'academic_year_id' => $year->id,
            'class_group_id' => $enrollment->class_group_id,
            'student_number' => $enrollment->student_number,
            'enrollment_status' => $enrollment->status,
        ]);

        $response->assertSessionHasNoErrors();
        $student->refresh();
        $this->assertSame('เด็กหญิง', $student->prefix);
        $this->assertSame(Student::GENDER_FEMALE, $student->gender);
        $this->assertSame('ชื่อปัจจุบัน', $student->first_name);
        $this->assertSame('นามสกุลปัจจุบัน', $student->last_name);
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
        $year = AcademicYear::factory()->valid()->open()->create();
        $enrollment = $this->enrolledStudent($year);

        $response = $this->actingAs($this->userWithRole('staff'))
            ->get(route('students.show', $enrollment->student));

        $response->assertOk();
        $response->assertSee($enrollment->student->student_code);
    }

    // --- Search / filter / sort / pagination ---

    public function test_index_search_filters_by_student_code(): void
    {
        $year = AcademicYear::factory()->valid()->open()->create();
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
        $year = AcademicYear::factory()->valid()->open()->create();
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

    public function test_index_filters_by_canonical_class_code(): void
    {
        $year = AcademicYear::factory()->valid()->open()->create();
        $classGroupA = ClassGroup::factory()->create(['academic_year_id' => $year->id, 'grade_level' => 1, 'room_number' => 1]);
        $classGroupB = ClassGroup::factory()->create(['academic_year_id' => $year->id, 'grade_level' => 2, 'room_number' => 1]);
        $enrollmentA = StudentEnrollment::factory()->create(['academic_year_id' => $year->id, 'class_group_id' => $classGroupA->id]);
        $enrollmentB = StudentEnrollment::factory()->create(['academic_year_id' => $year->id, 'class_group_id' => $classGroupB->id]);

        $response = $this->actingAs($this->userWithRole('staff'))
            ->get(route('students.index', ['academic_year_id' => $year->id, 'class_code' => 'ม.101']));

        $response->assertOk();
        $response->assertSee($enrollmentA->student->student_code);
        $response->assertDontSee($enrollmentB->student->student_code);
    }

    public function test_index_searches_name_snapshot_for_selected_year(): void
    {
        $year = AcademicYear::factory()->valid()->open()->create();
        $enrollment = $this->enrolledStudent($year);
        $enrollment->update([
            'first_name_snapshot' => 'ชื่อย้อนหลังเฉพาะปี',
            'last_name_snapshot' => 'ค้นพบ',
        ]);

        $response = $this->actingAs($this->userWithRole('staff'))
            ->get(route('students.index', ['academic_year_id' => $year->id, 'q' => 'ชื่อย้อนหลังเฉพาะปี']));

        $response->assertOk()->assertSee($enrollment->student->student_code);
    }

    public function test_super_admin_sees_legacy_student_codes_that_need_correction(): void
    {
        $year = AcademicYear::factory()->valid()->open()->create();
        $classGroup = ClassGroup::factory()->create(['academic_year_id' => $year->id]);
        $student = Student::factory()->create(['student_code' => 'STU0002']);
        StudentEnrollment::factory()->create([
            'student_id' => $student->id,
            'academic_year_id' => $year->id,
            'class_group_id' => $classGroup->id,
        ]);

        $response = $this->actingAs($this->userWithRole('super_admin'))
            ->get(route('students.index', ['academic_year_id' => $year->id]));

        $response->assertOk()
            ->assertSee('พบเลขประจำตัวเดิมที่ไม่ใช่ตัวเลข 5 หลัก')
            ->assertSee('STU0002');
    }

    public function test_index_paginates_results(): void
    {
        $year = AcademicYear::factory()->valid()->open()->create();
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
        $year = AcademicYear::factory()->valid()->closed()->create();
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

        $response->assertSessionHasErrors('academic_year_id');
    }

    public function test_can_edit_student_in_closed_year_with_active_window_in_scope(): void
    {
        $admin = $this->userWithRole('admin');
        Personnel::factory()->create(['user_id' => $admin->id]);
        $year = AcademicYear::factory()->valid()->closed()->create();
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

    public function test_create_requires_exactly_five_numeric_digits_for_student_code(): void
    {
        $admin = $this->userWithRole('admin');
        $year = AcademicYear::factory()->valid()->open()->create();
        $classGroup = ClassGroup::factory()->create(['academic_year_id' => $year->id]);

        foreach (['1234', '123456', '12A45'] as $studentCode) {
            $response = $this->actingAs($admin)->post(route('students.store'), [
                'student_code' => $studentCode,
                'prefix' => 'เด็กชาย',
                'first_name' => 'ทดสอบ',
                'last_name' => 'รหัส',
                'status' => Student::STATUS_ACTIVE,
                'academic_year_id' => $year->id,
                'class_group_id' => $classGroup->id,
                'student_number' => 1,
                'enrollment_status' => StudentEnrollment::STATUS_ENROLLED,
            ]);

            $response->assertSessionHasErrors('student_code');
        }

        $this->assertDatabaseCount('students', 0);
    }

    public function test_create_preserves_leading_zero_student_code(): void
    {
        $admin = $this->userWithRole('admin');
        $year = AcademicYear::factory()->valid()->open()->create();
        $classGroup = ClassGroup::factory()->create(['academic_year_id' => $year->id]);

        $this->actingAs($admin)->post(route('students.store'), [
            'student_code' => '00001',
            'prefix' => 'เด็กหญิง',
            'first_name' => 'เลขศูนย์',
            'last_name' => 'นำหน้า',
            'status' => Student::STATUS_ACTIVE,
            'academic_year_id' => $year->id,
            'class_group_id' => $classGroup->id,
            'student_number' => 1,
            'enrollment_status' => StudentEnrollment::STATUS_ENROLLED,
        ])->assertSessionHasNoErrors();

        $this->assertDatabaseHas('students', ['student_code' => '00001']);
    }

    public function test_create_rejects_student_number_already_used_in_selected_class(): void
    {
        $admin = $this->userWithRole('admin');
        $year = AcademicYear::factory()->valid()->open()->create();
        $classGroup = ClassGroup::factory()->create(['academic_year_id' => $year->id]);
        StudentEnrollment::factory()->create([
            'academic_year_id' => $year->id,
            'class_group_id' => $classGroup->id,
            'student_number' => 7,
        ]);

        $response = $this->actingAs($admin)->post(route('students.store'), [
            'student_code' => '54321',
            'prefix' => 'เด็กชาย',
            'first_name' => 'เลขที่',
            'last_name' => 'ซ้ำ',
            'status' => Student::STATUS_ACTIVE,
            'academic_year_id' => $year->id,
            'class_group_id' => $classGroup->id,
            'student_number' => 7,
            'enrollment_status' => StudentEnrollment::STATUS_ENROLLED,
        ]);

        $response->assertSessionHasErrors('student_number');
        $this->assertDatabaseMissing('students', ['student_code' => '54321']);
    }

    public function test_create_rejects_student_number_above_database_limit(): void
    {
        $admin = $this->userWithRole('admin');
        $year = AcademicYear::factory()->valid()->open()->create();
        $classGroup = ClassGroup::factory()->create(['academic_year_id' => $year->id]);

        $response = $this->actingAs($admin)->post(route('students.store'), [
            'student_code' => '54322',
            'prefix' => 'เด็กชาย',
            'first_name' => 'เลขที่',
            'last_name' => 'เกิน',
            'status' => Student::STATUS_ACTIVE,
            'academic_year_id' => $year->id,
            'class_group_id' => $classGroup->id,
            'student_number' => StudentEnrollment::MAX_STUDENT_NUMBER + 1,
            'enrollment_status' => StudentEnrollment::STATUS_ENROLLED,
        ]);

        $response->assertSessionHasErrors('student_number');
    }

    public function test_create_rejects_year_before_2565(): void
    {
        $admin = $this->userWithRole('admin');
        $year = AcademicYear::create(['year_be' => 2564, 'status' => 'open']);
        $classGroup = ClassGroup::factory()->create(['academic_year_id' => $year->id]);

        $response = $this->actingAs($admin)->post(route('students.store'), [
            'student_code' => '54323',
            'prefix' => 'เด็กชาย',
            'first_name' => 'ปีก่อน',
            'last_name' => 'กำหนด',
            'status' => Student::STATUS_ACTIVE,
            'academic_year_id' => $year->id,
            'class_group_id' => $classGroup->id,
            'student_number' => 1,
            'enrollment_status' => StudentEnrollment::STATUS_ENROLLED,
        ]);

        $response->assertSessionHasErrors('academic_year_id');
    }

    public function test_create_rejects_inactive_class_group(): void
    {
        $admin = $this->userWithRole('admin');
        $year = AcademicYear::factory()->valid()->open()->create();
        $classGroup = ClassGroup::factory()->create([
            'academic_year_id' => $year->id,
            'is_active' => false,
        ]);

        $response = $this->actingAs($admin)->post(route('students.store'), [
            'student_code' => '54324',
            'prefix' => 'เด็กหญิง',
            'first_name' => 'ห้อง',
            'last_name' => 'ปิด',
            'status' => Student::STATUS_ACTIVE,
            'academic_year_id' => $year->id,
            'class_group_id' => $classGroup->id,
            'student_number' => 1,
            'enrollment_status' => StudentEnrollment::STATUS_ENROLLED,
        ]);

        $response->assertSessionHasErrors('class_group_id');
        $this->assertDatabaseMissing('students', ['student_code' => '54324']);
    }

    public function test_create_returns_validation_errors_for_array_year_and_class_inputs(): void
    {
        $admin = $this->userWithRole('admin');

        $response = $this->actingAs($admin)->post(route('students.store'), [
            'student_code' => '54325',
            'prefix' => 'เด็กชาย',
            'first_name' => 'ข้อมูล',
            'last_name' => 'ผิดรูปแบบ',
            'status' => Student::STATUS_ACTIVE,
            'academic_year_id' => ['invalid'],
            'class_group_id' => ['invalid'],
            'student_number' => 1,
            'enrollment_status' => StudentEnrollment::STATUS_ENROLLED,
        ]);

        $response->assertSessionHasErrors(['academic_year_id', 'class_group_id']);
        $this->assertDatabaseMissing('students', ['student_code' => '54325']);
    }
}
