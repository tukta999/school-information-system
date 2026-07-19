<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\ClassGroup;
use App\Models\StudentEnrollment;
use App\Models\User;
use App\Services\AwardService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class StudentAwardControllerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\RolePermissionSeeder::class);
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
            'attachable_type' => \App\Models\Award::class,
            'attachable_id' => $award->id,
            'category' => 'image',
        ]);

        $attachment = $award->attachments()->first();

        $this->actingAs($staff)
            ->get(route('awards.students.attachments.download', [$award, $attachment]))
            ->assertOk();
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

        $response->assertStatus(500);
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

        $response->assertStatus(500);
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

        app(\App\Services\FileUploadService::class)->uploadFile(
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
            'category' => 'document',
            'file' => UploadedFile::fake()->create('malware.exe', 100, 'application/octet-stream'),
        ]);

        $response->assertStatus(500);
        $this->assertEquals(0, $award->attachments()->count());
    }
}
