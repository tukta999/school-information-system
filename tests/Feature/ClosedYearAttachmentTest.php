<?php

namespace Tests\Feature;

use App\Events\ClosedYearAttachmentOverridden;
use App\Models\AcademicYear;
use App\Models\Project;
use App\Models\User;
use App\Services\FileUploadService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ClosedYearAttachmentTest extends TestCase
{
    use RefreshDatabase;

    protected FileUploadService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = new FileUploadService();
        Storage::fake('local');

        // สร้าง Roles ถ้ายังไม่มี
        Role::firstOrCreate(['name' => 'super_admin']);
        Role::firstOrCreate(['name' => 'admin']);
        Role::firstOrCreate(['name' => 'executive']);
        Role::firstOrCreate(['name' => 'staff']);

        // สร้าง Permission ถ้ายังไม่มี
        $permission = Permission::firstOrCreate(['name' => 'academic-years.attachments.override']);

        $adminRole = Role::findByName('admin');
        if (!$adminRole->hasPermissionTo($permission)) {
            $adminRole->givePermissionTo($permission);
        }
    }

    public function test_staff_cannot_upload_attachment_to_closed_year(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Cannot modify attachments in a closed academic year.');

        $staff = User::factory()->create();
        $staff->assignRole('staff');
        $this->actingAs($staff);

        $year = AcademicYear::factory()->closed()->create();
        $project = Project::factory()->create(['academic_year_id' => $year->id]);
        $file = UploadedFile::fake()->image('test.jpg')->size(1024);

        $this->service->uploadFile($file, 'image', $project);
    }

    public function test_executive_cannot_upload_attachment_to_closed_year(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Cannot modify attachments in a closed academic year.');

        $executive = User::factory()->create();
        $executive->assignRole('executive');
        $this->actingAs($executive);

        $year = AcademicYear::factory()->closed()->create();
        $project = Project::factory()->create(['academic_year_id' => $year->id]);
        $file = UploadedFile::fake()->image('test.jpg')->size(1024);

        $this->service->uploadFile($file, 'image', $project);
    }

    public function test_admin_can_upload_attachment_to_closed_year_with_reason(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('admin');
        $this->actingAs($admin);

        $year = AcademicYear::factory()->closed()->create();
        $project = Project::factory()->create(['academic_year_id' => $year->id]);
        $file = UploadedFile::fake()->image('test.jpg')->size(1024);

        $attachment = $this->service->uploadFile(
            $file,
            'image',
            $project,
            reason: 'แก้ไขเอกสารตามคำสั่งผู้อำนวยการ'
        );

        $this->assertNotNull($attachment);
        $this->assertEquals('image', $attachment->category);
    }

    public function test_super_admin_can_upload_attachment_to_closed_year_with_reason(): void
    {
        $superAdmin = User::factory()->create();
        $superAdmin->assignRole('super_admin');
        $this->actingAs($superAdmin);

        $year = AcademicYear::factory()->closed()->create();
        $project = Project::factory()->create(['academic_year_id' => $year->id]);
        $file = UploadedFile::fake()->image('test.jpg')->size(1024);

        $attachment = $this->service->uploadFile(
            $file,
            'image',
            $project,
            reason: 'แก้ไขข้อมูลตามคำขอ'
        );

        $this->assertNotNull($attachment);
        $this->assertEquals('image', $attachment->category);
    }

    public function test_admin_cannot_upload_without_reason_to_closed_year(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Reason is required when modifying attachments in a closed academic year.');

        $admin = User::factory()->create();
        $admin->assignRole('admin');
        $this->actingAs($admin);

        $year = AcademicYear::factory()->closed()->create();
        $project = Project::factory()->create(['academic_year_id' => $year->id]);
        $file = UploadedFile::fake()->image('test.jpg')->size(1024);

        $this->service->uploadFile($file, 'image', $project);
    }

    public function test_admin_without_permission_cannot_upload_to_closed_year(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Cannot modify attachments in a closed academic year.');

        $admin = User::factory()->create();
        $adminRole = Role::findByName('admin');
        $admin->assignRole($adminRole);

        // ถอน Permission ออกจาก Role admin ก่อน
        $permission = Permission::findByName('academic-years.attachments.override');
        $adminRole->revokePermissionTo($permission);

        $this->actingAs($admin);

        $year = AcademicYear::factory()->closed()->create();
        $project = Project::factory()->create(['academic_year_id' => $year->id]);
        $file = UploadedFile::fake()->image('test.jpg')->size(1024);

        $this->service->uploadFile($file, 'image', $project, reason: 'เหตุผล');
    }

    public function test_can_upload_attachment_to_open_year_without_reason(): void
    {
        $staff = User::factory()->create();
        $staff->assignRole('staff');
        $this->actingAs($staff);

        $year = AcademicYear::factory()->open()->create();
        $project = Project::factory()->create(['academic_year_id' => $year->id]);
        $file = UploadedFile::fake()->image('test.jpg')->size(1024);

        $attachment = $this->service->uploadFile($file, 'image', $project);

        $this->assertNotNull($attachment);
        $this->assertEquals('image', $attachment->category);
    }

    public function test_staff_cannot_delete_attachment_from_closed_year(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Cannot modify attachments in a closed academic year.');

        $staff = User::factory()->create();
        $staff->assignRole('staff');

        // สร้าง attachment ในปี open ก่อน
        $year = AcademicYear::factory()->open()->create();
        $project = Project::factory()->create(['academic_year_id' => $year->id]);

        $this->actingAs($staff);
        $file = UploadedFile::fake()->image('test.jpg')->size(1024);
        $attachment = $this->service->uploadFile($file, 'image', $project);

        // ปิดปี
        $year->update(['status' => 'closed', 'closed_at' => now()]);

        // พยายามลบ
        $this->service->deleteAttachment($attachment);
    }

    public function test_admin_can_delete_attachment_from_closed_year_with_reason(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('admin');

        // สร้าง attachment ในปี open ก่อน
        $year = AcademicYear::factory()->open()->create();
        $project = Project::factory()->create(['academic_year_id' => $year->id]);

        $this->actingAs($admin);
        $file = UploadedFile::fake()->image('test.jpg')->size(1024);
        $attachment = $this->service->uploadFile($file, 'image', $project);
        $attachmentId = $attachment->id;

        // ปิดปี
        $year->update(['status' => 'closed', 'closed_at' => now()]);

        // ลบด้วยเหตุผล
        $result = $this->service->deleteAttachment($attachment, 'ลบเอกสารที่ไม่ถูกต้อง');

        $this->assertTrue($result);

        // ตรวจสอบว่า attachment ถูก soft delete
        $this->assertDatabaseMissing('attachments', [
            'id' => $attachmentId,
            'deleted_at' => null,
        ]);
    }

    public function test_event_dispatched_when_override_successful(): void
    {
        Event::fake();

        $admin = User::factory()->create();
        $admin->assignRole('admin');
        $this->actingAs($admin);

        $year = AcademicYear::factory()->closed()->create();
        $project = Project::factory()->create(['academic_year_id' => $year->id]);
        $file = UploadedFile::fake()->image('test.jpg')->size(1024);

        $attachment = $this->service->uploadFile(
            $file,
            'image',
            $project,
            reason: 'แก้ไขเอกสาร'
        );

        Event::assertDispatched(ClosedYearAttachmentOverridden::class, function ($event) use ($year, $admin, $project, $attachment) {
            return $event->academicYearId === $year->id
                && $event->actorUserId === $admin->id
                && $event->action === 'upload'
                && $event->attachableType === Project::class
                && $event->attachableId === $project->id
                && $event->attachmentId === $attachment->id
                && $event->reason === 'แก้ไขเอกสาร';
        });
    }

    public function test_event_not_dispatched_when_upload_fails(): void
    {
        Event::fake();

        $this->expectException(\InvalidArgumentException::class);

        $staff = User::factory()->create();
        $staff->assignRole('staff');
        $this->actingAs($staff);

        $year = AcademicYear::factory()->closed()->create();
        $project = Project::factory()->create(['academic_year_id' => $year->id]);
        $file = UploadedFile::fake()->image('test.jpg')->size(1024);

        try {
            $this->service->uploadFile($file, 'image', $project);
        } finally {
            Event::assertNotDispatched(ClosedYearAttachmentOverridden::class);
        }
    }

    public function test_event_not_dispatched_for_open_year(): void
    {
        Event::fake();

        $staff = User::factory()->create();
        $staff->assignRole('staff');
        $this->actingAs($staff);

        $year = AcademicYear::factory()->open()->create();
        $project = Project::factory()->create(['academic_year_id' => $year->id]);
        $file = UploadedFile::fake()->image('test.jpg')->size(1024);

        $this->service->uploadFile($file, 'image', $project);

        Event::assertNotDispatched(ClosedYearAttachmentOverridden::class);
    }

    public function test_closed_year_lock_applies_only_to_attachments(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('admin');
        $this->actingAs($admin);

        $year = AcademicYear::factory()->closed()->create();

        // ตรวจสอบว่าไม่สามารถสร้างโครงการใหม่ในปีปิดได้
        // (จะต้องมี Observer หรือ Policy ป้องกัน แต่ยังไม่ได้สร้างในขั้นตอนนี้)
        $project = Project::factory()->create([
            'academic_year_id' => $year->id,
            'name' => 'โครงการในปีปิด',
        ]);

        // แต่สามารถเพิ่ม attachment ได้ด้วย override permission
        $file = UploadedFile::fake()->image('test.jpg')->size(1024);
        $attachment = $this->service->uploadFile($file, 'image', $project, reason: 'เพิ่มเอกสารตามคำสั่ง');

        $this->assertNotNull($attachment);
    }
}
