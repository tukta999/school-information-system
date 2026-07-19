<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\Award;
use App\Models\User;
use App\Services\AwardService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SchoolAwardControllerTest extends TestCase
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

    private function draftSchoolAward(User $creator, AcademicYear $year): Award
    {
        return app(AwardService::class)->createSchoolAwardDraft($creator, [
            'academic_year_id' => $year->id,
            'title' => 'รางวัลโรงเรียนพระราชทาน',
            'award_level' => 'province',
            'award_date' => now()->toDateString(),
            'school_name_snapshot' => 'โรงเรียนทดสอบ',
        ]);
    }

    public function test_staff_can_create_draft_school_award(): void
    {
        $staff = $this->staffUser();
        $year = AcademicYear::factory()->create();

        $response = $this->actingAs($staff)->post(route('awards.school.store'), [
            'academic_year_id' => $year->id,
            'title' => 'รางวัลโรงเรียนพระราชทาน',
            'award_level' => 'province',
            'award_date' => now()->toDateString(),
            'school_name_snapshot' => 'โรงเรียนทดสอบ',
        ]);

        $response->assertRedirect();
        $this->assertDatabaseHas('awards', [
            'title' => 'รางวัลโรงเรียนพระราชทาน',
            'status' => 'draft',
            'created_by' => $staff->id,
        ]);
    }

    public function test_school_award_not_visible_to_others_until_approved(): void
    {
        $staff = $this->staffUser();
        $other = $this->staffUser();
        $year = AcademicYear::factory()->create();
        $award = $this->draftSchoolAward($staff, $year);

        $this->actingAs($other)->get(route('awards.school.show', $award))->assertForbidden();
        $this->actingAs($staff)->get(route('awards.school.show', $award))->assertOk();
    }

    public function test_executive_cannot_see_pending_school_award(): void
    {
        $staff = $this->staffUser();
        $executive = $this->executiveUser();
        $year = AcademicYear::factory()->create();
        $award = $this->draftSchoolAward($staff, $year);

        app(AwardService::class)->submitSchoolAward($staff, $award);

        $this->actingAs($executive)->get(route('awards.school.show', $award))->assertForbidden();
    }

    public function test_executive_can_see_approved_school_award(): void
    {
        $staff = $this->staffUser();
        $admin = $this->adminUser();
        $executive = $this->executiveUser();
        $year = AcademicYear::factory()->create();
        $award = $this->draftSchoolAward($staff, $year);

        app(AwardService::class)->submitSchoolAward($staff, $award);
        app(AwardService::class)->approveSchoolAward($admin, $award);

        $this->actingAs($executive)->get(route('awards.school.show', $award))->assertOk();
    }

    public function test_staff_can_submit_own_draft(): void
    {
        $staff = $this->staffUser();
        $year = AcademicYear::factory()->create();
        $award = $this->draftSchoolAward($staff, $year);

        $this->actingAs($staff)->post(route('awards.school.submit', $award))->assertRedirect();

        $this->assertDatabaseHas('awards', ['id' => $award->id, 'status' => 'pending']);
    }

    public function test_executive_cannot_approve_school_award(): void
    {
        $staff = $this->staffUser();
        $executive = $this->executiveUser();
        $year = AcademicYear::factory()->create();
        $award = $this->draftSchoolAward($staff, $year);
        app(AwardService::class)->submitSchoolAward($staff, $award);

        $this->actingAs($executive)->post(route('awards.school.approve', $award))->assertForbidden();
    }

    public function test_staff_cannot_approve_school_award(): void
    {
        $staff = $this->staffUser();
        $year = AcademicYear::factory()->create();
        $award = $this->draftSchoolAward($staff, $year);
        app(AwardService::class)->submitSchoolAward($staff, $award);

        $this->actingAs($staff)->post(route('awards.school.approve', $award))->assertForbidden();
    }

    public function test_admin_can_approve_school_award(): void
    {
        $staff = $this->staffUser();
        $admin = $this->adminUser();
        $year = AcademicYear::factory()->create();
        $award = $this->draftSchoolAward($staff, $year);
        app(AwardService::class)->submitSchoolAward($staff, $award);

        $this->actingAs($admin)->post(route('awards.school.approve', $award))->assertRedirect();

        $this->assertDatabaseHas('awards', ['id' => $award->id, 'status' => 'approved', 'approved_by' => $admin->id]);
    }

    public function test_admin_can_reject_school_award_with_reason(): void
    {
        $staff = $this->staffUser();
        $admin = $this->adminUser();
        $year = AcademicYear::factory()->create();
        $award = $this->draftSchoolAward($staff, $year);
        app(AwardService::class)->submitSchoolAward($staff, $award);

        $this->actingAs($admin)->post(route('awards.school.reject', $award), [
            'rejection_reason' => 'ข้อมูลไม่ครบถ้วน',
        ])->assertRedirect();

        $this->assertDatabaseHas('awards', [
            'id' => $award->id,
            'status' => 'rejected',
            'rejected_by' => $admin->id,
            'rejection_reason' => 'ข้อมูลไม่ครบถ้วน',
        ]);
    }

    public function test_reject_requires_reason(): void
    {
        $staff = $this->staffUser();
        $admin = $this->adminUser();
        $year = AcademicYear::factory()->create();
        $award = $this->draftSchoolAward($staff, $year);
        app(AwardService::class)->submitSchoolAward($staff, $award);

        $this->actingAs($admin)->post(route('awards.school.reject', $award), [])
            ->assertSessionHasErrors('rejection_reason');
    }

    public function test_rejected_award_can_be_edited_and_resubmitted(): void
    {
        $staff = $this->staffUser();
        $admin = $this->adminUser();
        $year = AcademicYear::factory()->create();
        $award = $this->draftSchoolAward($staff, $year);
        app(AwardService::class)->submitSchoolAward($staff, $award);
        app(AwardService::class)->rejectSchoolAward($admin, $award, 'แก้ไขข้อมูล');

        $this->actingAs($staff)->put(route('awards.school.update', $award), [
            'academic_year_id' => $year->id,
            'title' => 'รางวัลโรงเรียนพระราชทาน (แก้ไข)',
            'award_level' => 'province',
            'award_date' => now()->toDateString(),
            'school_name_snapshot' => 'โรงเรียนทดสอบ',
        ])->assertRedirect();

        $this->actingAs($staff)->post(route('awards.school.submit', $award))->assertRedirect();

        $this->assertDatabaseHas('awards', ['id' => $award->id, 'status' => 'pending', 'title' => 'รางวัลโรงเรียนพระราชทาน (แก้ไข)']);
    }

    public function test_admin_created_school_award_still_requires_approval(): void
    {
        $admin = $this->adminUser();
        $year = AcademicYear::factory()->create();
        $award = $this->draftSchoolAward($admin, $year);

        $this->assertEquals('draft', $award->status);

        app(AwardService::class)->submitSchoolAward($admin, $award);
        $this->assertEquals('pending', $award->refresh()->status);

        $this->actingAs($admin)->post(route('awards.school.approve', $award))->assertRedirect();
        $this->assertEquals('approved', $award->refresh()->status);
    }

    public function test_staff_cannot_edit_pending_school_award(): void
    {
        $staff = $this->staffUser();
        $year = AcademicYear::factory()->create();
        $award = $this->draftSchoolAward($staff, $year);
        app(AwardService::class)->submitSchoolAward($staff, $award);

        $response = $this->actingAs($staff)->put(route('awards.school.update', $award), [
            'academic_year_id' => $year->id,
            'title' => 'พยายามแก้ไข',
            'award_level' => 'province',
            'award_date' => now()->toDateString(),
            'school_name_snapshot' => 'โรงเรียนทดสอบ',
        ]);

        $response->assertStatus(500);
        $this->assertDatabaseHas('awards', ['id' => $award->id, 'status' => 'pending', 'title' => 'รางวัลโรงเรียนพระราชทาน']);
    }

    public function test_uploading_eleventh_image_is_rejected(): void
    {
        $staff = $this->staffUser();
        $year = AcademicYear::factory()->create();
        $award = $this->draftSchoolAward($staff, $year);

        for ($i = 0; $i < 10; $i++) {
            $this->actingAs($staff)->post(route('awards.school.attachments.store', $award), [
                'category' => 'image',
                'file' => UploadedFile::fake()->image("photo{$i}.jpg"),
            ])->assertRedirect();
        }

        $this->assertEquals(10, $award->attachments()->where('category', 'image')->count());

        $response = $this->actingAs($staff)->post(route('awards.school.attachments.store', $award), [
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
        $award = $this->draftSchoolAward($staff, $year);

        $this->actingAs($staff)->post(route('awards.school.attachments.store', $award), [
            'category' => 'video',
            'file' => UploadedFile::fake()->create('clip1.mp4', 10240, 'video/mp4'),
        ])->assertRedirect();

        $this->assertEquals(1, $award->attachments()->where('category', 'video')->count());

        $response = $this->actingAs($staff)->post(route('awards.school.attachments.store', $award), [
            'category' => 'video',
            'file' => UploadedFile::fake()->create('clip2.mp4', 10240, 'video/mp4'),
        ]);

        $response->assertStatus(500);
        $this->assertEquals(1, $award->attachments()->where('category', 'video')->count());
    }

    public function test_pending_school_award_attachments_cannot_be_changed_by_staff(): void
    {
        $staff = $this->staffUser();
        $year = AcademicYear::factory()->create();
        $award = $this->draftSchoolAward($staff, $year);
        app(AwardService::class)->submitSchoolAward($staff, $award);

        $response = $this->actingAs($staff)->post(route('awards.school.attachments.store', $award), [
            'category' => 'image',
            'file' => UploadedFile::fake()->image('photo.jpg'),
        ]);

        $response->assertForbidden();
        $this->assertEquals(0, $award->attachments()->count());
    }

    public function test_download_response_does_not_expose_internal_storage_path(): void
    {
        $staff = $this->staffUser();
        $year = AcademicYear::factory()->create();
        $award = $this->draftSchoolAward($staff, $year);

        $this->actingAs($staff)->post(route('awards.school.attachments.store', $award), [
            'category' => 'image',
            'file' => UploadedFile::fake()->image('photo.jpg', 800, 600),
        ])->assertRedirect();

        $attachment = $award->attachments()->first();

        $response = $this->actingAs($staff)
            ->get(route('awards.school.attachments.download', [$award, $attachment]));

        $response->assertOk();
        $disposition = $response->headers->get('content-disposition');
        $this->assertStringContainsString('photo.jpg', $disposition);
        $this->assertStringNotContainsString($attachment->file->path, $disposition);
        $this->assertStringNotContainsString($attachment->file->uuid, $disposition);
    }

    public function test_guest_cannot_download_school_award_attachment(): void
    {
        $staff = $this->staffUser();
        $year = AcademicYear::factory()->create();
        $award = $this->draftSchoolAward($staff, $year);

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

        $this->get(route('awards.school.attachments.download', [$award, $attachment]))
            ->assertRedirect(route('login'));
    }
}
