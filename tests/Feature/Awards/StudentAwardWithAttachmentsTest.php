<?php

namespace Tests\Feature\Awards;

use App\Models\AcademicYear;
use App\Models\Attachment;
use App\Models\Award;
use App\Models\ClassGroup;
use App\Models\StudentEnrollment;
use App\Models\User;
use App\Services\AwardService;
use App\Services\FileUploadService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class StudentAwardWithAttachmentsTest extends TestCase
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

    private function enrollment(AcademicYear $year): StudentEnrollment
    {
        $class = ClassGroup::factory()->create(['academic_year_id' => $year->id]);

        return StudentEnrollment::factory()->withClassGroupInYear($class)->create();
    }

    private function basePayload(AcademicYear $year, StudentEnrollment $enrollment): array
    {
        return [
            'academic_year_id' => $year->id,
            'title' => 'รางวัลทดสอบ',
            'award_level' => 'school',
            'award_date' => now()->toDateString(),
            'student_enrollment_ids' => [$enrollment->id],
        ];
    }

    // -----------------------------------------------------------------------
    // สร้างรางวัลโดยไม่มีไฟล์แนบ — ยังทำงานได้ปกติ
    // -----------------------------------------------------------------------
    public function test_store_without_attachments_succeeds(): void
    {
        $staff = $this->staffUser();
        $year = AcademicYear::factory()->create();
        $enrollment = $this->enrollment($year);

        $this->actingAs($staff)
            ->post(route('awards.students.store'), $this->basePayload($year, $enrollment))
            ->assertRedirect();

        $this->assertDatabaseHas('awards', ['title' => 'รางวัลทดสอบ', 'status' => 'published']);
        $this->assertDatabaseCount('attachments', 0);
    }

    // -----------------------------------------------------------------------
    // สร้างรางวัลพร้อมภาพถ่าย
    // -----------------------------------------------------------------------
    public function test_store_with_photos_creates_image_attachments(): void
    {
        $staff = $this->staffUser();
        $year = AcademicYear::factory()->create();
        $enrollment = $this->enrollment($year);

        $payload = $this->basePayload($year, $enrollment) + [
            'photos' => [
                UploadedFile::fake()->image('photo1.jpg', 100, 100)->size(100),
                UploadedFile::fake()->image('photo2.png', 100, 100)->size(100),
            ],
        ];

        $this->actingAs($staff)
            ->post(route('awards.students.store'), $payload)
            ->assertRedirect();

        $award = Award::where('title', 'รางวัลทดสอบ')->first();
        $this->assertNotNull($award);
        $this->assertDatabaseCount('attachments', 2);
        $this->assertDatabaseHas('attachments', ['attachable_id' => $award->id, 'category' => 'image']);
    }

    // -----------------------------------------------------------------------
    // สร้างรางวัลพร้อมเกียรติบัตร
    // -----------------------------------------------------------------------
    public function test_store_with_certificates_creates_certificate_attachments(): void
    {
        $staff = $this->staffUser();
        $year = AcademicYear::factory()->create();
        $enrollment = $this->enrollment($year);

        $payload = $this->basePayload($year, $enrollment) + [
            'certificates' => [
                UploadedFile::fake()->create('cert.pdf', 100, 'application/pdf'),
            ],
        ];

        $this->actingAs($staff)
            ->post(route('awards.students.store'), $payload)
            ->assertRedirect();

        $award = Award::where('title', 'รางวัลทดสอบ')->first();
        $this->assertDatabaseHas('attachments', ['attachable_id' => $award->id, 'category' => 'certificate']);
    }

    // -----------------------------------------------------------------------
    // สร้างรางวัลพร้อมวิดีโอ
    // -----------------------------------------------------------------------
    public function test_store_with_video_creates_video_attachment(): void
    {
        $staff = $this->staffUser();
        $year = AcademicYear::factory()->create();
        $enrollment = $this->enrollment($year);

        $payload = $this->basePayload($year, $enrollment) + [
            'video' => UploadedFile::fake()->create('clip.mp4', 1024, 'video/mp4'),
        ];

        $this->actingAs($staff)
            ->post(route('awards.students.store'), $payload)
            ->assertRedirect();

        $award = Award::where('title', 'รางวัลทดสอบ')->first();
        $this->assertDatabaseHas('attachments', ['attachable_id' => $award->id, 'category' => 'video']);
    }

    // -----------------------------------------------------------------------
    // สร้างรางวัลพร้อมไฟล์ทั้ง 3 ประเภท
    // -----------------------------------------------------------------------
    public function test_store_with_all_file_types(): void
    {
        $staff = $this->staffUser();
        $year = AcademicYear::factory()->create();
        $enrollment = $this->enrollment($year);

        $payload = $this->basePayload($year, $enrollment) + [
            'photos' => [UploadedFile::fake()->image('photo.jpg', 100, 100)->size(100)],
            'certificates' => [UploadedFile::fake()->create('cert.pdf', 100, 'application/pdf')],
            'video' => UploadedFile::fake()->create('clip.mp4', 512, 'video/mp4'),
        ];

        $this->actingAs($staff)
            ->post(route('awards.students.store'), $payload)
            ->assertRedirect();

        $award = Award::where('title', 'รางวัลทดสอบ')->first();
        $this->assertDatabaseCount('attachments', 3);
        $this->assertDatabaseHas('attachments', ['attachable_id' => $award->id, 'category' => 'image']);
        $this->assertDatabaseHas('attachments', ['attachable_id' => $award->id, 'category' => 'certificate']);
        $this->assertDatabaseHas('attachments', ['attachable_id' => $award->id, 'category' => 'video']);
        $this->assertDatabaseMissing('attachments', ['attachable_id' => $award->id, 'is_public' => true]);
    }

    // -----------------------------------------------------------------------
    // ปฏิเสธไฟล์ผิดประเภท (exe ไม่ใช่รูปภาพ)
    // -----------------------------------------------------------------------
    public function test_store_rejects_invalid_photo_type(): void
    {
        $staff = $this->staffUser();
        $year = AcademicYear::factory()->create();
        $enrollment = $this->enrollment($year);

        $payload = $this->basePayload($year, $enrollment) + [
            'photos' => [UploadedFile::fake()->create('bad.exe', 10, 'application/octet-stream')],
        ];

        $this->actingAs($staff)
            ->post(route('awards.students.store'), $payload)
            ->assertSessionHasErrors('photos.*');

        $this->assertDatabaseMissing('awards', ['title' => 'รางวัลทดสอบ']);
    }

    // -----------------------------------------------------------------------
    // ปฏิเสธรูปภาพที่ใหญ่เกิน 10 MB
    // -----------------------------------------------------------------------
    public function test_store_rejects_photo_exceeding_size_limit(): void
    {
        $staff = $this->staffUser();
        $year = AcademicYear::factory()->create();
        $enrollment = $this->enrollment($year);

        $payload = $this->basePayload($year, $enrollment) + [
            'photos' => [UploadedFile::fake()->image('big.jpg')->size(10241)],
        ];

        $this->actingAs($staff)
            ->post(route('awards.students.store'), $payload)
            ->assertSessionHasErrors('photos.*');

        $this->assertDatabaseMissing('awards', ['title' => 'รางวัลทดสอบ']);
    }

    // -----------------------------------------------------------------------
    // ปฏิเสธวิดีโอที่ใหญ่เกิน 30 MB
    // -----------------------------------------------------------------------
    public function test_store_rejects_video_exceeding_size_limit(): void
    {
        $staff = $this->staffUser();
        $year = AcademicYear::factory()->create();
        $enrollment = $this->enrollment($year);

        $payload = $this->basePayload($year, $enrollment) + [
            'video' => UploadedFile::fake()->create('big.mp4', 30721, 'video/mp4'),
        ];

        $this->actingAs($staff)
            ->post(route('awards.students.store'), $payload)
            ->assertSessionHasErrors('video');

        $this->assertDatabaseMissing('awards', ['title' => 'รางวัลทดสอบ']);
    }

    // -----------------------------------------------------------------------
    // ปฏิเสธเมื่อส่งรูปมากกว่า 10 ภาพ
    // -----------------------------------------------------------------------
    public function test_store_rejects_too_many_photos(): void
    {
        $staff = $this->staffUser();
        $year = AcademicYear::factory()->create();
        $enrollment = $this->enrollment($year);

        $photos = array_fill(0, 11, UploadedFile::fake()->image('p.jpg', 50, 50)->size(10));

        $payload = $this->basePayload($year, $enrollment) + ['photos' => $photos];

        $this->actingAs($staff)
            ->post(route('awards.students.store'), $payload)
            ->assertSessionHasErrors('photos');

        $this->assertDatabaseMissing('awards', ['title' => 'รางวัลทดสอบ']);
    }

    // -----------------------------------------------------------------------
    // เมื่อ FileUploadService โยน exception ไม่มี Award หรือ Attachment ค้าง
    // -----------------------------------------------------------------------
    public function test_store_rolls_back_award_when_upload_service_throws(): void
    {
        $staff = $this->staffUser();
        $year = AcademicYear::factory()->create();
        $enrollment = $this->enrollment($year);

        // Mock FileUploadService ให้โยน exception เมื่อเรียก uploadFile
        $this->mock(FileUploadService::class, function ($mock) {
            $mock->shouldReceive('uploadFile')->andThrow(new \InvalidArgumentException('simulated upload failure'));
        });

        $payload = $this->basePayload($year, $enrollment) + [
            'photos' => [UploadedFile::fake()->image('photo.jpg', 50, 50)->size(50)],
        ];

        // ต้องแสดง validation error และ rollback transaction
        $this->actingAs($staff)
            ->post(route('awards.students.store'), $payload)
            ->assertSessionHasErrors('photos');

        // ต้องไม่มี Award หรือ Attachment ค้างในฐานข้อมูล
        $this->assertDatabaseCount('awards', 0);
        $this->assertDatabaseCount('attachments', 0);
    }

    // -----------------------------------------------------------------------
    // edit: เพิ่มไฟล์ใหม่โดยไฟล์เดิมยังอยู่
    // -----------------------------------------------------------------------
    public function test_update_adds_new_photos_without_removing_existing_ones(): void
    {
        $staff = $this->staffUser();
        $year = AcademicYear::factory()->create();
        $enrollment = $this->enrollment($year);

        $award = app(AwardService::class)->createStudentAward($staff, [
            'academic_year_id' => $year->id,
            'title' => 'รางวัลเดิม',
            'award_level' => 'school',
            'award_date' => now()->toDateString(),
        ], [$enrollment->id]);

        // อัปโหลดไฟล์เดิมผ่าน endpoint แยก
        $this->actingAs($staff)->post(
            route('awards.students.attachments.store', $award),
            [
                'category' => 'image',
                'file' => UploadedFile::fake()->image('existing.jpg', 50, 50)->size(50),
            ]
        );

        $this->assertDatabaseCount('attachments', 1);

        // ส่ง PUT พร้อมรูปใหม่
        $payload = [
            'academic_year_id' => $year->id,
            'title' => 'รางวัลแก้ไขแล้ว',
            'award_level' => 'school',
            'award_date' => now()->toDateString(),
            'student_enrollment_ids' => [$enrollment->id],
            'photos' => [UploadedFile::fake()->image('new.png', 50, 50)->size(50)],
        ];

        $this->actingAs($staff)
            ->put(route('awards.students.update', $award), $payload)
            ->assertRedirect();

        // ควรมี 2 ไฟล์ (เดิม 1 + ใหม่ 1)
        $this->assertDatabaseCount('attachments', 2);
        $this->assertDatabaseHas('awards', ['id' => $award->id, 'title' => 'รางวัลแก้ไขแล้ว']);
    }

    // -----------------------------------------------------------------------
    // workflow ยังคงเดิม: รางวัลนักเรียนต้องเป็น published ทันที
    // -----------------------------------------------------------------------
    public function test_student_award_is_published_immediately_after_store(): void
    {
        $staff = $this->staffUser();
        $year = AcademicYear::factory()->create();
        $enrollment = $this->enrollment($year);

        $this->actingAs($staff)
            ->post(route('awards.students.store'), $this->basePayload($year, $enrollment))
            ->assertRedirect();

        $this->assertDatabaseHas('awards', [
            'title' => 'รางวัลทดสอบ',
            'award_type' => 'student',
            'status' => Award::STATUS_PUBLISHED,
        ]);
    }

    // -----------------------------------------------------------------------
    // delete attachment ต้องผ่าน permission
    // -----------------------------------------------------------------------
    public function test_other_staff_cannot_delete_attachment_of_award_they_dont_own(): void
    {
        $owner = $this->staffUser();
        $other = $this->staffUser();
        $year = AcademicYear::factory()->create();
        $enrollment = $this->enrollment($year);

        $award = app(AwardService::class)->createStudentAward($owner, [
            'academic_year_id' => $year->id,
            'title' => 'รางวัล',
            'award_level' => 'school',
            'award_date' => now()->toDateString(),
        ], [$enrollment->id]);

        $this->actingAs($owner)->post(
            route('awards.students.attachments.store', $award),
            ['category' => 'image', 'file' => UploadedFile::fake()->image('x.jpg', 50, 50)->size(50)]
        );

        $attachment = Attachment::first();

        $this->actingAs($other)
            ->delete(route('awards.students.attachments.destroy', [$award, $attachment]))
            ->assertForbidden();

        $this->assertDatabaseCount('attachments', 1);
    }
}
