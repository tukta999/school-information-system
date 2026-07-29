<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\Award;
use App\Models\ClassGroup;
use App\Models\Student;
use App\Models\StudentEnrollment;
use App\Models\User;
use App\Services\AwardService;
use App\Services\FileUploadService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class StudentAwardControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
        Storage::fake('local');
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

    private function executiveUser(): User
    {
        $user = User::factory()->create();
        $user->assignRole('executive');

        return $user;
    }

    private function enrollmentInYear(AcademicYear $year): StudentEnrollment
    {
        $classGroup = ClassGroup::factory()->create(['academic_year_id' => $year->id]);

        return StudentEnrollment::factory()->withClassGroupInYear($classGroup)->create();
    }

    public function test_guest_cannot_access_student_award_index(): void
    {
        $this->get(route('awards.students.index'))->assertRedirect(route('login'));
    }

    public function test_staff_can_create_student_award_via_http(): void
    {
        $staff = $this->staffUser();
        $year = AcademicYear::factory()->create();
        $enrollment = $this->enrollmentInYear($year);

        $response = $this->actingAs($staff)->post(route('awards.students.store'), [
            'academic_year_id' => $year->id,
            'title' => 'รางวัลวิทยาศาสตร์',
            'award_level' => 'school',
            'award_date' => now()->toDateString(),
            'student_enrollment_ids' => [$enrollment->id],
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('awards', [
            'title' => 'รางวัลวิทยาศาสตร์',
            'status' => 'published',
            'created_by' => $staff->id,
        ]);
    }

    public function test_executive_cannot_create_student_award(): void
    {
        $executive = $this->executiveUser();
        $year = AcademicYear::factory()->create();
        $enrollment = $this->enrollmentInYear($year);

        $response = $this->actingAs($executive)->post(route('awards.students.store'), [
            'academic_year_id' => $year->id,
            'title' => 'รางวัลวิทยาศาสตร์',
            'award_level' => 'school',
            'award_date' => now()->toDateString(),
            'student_enrollment_ids' => [$enrollment->id],
        ]);

        $response->assertForbidden();
    }

    public function test_executive_can_view_student_award_index(): void
    {
        $executive = $this->executiveUser();

        $this->actingAs($executive)->get(route('awards.students.index'))->assertOk();
    }

    public function test_teacher_cannot_edit_others_student_award_via_http(): void
    {
        $owner = $this->staffUser();
        $other = $this->staffUser();
        $year = AcademicYear::factory()->create();
        $enrollment = $this->enrollmentInYear($year);

        $award = app(AwardService::class)->createStudentAward($owner, [
            'academic_year_id' => $year->id,
            'title' => 'รางวัลเดิม',
            'award_level' => 'school',
            'award_date' => now()->toDateString(),
        ], [$enrollment->id]);

        $response = $this->actingAs($other)->put(route('awards.students.update', $award), [
            'academic_year_id' => $year->id,
            'title' => 'แก้ไขโดยคนอื่น',
            'award_level' => 'school',
            'award_date' => now()->toDateString(),
            'student_enrollment_ids' => [$enrollment->id],
        ]);

        $response->assertStatus(500);
        $this->assertDatabaseHas('awards', ['id' => $award->id, 'title' => 'รางวัลเดิม']);
    }

    public function test_search_students_requires_academic_year(): void
    {
        $staff = $this->staffUser();

        $this->actingAs($staff)
            ->get(route('awards.students.search-students'))
            ->assertStatus(422);
    }

    public function test_search_students_returns_matching_enrollment(): void
    {
        $staff = $this->staffUser();
        $year = AcademicYear::factory()->create();
        $enrollment = $this->enrollmentInYear($year);

        $response = $this->actingAs($staff)->get(route('awards.students.search-students', [
            'academic_year_id' => $year->id,
            'q' => $enrollment->student->student_code,
        ]));

        $response->assertOk();
        $response->assertJsonFragment(['student_code' => $enrollment->student->student_code]);
    }

    public function test_search_students_by_class_code_returns_only_that_room_in_selected_year(): void
    {
        $staff = $this->staffUser();
        $year = AcademicYear::factory()->create();
        $otherYear = AcademicYear::factory()->create();
        $room101 = ClassGroup::factory()->create([
            'academic_year_id' => $year->id,
            'grade_level' => 1,
            'room_number' => 1,
        ]);
        $room102 = ClassGroup::factory()->create([
            'academic_year_id' => $year->id,
            'grade_level' => 1,
            'room_number' => 2,
        ]);
        $otherYearRoom101 = ClassGroup::factory()->create([
            'academic_year_id' => $otherYear->id,
            'grade_level' => 1,
            'room_number' => 1,
        ]);

        $targetStudent = Student::factory()->create(['student_code' => '45001']);
        $studentWithMatchingCode = Student::factory()->create(['student_code' => '99101']);
        $otherYearStudent = Student::factory()->create(['student_code' => '55001']);
        $targetEnrollment = StudentEnrollment::factory()->withClassGroupInYear($room101)->create([
            'student_id' => $targetStudent->id,
            'student_number' => 1,
        ]);
        StudentEnrollment::factory()->withClassGroupInYear($room102)->create([
            'student_id' => $studentWithMatchingCode->id,
            'student_number' => 1,
        ]);
        StudentEnrollment::factory()->withClassGroupInYear($otherYearRoom101)->create([
            'student_id' => $otherYearStudent->id,
            'student_number' => 1,
        ]);

        foreach (['101', 'ม.101'] as $search) {
            $this->actingAs($staff)
                ->getJson(route('awards.students.search-students', [
                    'academic_year_id' => $year->id,
                    'q' => $search,
                ]))
                ->assertOk()
                ->assertJsonCount(1, 'data')
                ->assertJsonPath('data.0.id', $targetEnrollment->id)
                ->assertJsonPath('data.0.class_code', '101');
        }
    }

    public function test_staff_can_upload_and_download_image_attachment(): void
    {
        $staff = $this->staffUser();
        $year = AcademicYear::factory()->create();
        $enrollment = $this->enrollmentInYear($year);

        $award = app(AwardService::class)->createStudentAward($staff, [
            'academic_year_id' => $year->id,
            'title' => 'รางวัลวิทยาศาสตร์',
            'award_level' => 'school',
            'award_date' => now()->toDateString(),
        ], [$enrollment->id]);

        $file = UploadedFile::fake()->image('photo.jpg', 800, 600);

        $this->actingAs($staff)->post(route('awards.students.attachments.store', $award), [
            'category' => 'image',
            'file' => $file,
        ])->assertRedirect();

        $this->assertDatabaseHas('attachments', [
            'attachable_type' => Award::class,
            'attachable_id' => $award->id,
            'category' => 'image',
        ]);

        $attachment = $award->attachments()->first();

        $this->actingAs($staff)
            ->get(route('awards.students.attachments.download', [$award, $attachment]))
            ->assertOk();
    }

    public function test_photo_ajax_upload_returns_json_success(): void
    {
        $staff = $this->staffUser();
        $year = AcademicYear::factory()->create();
        $enrollment = $this->enrollmentInYear($year);
        $award = app(AwardService::class)->createStudentAward($staff, [
            'academic_year_id' => $year->id,
            'title' => 'รางวัลวิทยาศาสตร์',
            'award_level' => 'school',
            'award_date' => now()->toDateString(),
        ], [$enrollment->id]);

        $this->actingAs($staff)
            ->withHeader('Accept', 'application/json')
            ->post(route('awards.students.attachments.store', $award), [
                'category' => 'image',
                'file' => UploadedFile::fake()->image('photo.jpg'),
            ])
            ->assertCreated()
            ->assertJsonPath('message', 'อัปโหลดไฟล์แนบสำเร็จ');

        $this->assertEquals(1, $award->attachments()->where('category', 'image')->count());
    }

    public function test_uploading_eleventh_image_is_rejected(): void
    {
        $staff = $this->staffUser();
        $year = AcademicYear::factory()->create();
        $enrollment = $this->enrollmentInYear($year);

        $award = app(AwardService::class)->createStudentAward($staff, [
            'academic_year_id' => $year->id,
            'title' => 'รางวัลวิทยาศาสตร์',
            'award_level' => 'school',
            'award_date' => now()->toDateString(),
        ], [$enrollment->id]);

        for ($i = 0; $i < 10; $i++) {
            $this->actingAs($staff)->post(route('awards.students.attachments.store', $award), [
                'category' => 'image',
                'file' => UploadedFile::fake()->image("photo{$i}.jpg"),
            ])->assertRedirect();
        }

        $this->assertEquals(10, $award->attachments()->where('category', 'image')->count());

        $response = $this->actingAs($staff)->post(route('awards.students.attachments.store', $award), [
            'category' => 'image',
            'file' => UploadedFile::fake()->image('photo11.jpg'),
        ]);

        $response->assertSessionHasErrors('file');
        $this->assertEquals(10, $award->attachments()->where('category', 'image')->count());
    }

    public function test_uploading_second_video_is_rejected(): void
    {
        $staff = $this->staffUser();
        $year = AcademicYear::factory()->create();
        $enrollment = $this->enrollmentInYear($year);

        $award = app(AwardService::class)->createStudentAward($staff, [
            'academic_year_id' => $year->id,
            'title' => 'รางวัลวิทยาศาสตร์',
            'award_level' => 'school',
            'award_date' => now()->toDateString(),
        ], [$enrollment->id]);

        $this->actingAs($staff)->post(route('awards.students.attachments.store', $award), [
            'category' => 'video',
            'file' => UploadedFile::fake()->create('clip1.mp4', 10240, 'video/mp4'),
        ])->assertRedirect();

        $this->assertEquals(1, $award->attachments()->where('category', 'video')->count());

        $response = $this->actingAs($staff)->post(route('awards.students.attachments.store', $award), [
            'category' => 'video',
            'file' => UploadedFile::fake()->create('clip2.mp4', 10240, 'video/mp4'),
        ]);

        $response->assertSessionHasErrors('file');
        $this->assertEquals(1, $award->attachments()->where('category', 'video')->count());
    }

    public function test_download_response_does_not_expose_internal_storage_path(): void
    {
        $staff = $this->staffUser();
        $year = AcademicYear::factory()->create();
        $enrollment = $this->enrollmentInYear($year);

        $award = app(AwardService::class)->createStudentAward($staff, [
            'academic_year_id' => $year->id,
            'title' => 'รางวัลวิทยาศาสตร์',
            'award_level' => 'school',
            'award_date' => now()->toDateString(),
        ], [$enrollment->id]);

        $this->actingAs($staff)->post(route('awards.students.attachments.store', $award), [
            'category' => 'image',
            'file' => UploadedFile::fake()->image('photo.jpg', 800, 600),
        ])->assertRedirect();

        $attachment = $award->attachments()->first();

        $response = $this->actingAs($staff)
            ->get(route('awards.students.attachments.download', [$award, $attachment]));

        $response->assertOk();
        $disposition = $response->headers->get('content-disposition');
        $this->assertStringContainsString('photo.jpg', $disposition);
        $this->assertStringNotContainsString($attachment->file->path, $disposition);
        $this->assertStringNotContainsString($attachment->file->uuid, $disposition);
    }

    public function test_guest_cannot_download_attachment(): void
    {
        $staff = $this->staffUser();
        $year = AcademicYear::factory()->create();
        $enrollment = $this->enrollmentInYear($year);

        $award = app(AwardService::class)->createStudentAward($staff, [
            'academic_year_id' => $year->id,
            'title' => 'รางวัลวิทยาศาสตร์',
            'award_level' => 'school',
            'award_date' => now()->toDateString(),
        ], [$enrollment->id]);

        app(FileUploadService::class)->uploadFile(
            UploadedFile::fake()->image('photo.jpg'),
            'image',
            $award,
            null,
            false,
            false,
            0,
            null,
        );

        $attachment = $award->attachments()->first();

        $this->get(route('awards.students.attachments.download', [$award, $attachment]))
            ->assertRedirect(route('login'));
    }

    public function test_disallowed_extension_is_rejected(): void
    {
        $staff = $this->staffUser();
        $year = AcademicYear::factory()->create();
        $enrollment = $this->enrollmentInYear($year);

        $award = app(AwardService::class)->createStudentAward($staff, [
            'academic_year_id' => $year->id,
            'title' => 'รางวัลวิทยาศาสตร์',
            'award_level' => 'school',
            'award_date' => now()->toDateString(),
        ], [$enrollment->id]);

        $response = $this->actingAs($staff)->post(route('awards.students.attachments.store', $award), [
            'category' => 'certificate',
            'file' => UploadedFile::fake()->create('malware.exe', 100, 'application/octet-stream'),
        ]);

        $response->assertSessionHasErrors('file');
        $this->assertEquals(0, $award->attachments()->count());
    }

    public function test_document_category_is_rejected_for_student_awards(): void
    {
        $staff = $this->staffUser();
        $year = AcademicYear::factory()->create();
        $enrollment = $this->enrollmentInYear($year);

        $award = app(AwardService::class)->createStudentAward($staff, [
            'academic_year_id' => $year->id,
            'title' => 'รางวัล',
            'award_level' => 'school',
            'award_date' => now()->toDateString(),
        ], [$enrollment->id]);

        $response = $this->actingAs($staff)->post(route('awards.students.attachments.store', $award), [
            'category' => 'document',
            'file' => UploadedFile::fake()->create('report.pdf', 1024, 'application/pdf'),
        ]);

        $response->assertSessionHasErrors('category');
        $this->assertEquals(0, $award->attachments()->count());
    }

    public function test_staff_can_upload_certificate_attachment(): void
    {
        $staff = $this->staffUser();
        $year = AcademicYear::factory()->create();
        $enrollment = $this->enrollmentInYear($year);

        $award = app(AwardService::class)->createStudentAward($staff, [
            'academic_year_id' => $year->id,
            'title' => 'รางวัล',
            'award_level' => 'school',
            'award_date' => now()->toDateString(),
        ], [$enrollment->id]);

        $this->actingAs($staff)->post(route('awards.students.attachments.store', $award), [
            'category' => 'certificate',
            'file' => UploadedFile::fake()->create('cert.pdf', 5120, 'application/pdf'),
        ])->assertRedirect();

        $this->assertDatabaseHas('attachments', [
            'attachable_type' => Award::class,
            'attachable_id' => $award->id,
            'category' => 'certificate',
        ]);
    }

    public function test_certificate_image_upload_accepted(): void
    {
        $staff = $this->staffUser();
        $year = AcademicYear::factory()->create();
        $enrollment = $this->enrollmentInYear($year);

        $award = app(AwardService::class)->createStudentAward($staff, [
            'academic_year_id' => $year->id,
            'title' => 'รางวัล',
            'award_level' => 'school',
            'award_date' => now()->toDateString(),
        ], [$enrollment->id]);

        $this->actingAs($staff)->post(route('awards.students.attachments.store', $award), [
            'category' => 'certificate',
            'file' => UploadedFile::fake()->image('cert_scan.jpg', 800, 600)->size(2048),
        ])->assertRedirect();

        $this->assertEquals(1, $award->attachments()->where('category', 'certificate')->count());
    }

    public function test_uploading_eleventh_certificate_is_rejected(): void
    {
        $staff = $this->staffUser();
        $year = AcademicYear::factory()->create();
        $enrollment = $this->enrollmentInYear($year);

        $award = app(AwardService::class)->createStudentAward($staff, [
            'academic_year_id' => $year->id,
            'title' => 'รางวัล',
            'award_level' => 'school',
            'award_date' => now()->toDateString(),
        ], [$enrollment->id]);

        for ($i = 0; $i < 10; $i++) {
            $this->actingAs($staff)->post(route('awards.students.attachments.store', $award), [
                'category' => 'certificate',
                'file' => UploadedFile::fake()->create("cert{$i}.pdf", 1024, 'application/pdf'),
            ])->assertRedirect();
        }

        $this->assertEquals(10, $award->attachments()->where('category', 'certificate')->count());

        $response = $this->actingAs($staff)->post(route('awards.students.attachments.store', $award), [
            'category' => 'certificate',
            'file' => UploadedFile::fake()->create('cert11.pdf', 1024, 'application/pdf'),
        ]);

        $response->assertSessionHasErrors('file');
        $this->assertEquals(10, $award->attachments()->where('category', 'certificate')->count());
    }

    public function test_certificate_document_size_limit_is_5mb(): void
    {
        $staff = $this->staffUser();
        $year = AcademicYear::factory()->create();
        $enrollment = $this->enrollmentInYear($year);

        $award = app(AwardService::class)->createStudentAward($staff, [
            'academic_year_id' => $year->id,
            'title' => 'รางวัล',
            'award_level' => 'school',
            'award_date' => now()->toDateString(),
        ], [$enrollment->id]);

        $response = $this->actingAs($staff)->post(route('awards.students.attachments.store', $award), [
            'category' => 'certificate',
            'file' => UploadedFile::fake()->create('big.pdf', 5121, 'application/pdf'), // 5.001 MB
        ]);

        $response->assertSessionHasErrors('file');
        $this->assertEquals(0, $award->attachments()->count());
    }

    public function test_video_size_limit_is_30mb_for_student_awards(): void
    {
        $staff = $this->staffUser();
        $year = AcademicYear::factory()->create();
        $enrollment = $this->enrollmentInYear($year);

        $award = app(AwardService::class)->createStudentAward($staff, [
            'academic_year_id' => $year->id,
            'title' => 'รางวัล',
            'award_level' => 'school',
            'award_date' => now()->toDateString(),
        ], [$enrollment->id]);

        // 30.001 MB is rejected by StoreStudentAwardAttachmentRequest before FileUploadService.
        $response = $this->actingAs($staff)->post(route('awards.students.attachments.store', $award), [
            'category' => 'video',
            'file' => UploadedFile::fake()->create('big.mp4', 30721, 'video/mp4'),
        ]);

        $response->assertSessionHasErrors('file');
        $this->assertEquals(0, $award->attachments()->count());
    }

    public function test_video_at_30mb_is_accepted(): void
    {
        $staff = $this->staffUser();
        $year = AcademicYear::factory()->create();
        $enrollment = $this->enrollmentInYear($year);

        $award = app(AwardService::class)->createStudentAward($staff, [
            'academic_year_id' => $year->id,
            'title' => 'รางวัล',
            'award_level' => 'school',
            'award_date' => now()->toDateString(),
        ], [$enrollment->id]);

        $this->actingAs($staff)->post(route('awards.students.attachments.store', $award), [
            'category' => 'video',
            'file' => UploadedFile::fake()->create('clip.mp4', 30720, 'video/mp4'), // 30 MB
        ])->assertRedirect();

        $this->assertEquals(1, $award->attachments()->where('category', 'video')->count());
    }

    public function test_mismatched_mime_rejected_for_certificate(): void
    {
        $staff = $this->staffUser();
        $year = AcademicYear::factory()->create();
        $enrollment = $this->enrollmentInYear($year);

        $award = app(AwardService::class)->createStudentAward($staff, [
            'academic_year_id' => $year->id,
            'title' => 'รางวัล',
            'award_level' => 'school',
            'award_date' => now()->toDateString(),
        ], [$enrollment->id]);

        $response = $this->actingAs($staff)->post(route('awards.students.attachments.store', $award), [
            'category' => 'certificate',
            'file' => UploadedFile::fake()->create('fake.pdf', 1024, 'application/x-php'),
        ]);

        $response->assertSessionHasErrors('file');
        $this->assertEquals(0, $award->attachments()->count());
    }

    public function test_closed_year_attachment_upload_requires_reason_for_admin(): void
    {
        $admin = $this->adminUser();
        $year = AcademicYear::factory()->create(['status' => 'closed', 'closed_at' => now()]);

        $award = Award::factory()->student()->create([
            'academic_year_id' => $year->id,
            'created_by' => $admin->id,
        ]);

        $this->actingAs($admin)
            ->withHeader('Accept', 'application/json')
            ->post(route('awards.students.attachments.store', $award), [
                'category' => 'image',
                'file' => UploadedFile::fake()->image('photo.jpg'),
            ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('reason');

        $this->assertEquals(0, $award->attachments()->count());
    }

    public function test_owner_can_delete_attachment(): void
    {
        $staff = $this->staffUser();
        $year = AcademicYear::factory()->create();
        $enrollment = $this->enrollmentInYear($year);

        $award = app(AwardService::class)->createStudentAward($staff, [
            'academic_year_id' => $year->id,
            'title' => 'รางวัล',
            'award_level' => 'school',
            'award_date' => now()->toDateString(),
        ], [$enrollment->id]);

        $this->actingAs($staff)->post(route('awards.students.attachments.store', $award), [
            'category' => 'image',
            'file' => UploadedFile::fake()->image('photo.jpg'),
        ])->assertRedirect();

        $attachment = $award->attachments()->first();

        $this->actingAs($staff)
            ->delete(route('awards.students.attachments.destroy', [$award, $attachment]))
            ->assertRedirect();

        $this->assertDatabaseMissing('attachments', ['id' => $attachment->id]);
    }

    public function test_other_user_cannot_delete_owners_attachment(): void
    {
        $owner = $this->staffUser();
        $other = $this->staffUser();
        $year = AcademicYear::factory()->create();
        $enrollment = $this->enrollmentInYear($year);

        $award = app(AwardService::class)->createStudentAward($owner, [
            'academic_year_id' => $year->id,
            'title' => 'รางวัล',
            'award_level' => 'school',
            'award_date' => now()->toDateString(),
        ], [$enrollment->id]);

        app(FileUploadService::class)->uploadFile(
            UploadedFile::fake()->image('photo.jpg'),
            'image',
            $award,
        );
        $attachment = $award->attachments()->first();

        $this->actingAs($other)
            ->delete(route('awards.students.attachments.destroy', [$award, $attachment]))
            ->assertForbidden();

        $this->assertDatabaseHas('attachments', ['id' => $attachment->id]);
    }

    public function test_closed_year_blocks_attachment_upload_without_override(): void
    {
        $staff = $this->staffUser();
        $year = AcademicYear::factory()->create(['status' => 'closed', 'closed_at' => now()]);
        $enrollment = $this->enrollmentInYear($year);

        $award = Award::factory()->student()->create([
            'academic_year_id' => $year->id,
            'created_by' => $staff->id,
        ]);

        $response = $this->actingAs($staff)->post(route('awards.students.attachments.store', $award), [
            'category' => 'image',
            'file' => UploadedFile::fake()->image('photo.jpg'),
        ]);

        $response->assertForbidden();
        $this->assertEquals(0, $award->attachments()->count());
    }

    public function test_admin_can_upload_to_closed_year_with_reason(): void
    {
        Role::firstOrCreate(['name' => 'admin']);
        $permission = Permission::firstOrCreate(['name' => 'academic-years.attachments.override']);
        Role::findByName('admin')->givePermissionTo($permission);

        $admin = $this->adminUser();
        $year = AcademicYear::factory()->create(['status' => 'closed', 'closed_at' => now()]);
        $enrollment = $this->enrollmentInYear($year);

        $award = Award::factory()->student()->create([
            'academic_year_id' => $year->id,
            'created_by' => $admin->id,
        ]);

        $this->actingAs($admin)->post(route('awards.students.attachments.store', $award), [
            'category' => 'image',
            'file' => UploadedFile::fake()->image('photo.jpg'),
            'reason' => 'เพิ่มเอกสารตามคำสั่ง',
        ])->assertRedirect();

        $this->assertEquals(1, $award->attachments()->where('category', 'image')->count());
    }

    public function test_closed_year_attachment_deletion_requires_reason(): void
    {
        $admin = $this->adminUser();
        $year = AcademicYear::factory()->create();
        $award = Award::factory()->student()->create([
            'academic_year_id' => $year->id,
            'created_by' => $admin->id,
        ]);

        $this->actingAs($admin)->post(route('awards.students.attachments.store', $award), [
            'category' => 'image',
            'file' => UploadedFile::fake()->image('photo.jpg'),
        ])->assertRedirect();

        $attachment = $award->attachments()->firstOrFail();
        $year->update(['status' => 'closed', 'closed_at' => now()]);

        $this->actingAs($admin)
            ->delete(route('awards.students.attachments.destroy', [$award, $attachment]))
            ->assertSessionHasErrors('reason');

        $this->assertDatabaseHas('attachments', ['id' => $attachment->id]);

        $this->actingAs($admin)
            ->delete(route('awards.students.attachments.destroy', [$award, $attachment]), [
                'reason' => 'ลบภาพที่แนบผิดรายการ',
            ])
            ->assertRedirect(route('awards.students.show', $award));

        $this->assertDatabaseMissing('attachments', ['id' => $attachment->id]);
    }

    public function test_closed_year_detail_shows_reason_controls_only_to_override_user(): void
    {
        $admin = $this->adminUser();
        $staff = $this->staffUser();
        $year = AcademicYear::factory()->create();
        $adminAward = Award::factory()->student()->create([
            'academic_year_id' => $year->id,
            'created_by' => $admin->id,
        ]);
        $staffAward = Award::factory()->student()->create([
            'academic_year_id' => $year->id,
            'created_by' => $staff->id,
        ]);

        foreach ([$adminAward, $staffAward] as $award) {
            app(FileUploadService::class)->uploadFile(
                UploadedFile::fake()->image("award-{$award->id}.jpg"),
                'image',
                $award,
            );
        }

        $year->update(['status' => 'closed', 'closed_at' => now()]);

        $this->actingAs($admin)
            ->get(route('awards.students.show', $adminAward))
            ->assertOk()
            ->assertSee('id="studentAwardPhotoReason"', false)
            ->assertSee('data-confirm-reason-required="true"', false);

        $this->actingAs($staff)
            ->get(route('awards.students.show', $staffAward))
            ->assertOk()
            ->assertSee('บัญชีของคุณไม่มีสิทธิ์เพิ่มหรือลบไฟล์แนบ')
            ->assertDontSee('id="studentPhotoUpload"', false)
            ->assertDontSee('data-confirm-reason-required="true"', false);
    }
}
