<?php

namespace Tests\Feature\Awards;

use App\Models\AcademicYear;
use App\Models\Attachment;
use App\Models\Award;
use App\Models\User;
use App\Services\AwardService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SchoolAwardWithAttachmentsTest extends TestCase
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

    private function basePayload(AcademicYear $year): array
    {
        return [
            'academic_year_id' => $year->id,
            'title' => 'รางวัลสถานศึกษาทดสอบ',
            'award_level' => 'national',
            'award_date' => now()->toDateString(),
            'school_name_snapshot' => 'โรงเรียนทดสอบ',
        ];
    }

    // -----------------------------------------------------------------------
    // สร้างรางวัลสถานศึกษาโดยไม่มีไฟล์แนบ — สถานะ draft
    // -----------------------------------------------------------------------
    public function test_store_school_award_without_attachments_is_draft(): void
    {
        $staff = $this->staffUser();
        $year = AcademicYear::factory()->create();

        $this->actingAs($staff)
            ->post(route('awards.school.store'), $this->basePayload($year))
            ->assertRedirect();

        $this->assertDatabaseHas('awards', [
            'title' => 'รางวัลสถานศึกษาทดสอบ',
            'award_type' => 'school',
            'status' => Award::STATUS_DRAFT,
        ]);
        $this->assertDatabaseCount('attachments', 0);
    }

    public function test_create_page_renders_submit_loading_controls(): void
    {
        $staff = $this->staffUser();
        AcademicYear::factory()->create();

        $this->actingAs($staff)
            ->get(route('awards.school.create'))
            ->assertOk()
            ->assertSee('data-submit-loading', false)
            ->assertSee('data-submit-button', false)
            ->assertSee('data-submit-spinner', false);
    }

    // -----------------------------------------------------------------------
    // สร้างรางวัลสถานศึกษาพร้อมภาพถ่าย
    // -----------------------------------------------------------------------
    public function test_store_school_award_with_photos(): void
    {
        $staff = $this->staffUser();
        $year = AcademicYear::factory()->create();

        $payload = $this->basePayload($year) + [
            'photos' => [
                UploadedFile::fake()->image('photo.jpg', 100, 100)->size(100),
            ],
        ];

        $this->actingAs($staff)
            ->post(route('awards.school.store'), $payload)
            ->assertRedirect();

        $award = Award::where('title', 'รางวัลสถานศึกษาทดสอบ')->first();
        $this->assertDatabaseHas('attachments', ['attachable_id' => $award->id, 'category' => 'image']);
    }

    // -----------------------------------------------------------------------
    // สร้างรางวัลสถานศึกษาพร้อมเอกสาร (document category)
    // -----------------------------------------------------------------------
    public function test_store_school_award_with_documents(): void
    {
        $staff = $this->staffUser();
        $year = AcademicYear::factory()->create();

        $payload = $this->basePayload($year) + [
            'documents' => [
                UploadedFile::fake()->create('evidence.pdf', 200, 'application/pdf'),
            ],
        ];

        $this->actingAs($staff)
            ->post(route('awards.school.store'), $payload)
            ->assertRedirect();

        $award = Award::where('title', 'รางวัลสถานศึกษาทดสอบ')->first();
        $this->assertDatabaseHas('attachments', ['attachable_id' => $award->id, 'category' => 'document']);
    }

    public function test_store_school_award_accepts_image_as_document(): void
    {
        $staff = $this->staffUser();
        $year = AcademicYear::factory()->create();

        $payload = $this->basePayload($year) + [
            'documents' => [
                UploadedFile::fake()->image('evidence.jpg')->size(6144),
            ],
        ];

        $this->actingAs($staff)
            ->post(route('awards.school.store'), $payload)
            ->assertRedirect();

        $award = Award::where('title', 'รางวัลสถานศึกษาทดสอบ')->firstOrFail();
        $attachment = Attachment::with('file')
            ->where('attachable_id', $award->id)
            ->where('category', 'document')
            ->firstOrFail();

        $this->assertSame('jpg', $attachment->file->extension);
        $this->assertFalse($attachment->is_public);
        Storage::disk('local')->assertExists($attachment->file->path);
    }

    public function test_attachment_endpoint_accepts_image_as_document(): void
    {
        $staff = $this->staffUser();
        $year = AcademicYear::factory()->create();
        $award = app(AwardService::class)->createSchoolAwardDraft($staff, $this->basePayload($year));

        $this->actingAs($staff)
            ->post(route('awards.school.attachments.store', $award), [
                'category' => 'document',
                'file' => UploadedFile::fake()->image('evidence.jpg')->size(6144),
            ])
            ->assertRedirect(route('awards.school.show', $award));

        $this->assertDatabaseHas('attachments', [
            'attachable_id' => $award->id,
            'category' => 'document',
            'is_public' => false,
        ]);
    }

    // -----------------------------------------------------------------------
    // สร้างรางวัลพร้อมไฟล์ทั้ง 3 ประเภท
    // -----------------------------------------------------------------------
    public function test_store_school_award_with_all_file_types(): void
    {
        $staff = $this->staffUser();
        $year = AcademicYear::factory()->create();

        $payload = $this->basePayload($year) + [
            'photos' => [UploadedFile::fake()->image('photo.jpg', 100, 100)->size(100)],
            'documents' => [UploadedFile::fake()->create('doc.pdf', 100, 'application/pdf')],
            'video' => UploadedFile::fake()->create('clip.mp4', 512, 'video/mp4'),
        ];

        $this->actingAs($staff)
            ->post(route('awards.school.store'), $payload)
            ->assertRedirect();

        $award = Award::where('title', 'รางวัลสถานศึกษาทดสอบ')->first();
        $this->assertDatabaseCount('attachments', 3);
        $this->assertDatabaseHas('attachments', ['attachable_id' => $award->id, 'category' => 'image']);
        $this->assertDatabaseHas('attachments', ['attachable_id' => $award->id, 'category' => 'document']);
        $this->assertDatabaseHas('attachments', ['attachable_id' => $award->id, 'category' => 'video']);
        $this->assertDatabaseMissing('attachments', ['attachable_id' => $award->id, 'is_public' => true]);
    }

    // -----------------------------------------------------------------------
    // ปฏิเสธไฟล์ผิดประเภท
    // -----------------------------------------------------------------------
    public function test_store_rejects_invalid_document_type(): void
    {
        $staff = $this->staffUser();
        $year = AcademicYear::factory()->create();

        $payload = $this->basePayload($year) + [
            'documents' => [UploadedFile::fake()->create('bad.exe', 10, 'application/octet-stream')],
        ];

        $this->actingAs($staff)
            ->post(route('awards.school.store'), $payload)
            ->assertSessionHasErrors('documents.*');

        $this->assertDatabaseMissing('awards', ['title' => 'รางวัลสถานศึกษาทดสอบ']);
    }

    // -----------------------------------------------------------------------
    // ปฏิเสธเอกสารเกิน 5 ไฟล์
    // -----------------------------------------------------------------------
    public function test_store_rejects_too_many_documents(): void
    {
        $staff = $this->staffUser();
        $year = AcademicYear::factory()->create();

        $docs = array_fill(0, 6, UploadedFile::fake()->create('doc.pdf', 10, 'application/pdf'));

        $payload = $this->basePayload($year) + ['documents' => $docs];

        $this->actingAs($staff)
            ->post(route('awards.school.store'), $payload)
            ->assertSessionHasErrors('documents');

        $this->assertDatabaseMissing('awards', ['title' => 'รางวัลสถานศึกษาทดสอบ']);
    }

    // -----------------------------------------------------------------------
    // workflow: สถานะ draft → pending → approved ยังคงเดิม
    // -----------------------------------------------------------------------
    public function test_school_award_workflow_remains_intact(): void
    {
        $staff = $this->staffUser();
        $admin = $this->adminUser();
        $year = AcademicYear::factory()->create();

        // staff สร้าง (draft)
        $this->actingAs($staff)
            ->post(route('awards.school.store'), $this->basePayload($year))
            ->assertRedirect();

        $award = Award::where('title', 'รางวัลสถานศึกษาทดสอบ')->first();
        $this->assertEquals(Award::STATUS_DRAFT, $award->status);

        // staff ส่งอนุมัติ → pending
        $this->actingAs($staff)
            ->post(route('awards.school.submit', $award))
            ->assertRedirect();

        $this->assertEquals(Award::STATUS_PENDING, $award->fresh()->status);

        // admin อนุมัติ → approved
        $this->actingAs($admin)
            ->post(route('awards.school.approve', $award))
            ->assertRedirect();

        $this->assertEquals(Award::STATUS_APPROVED, $award->fresh()->status);
    }

    // -----------------------------------------------------------------------
    // edit: เพิ่มไฟล์ใหม่โดยไฟล์เดิมยังอยู่
    // -----------------------------------------------------------------------
    public function test_update_adds_new_document_without_removing_existing_ones(): void
    {
        $staff = $this->staffUser();
        $year = AcademicYear::factory()->create();

        $award = app(AwardService::class)->createSchoolAwardDraft($staff, [
            'academic_year_id' => $year->id,
            'title' => 'รางวัลเดิม',
            'award_level' => 'national',
            'award_date' => now()->toDateString(),
            'school_name_snapshot' => 'โรงเรียนทดสอบ',
        ], []);

        // อัปโหลดเอกสารเดิม
        $this->actingAs($staff)->post(
            route('awards.school.attachments.store', $award),
            [
                'category' => 'document',
                'file' => UploadedFile::fake()->create('old.pdf', 100, 'application/pdf'),
            ]
        );

        $this->assertDatabaseCount('attachments', 1);

        // ส่ง PUT พร้อมเอกสารใหม่
        $payload = [
            'academic_year_id' => $year->id,
            'title' => 'รางวัลแก้ไขแล้ว',
            'award_level' => 'national',
            'award_date' => now()->toDateString(),
            'school_name_snapshot' => 'โรงเรียนทดสอบ',
            'documents' => [UploadedFile::fake()->create('new.pdf', 100, 'application/pdf')],
        ];

        $this->actingAs($staff)
            ->put(route('awards.school.update', $award), $payload)
            ->assertRedirect();

        // ควรมี 2 ไฟล์ (เดิม 1 + ใหม่ 1)
        $this->assertDatabaseCount('attachments', 2);
        $this->assertDatabaseHas('awards', ['id' => $award->id, 'title' => 'รางวัลแก้ไขแล้ว']);
    }

    // -----------------------------------------------------------------------
    // owner ที่ยังไม่ได้ส่ง (draft) ไม่สามารถเพิ่มไฟล์ได้เมื่อ status = pending
    // -----------------------------------------------------------------------
    public function test_owner_cannot_add_attachment_when_award_is_pending(): void
    {
        $staff = $this->staffUser();
        $year = AcademicYear::factory()->create();

        $award = app(AwardService::class)->createSchoolAwardDraft($staff, [
            'academic_year_id' => $year->id,
            'title' => 'รางวัล',
            'award_level' => 'national',
            'award_date' => now()->toDateString(),
            'school_name_snapshot' => 'โรงเรียนทดสอบ',
        ], []);

        app(AwardService::class)->submitSchoolAward($staff, $award);

        $this->actingAs($staff)->post(
            route('awards.school.attachments.store', $award),
            [
                'category' => 'document',
                'file' => UploadedFile::fake()->create('doc.pdf', 100, 'application/pdf'),
            ]
        )->assertForbidden();

        $this->assertDatabaseCount('attachments', 0);
    }

    // -----------------------------------------------------------------------
    // delete attachment ต้องผ่าน permission
    // -----------------------------------------------------------------------
    public function test_other_staff_cannot_delete_attachment_of_school_award_they_dont_own(): void
    {
        $owner = $this->staffUser();
        $other = $this->staffUser();
        $year = AcademicYear::factory()->create();

        $award = app(AwardService::class)->createSchoolAwardDraft($owner, [
            'academic_year_id' => $year->id,
            'title' => 'รางวัล',
            'award_level' => 'national',
            'award_date' => now()->toDateString(),
            'school_name_snapshot' => 'โรงเรียนทดสอบ',
        ], []);

        $this->actingAs($owner)->post(
            route('awards.school.attachments.store', $award),
            ['category' => 'image', 'file' => UploadedFile::fake()->image('x.jpg', 50, 50)->size(50)]
        );

        $attachment = Attachment::first();

        $this->actingAs($other)
            ->delete(route('awards.school.attachments.destroy', [$award, $attachment]))
            ->assertForbidden();

        $this->assertDatabaseCount('attachments', 1);
    }
}
