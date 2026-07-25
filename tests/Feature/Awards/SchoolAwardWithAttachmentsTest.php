<?php

namespace Tests\Feature\Awards;

use App\Models\AcademicYear;
use App\Models\Attachment;
use App\Models\Award;
use App\Models\HistoricalEntryWindow;
use App\Models\School;
use App\Models\User;
use App\Services\AwardService;
use App\Services\FileUploadService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SchoolAwardWithAttachmentsTest extends TestCase
{
    use RefreshDatabase;

    private School $school;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
        Storage::fake('local');
        $this->school = School::query()->default()->active()->firstOrFail();
    }

    private function userWithRole(string $role): User
    {
        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }

    private function basePayload(AcademicYear $year, array $overrides = []): array
    {
        return [
            'academic_year_id' => $year->id,
            'title' => 'รางวัลสถานศึกษาทดสอบ',
            'award_level' => Award::LEVEL_NATIONAL,
            'award_date' => now()->toDateString(),
            ...$overrides,
        ];
    }

    private function validYear(): AcademicYear
    {
        return AcademicYear::factory()->valid()->create(['school_id' => $this->school->id]);
    }

    public function test_store_without_attachments_is_approved_immediately(): void
    {
        $admin = $this->userWithRole('admin');
        $year = $this->validYear();

        $this->actingAs($admin)
            ->post(route('awards.school.store'), $this->basePayload($year))
            ->assertRedirect();

        $this->assertDatabaseHas('awards', [
            'title' => 'รางวัลสถานศึกษาทดสอบ',
            'award_type' => Award::TYPE_SCHOOL,
            'status' => Award::STATUS_APPROVED,
            'approved_by' => $admin->id,
        ]);
        $this->assertDatabaseCount('attachments', 0);
    }

    public function test_create_page_renders_submit_loading_controls_for_admin(): void
    {
        $admin = $this->userWithRole('admin');
        $this->validYear();

        $this->actingAs($admin)
            ->get(route('awards.school.create'))
            ->assertOk()
            ->assertSee('data-submit-loading', false)
            ->assertSee('data-submit-button', false)
            ->assertSee('data-submit-spinner', false)
            ->assertSee('บันทึกข้อมูล');
    }

    public function test_store_with_all_file_types(): void
    {
        $admin = $this->userWithRole('admin');
        $year = $this->validYear();
        $payload = $this->basePayload($year) + [
            'photos' => [UploadedFile::fake()->image('photo.jpg', 100, 100)->size(100)],
            'documents' => [UploadedFile::fake()->create('evidence.pdf', 100, 'application/pdf')],
            'video' => UploadedFile::fake()->create('clip.mp4', 512, 'video/mp4'),
        ];

        $this->actingAs($admin)
            ->post(route('awards.school.store'), $payload)
            ->assertRedirect();

        $award = Award::firstOrFail();
        $this->assertDatabaseCount('attachments', 3);
        foreach (['image', 'document', 'video'] as $category) {
            $this->assertDatabaseHas('attachments', [
                'attachable_id' => $award->id,
                'category' => $category,
                'is_public' => false,
            ]);
        }
    }

    public function test_store_accepts_image_as_document(): void
    {
        $admin = $this->userWithRole('admin');
        $year = $this->validYear();
        $payload = $this->basePayload($year) + [
            'documents' => [UploadedFile::fake()->image('evidence.jpg')->size(6144)],
        ];

        $this->actingAs($admin)
            ->post(route('awards.school.store'), $payload)
            ->assertRedirect();

        $attachment = Attachment::with('file')
            ->where('category', 'document')
            ->firstOrFail();

        $this->assertSame('jpg', $attachment->file->extension);
        $this->assertFalse($attachment->is_public);
        Storage::disk('local')->assertExists($attachment->file->path);
    }

    public function test_attachment_endpoint_accepts_image_as_document(): void
    {
        $admin = $this->userWithRole('admin');
        $year = $this->validYear();
        $award = app(AwardService::class)->createSchoolAward(
            $admin,
            $this->basePayload($year),
        );

        $this->actingAs($admin)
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

    public function test_store_rejects_invalid_document_type(): void
    {
        $admin = $this->userWithRole('admin');
        $year = $this->validYear();
        $payload = $this->basePayload($year) + [
            'documents' => [UploadedFile::fake()->create('bad.exe', 10, 'application/octet-stream')],
        ];

        $this->actingAs($admin)
            ->post(route('awards.school.store'), $payload)
            ->assertSessionHasErrors('documents.0');

        $this->assertDatabaseMissing('awards', ['title' => 'รางวัลสถานศึกษาทดสอบ']);
    }

    public function test_store_rejects_more_than_five_documents(): void
    {
        $admin = $this->userWithRole('admin');
        $year = $this->validYear();
        $documents = [];
        for ($i = 1; $i <= 6; $i++) {
            $documents[] = UploadedFile::fake()->create("document-{$i}.pdf", 10, 'application/pdf');
        }

        $this->actingAs($admin)
            ->post(route('awards.school.store'), $this->basePayload($year) + [
                'documents' => $documents,
            ])
            ->assertSessionHasErrors('documents');

        $this->assertDatabaseMissing('awards', ['title' => 'รางวัลสถานศึกษาทดสอบ']);
    }

    public function test_update_adds_new_document_without_removing_existing_file(): void
    {
        $admin = $this->userWithRole('admin');
        $year = $this->validYear();
        $award = app(AwardService::class)->createSchoolAward(
            $admin,
            $this->basePayload($year, ['title' => 'รางวัลเดิม']),
        );

        $this->actingAs($admin)->post(route('awards.school.attachments.store', $award), [
            'category' => 'document',
            'file' => UploadedFile::fake()->create('old.pdf', 100, 'application/pdf'),
        ])->assertRedirect();

        $this->actingAs($admin)
            ->put(route('awards.school.update', $award), $this->basePayload($year, [
                'title' => 'รางวัลแก้ไขแล้ว',
                'documents' => [UploadedFile::fake()->create('new.pdf', 100, 'application/pdf')],
            ]))
            ->assertRedirect();

        $this->assertDatabaseCount('attachments', 2);
        $this->assertDatabaseHas('awards', [
            'id' => $award->id,
            'title' => 'รางวัลแก้ไขแล้ว',
            'status' => Award::STATUS_APPROVED,
        ]);
    }

    public function test_update_removes_selected_attachment_when_main_form_is_saved(): void
    {
        $admin = $this->userWithRole('admin');
        $year = $this->validYear();
        $award = app(AwardService::class)->createSchoolAward(
            $admin,
            $this->basePayload($year, ['title' => 'รางวัลก่อนแก้ไข']),
        );
        $first = app(FileUploadService::class)->uploadFile(
            UploadedFile::fake()->image('remove-me.jpg'),
            'image',
            $award,
        );
        $second = app(FileUploadService::class)->uploadFile(
            UploadedFile::fake()->image('keep-me.jpg'),
            'image',
            $award,
        );

        $this->actingAs($admin)
            ->put(route('awards.school.update', $award), $this->basePayload($year, [
                'title' => 'รางวัลหลังแก้ไข',
                'removed_attachment_ids' => [$first->id],
            ]))
            ->assertRedirect(route('awards.school.show', $award));

        $this->assertDatabaseHas('awards', [
            'id' => $award->id,
            'title' => 'รางวัลหลังแก้ไข',
        ]);
        $this->assertDatabaseMissing('attachments', ['id' => $first->id]);
        $this->assertDatabaseHas('attachments', ['id' => $second->id]);
        $this->assertSoftDeleted('files', ['id' => $first->file_id]);
    }

    public function test_update_rejects_attachment_from_another_award(): void
    {
        $admin = $this->userWithRole('admin');
        $year = $this->validYear();
        $award = app(AwardService::class)->createSchoolAward(
            $admin,
            $this->basePayload($year, ['title' => 'รางวัลเป้าหมาย']),
        );
        $otherAward = app(AwardService::class)->createSchoolAward(
            $admin,
            $this->basePayload($year, ['title' => 'รางวัลอื่น']),
        );
        $otherAttachment = app(FileUploadService::class)->uploadFile(
            UploadedFile::fake()->image('other-award.jpg'),
            'image',
            $otherAward,
        );

        $this->actingAs($admin)
            ->put(route('awards.school.update', $award), $this->basePayload($year, [
                'title' => 'ชื่อที่ไม่ควรถูกบันทึก',
                'removed_attachment_ids' => [$otherAttachment->id],
            ]))
            ->assertSessionHasErrors('removed_attachment_ids.0');

        $this->assertSame('รางวัลเป้าหมาย', $award->fresh()->title);
        $this->assertDatabaseHas('attachments', ['id' => $otherAttachment->id]);
    }

    public function test_update_can_replace_document_when_attachment_limit_is_full(): void
    {
        $admin = $this->userWithRole('admin');
        $year = $this->validYear();
        $award = app(AwardService::class)->createSchoolAward($admin, $this->basePayload($year));
        $this->actingAs($admin);

        for ($i = 1; $i <= 5; $i++) {
            app(FileUploadService::class)->uploadFile(
                UploadedFile::fake()->create("document-{$i}.pdf", 10, 'application/pdf'),
                'document',
                $award,
            );
        }

        $removedAttachment = $award->attachments()->where('category', 'document')->firstOrFail();

        $this->put(route('awards.school.update', $award), $this->basePayload($year, [
            'removed_attachment_ids' => [$removedAttachment->id],
            'documents' => [UploadedFile::fake()->create('replacement.pdf', 10, 'application/pdf')],
        ]))->assertRedirect(route('awards.school.show', $award));

        $this->assertDatabaseMissing('attachments', ['id' => $removedAttachment->id]);
        $this->assertSame(5, $award->attachments()->where('category', 'document')->count());
        $this->assertDatabaseHas('files', [
            'original_name' => 'replacement.pdf',
            'deleted_at' => null,
        ]);
    }

    public function test_staff_cannot_delete_attachment_through_direct_url(): void
    {
        $admin = $this->userWithRole('admin');
        $staff = $this->userWithRole('staff');
        $year = $this->validYear();
        $award = app(AwardService::class)->createSchoolAward(
            $admin,
            $this->basePayload($year),
        );

        $this->actingAs($admin)->post(route('awards.school.attachments.store', $award), [
            'category' => 'image',
            'file' => UploadedFile::fake()->image('photo.jpg', 50, 50)->size(50),
        ])->assertRedirect();

        $attachment = Attachment::firstOrFail();

        $this->actingAs($staff)
            ->delete(route('awards.school.attachments.destroy', [$award, $attachment]))
            ->assertForbidden();

        $this->assertDatabaseCount('attachments', 1);
    }

    public function test_closed_year_attachment_operations_require_reason_without_server_error(): void
    {
        $admin = $this->userWithRole('admin');
        $year = $this->validYear();
        $award = app(AwardService::class)->createSchoolAward(
            $admin,
            $this->basePayload($year),
        );
        $year->update([
            'status' => AcademicYear::STATUS_CLOSED,
            'closed_at' => now(),
        ]);

        $this->actingAs($admin)
            ->post(route('awards.school.attachments.store', $award), [
                'category' => 'image',
                'file' => UploadedFile::fake()->image('closed-year.jpg'),
            ])
            ->assertSessionHasErrors('reason');

        $this->assertDatabaseCount('attachments', 0);
        $this->assertDatabaseCount('files', 0);

        $this->actingAs($admin)
            ->post(route('awards.school.attachments.store', $award), [
                'category' => 'image',
                'file' => UploadedFile::fake()->image('closed-year.jpg'),
                'reason' => 'เพิ่มหลักฐานตามหนังสือราชการ',
            ])
            ->assertRedirect(route('awards.school.show', $award));

        $attachment = Attachment::firstOrFail();

        $this->actingAs($admin)
            ->delete(route('awards.school.attachments.destroy', [$award, $attachment]))
            ->assertSessionHasErrors('reason');
        $this->assertNotNull(Attachment::find($attachment->id));

        $this->actingAs($admin)
            ->delete(route('awards.school.attachments.destroy', [$award, $attachment]), [
                'reason' => 'ลบไฟล์ที่แนบผิดรายการ',
            ])
            ->assertRedirect(route('awards.school.show', $award));

        $this->assertDatabaseMissing('attachments', ['id' => $attachment->id]);
    }

    public function test_detail_is_read_only_and_closed_year_attachment_controls_are_on_edit(): void
    {
        $admin = $this->userWithRole('admin');
        $year = $this->validYear();
        $award = app(AwardService::class)->createSchoolAward($admin, $this->basePayload($year));

        $this->actingAs($admin)->post(route('awards.school.attachments.store', $award), [
            'category' => 'image',
            'file' => UploadedFile::fake()->image('evidence.jpg'),
        ])->assertRedirect();

        $year->update([
            'status' => AcademicYear::STATUS_CLOSED,
            'closed_at' => now(),
        ]);

        $this->actingAs($admin)
            ->get(route('awards.school.show', $award))
            ->assertOk()
            ->assertSee('data-award-image-preview', false)
            ->assertDontSee('data-attachment-removal-toggle', false)
            ->assertDontSee('action="'.route('awards.school.attachments.store', $award).'"', false);

        $this->get(route('awards.school.edit', $award))
            ->assertOk()
            ->assertSee('id="closedYearAttachmentReason"', false)
            ->assertSee('name="removed_attachment_ids[]"', false)
            ->assertSee('data-attachment-removal-toggle', false);
    }

    public function test_closed_year_deferred_removal_requires_reason_and_active_entry_window(): void
    {
        $superAdmin = $this->userWithRole('super_admin');
        $year = $this->validYear();
        $award = app(AwardService::class)->createSchoolAward(
            $superAdmin,
            $this->basePayload($year, ['title' => 'รางวัลปีปิด']),
        );
        $attachment = app(FileUploadService::class)->uploadFile(
            UploadedFile::fake()->image('closed-year-evidence.jpg'),
            'image',
            $award,
        );
        $year->update([
            'status' => AcademicYear::STATUS_CLOSED,
            'closed_at' => now(),
        ]);
        HistoricalEntryWindow::factory()->create([
            'academic_year_id' => $year->id,
            'created_by' => $superAdmin->id,
        ]);

        $this->actingAs($superAdmin)
            ->put(route('awards.school.update', $award), $this->basePayload($year, [
                'removed_attachment_ids' => [$attachment->id],
            ]))
            ->assertSessionHasErrors('reason');

        $this->assertDatabaseHas('attachments', ['id' => $attachment->id]);

        $this->put(route('awards.school.update', $award), $this->basePayload($year, [
            'removed_attachment_ids' => [$attachment->id],
            'reason' => 'นำภาพที่แนบผิดรายการออก',
        ]))->assertRedirect(route('awards.school.show', $award));

        $this->assertDatabaseMissing('attachments', ['id' => $attachment->id]);
    }

    public function test_attachment_count_limit_returns_validation_instead_of_server_error(): void
    {
        $admin = $this->userWithRole('admin');
        $year = $this->validYear();
        $award = app(AwardService::class)->createSchoolAward($admin, $this->basePayload($year));
        $this->actingAs($admin);

        for ($i = 1; $i <= 10; $i++) {
            app(FileUploadService::class)->uploadFile(
                UploadedFile::fake()->image("photo-{$i}.jpg"),
                'image',
                $award,
            );
        }

        $this->post(route('awards.school.attachments.store', $award), [
            'category' => 'image',
            'file' => UploadedFile::fake()->image('photo-11.jpg'),
        ])->assertSessionHasErrors('file');

        $this->assertSame(10, $award->attachments()->where('category', 'image')->count());
    }

    public function test_update_rejects_files_over_remaining_limit_without_changing_award(): void
    {
        $admin = $this->userWithRole('admin');
        $year = $this->validYear();
        $award = app(AwardService::class)->createSchoolAward(
            $admin,
            $this->basePayload($year, ['title' => 'ชื่อเดิม']),
        );
        $this->actingAs($admin);

        for ($i = 1; $i <= 5; $i++) {
            app(FileUploadService::class)->uploadFile(
                UploadedFile::fake()->create("document-{$i}.pdf", 10, 'application/pdf'),
                'document',
                $award,
            );
        }

        $this->put(route('awards.school.update', $award), $this->basePayload($year, [
            'title' => 'ชื่อที่ไม่ควรถูกบันทึก',
            'documents' => [UploadedFile::fake()->create('document-6.pdf', 10, 'application/pdf')],
        ]))->assertSessionHasErrors('documents');

        $this->assertSame('ชื่อเดิม', $award->fresh()->title);
        $this->assertSame(5, $award->attachments()->where('category', 'document')->count());
    }
}
