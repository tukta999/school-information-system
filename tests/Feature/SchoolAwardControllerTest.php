<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\Award;
use App\Models\OrganizationalUnit;
use App\Models\Personnel;
use App\Models\School;
use App\Models\User;
use App\Services\AwardService;
use App\Services\FileUploadService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SchoolAwardControllerTest extends TestCase
{
    use RefreshDatabase;

    private School $school;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);
        Storage::fake('local');
        $this->school = School::query()->default()->active()->firstOrFail();
        $this->school->update(['name_th' => 'โรงเรียนต้นแบบ']);
    }

    private function userWithRole(string $role): User
    {
        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }

    private function payload(AcademicYear $year, array $overrides = []): array
    {
        return [
            'academic_year_id' => $year->id,
            'title' => 'รางวัลโรงเรียนพระราชทาน',
            'award_level' => Award::LEVEL_PROVINCE,
            'award_date' => now()->toDateString(),
            ...$overrides,
        ];
    }

    private function validYear(array $overrides = []): AcademicYear
    {
        return AcademicYear::factory()->valid()->create([
            'school_id' => $this->school->id,
            ...$overrides,
        ]);
    }

    private function createSchoolAward(User $admin, AcademicYear $year): Award
    {
        return app(AwardService::class)->createSchoolAward($admin, $this->payload($year));
    }

    public function test_admin_can_create_school_award_for_immediate_use(): void
    {
        $admin = $this->userWithRole('admin');
        $year = $this->validYear();

        $response = $this->actingAs($admin)->post(
            route('awards.school.store'),
            $this->payload($year),
        );

        $award = Award::firstOrFail();

        $response->assertRedirect(route('awards.school.show', $award));
        $this->assertSame(Award::STATUS_APPROVED, $award->status);
        $this->assertSame($admin->id, $award->created_by);
        $this->assertSame($admin->id, $award->updated_by);
        $this->assertSame($admin->id, $award->approved_by);
        $this->assertNotNull($award->approved_at);
        $this->assertSame($this->school->name_th, $award->school_name_snapshot);
        $this->assertCount(0, $award->personnel);
    }

    public function test_super_admin_can_create_school_award_for_immediate_use(): void
    {
        $superAdmin = $this->userWithRole('super_admin');
        $year = $this->validYear();

        $this->actingAs($superAdmin)
            ->post(route('awards.school.store'), $this->payload($year))
            ->assertRedirect();

        $this->assertDatabaseHas('awards', [
            'title' => 'รางวัลโรงเรียนพระราชทาน',
            'status' => Award::STATUS_APPROVED,
            'created_by' => $superAdmin->id,
            'approved_by' => $superAdmin->id,
        ]);
    }

    public function test_school_name_is_taken_from_default_school_and_cannot_be_spoofed(): void
    {
        $admin = $this->userWithRole('admin');
        $year = $this->validYear();

        $this->actingAs($admin)
            ->post(route('awards.school.store'), $this->payload($year, [
                'school_name_snapshot' => 'โรงเรียนปลอมจากคำขอ',
            ]))
            ->assertRedirect();

        $this->assertDatabaseHas('awards', [
            'academic_year_id' => $year->id,
            'school_name_snapshot' => 'โรงเรียนต้นแบบ',
        ]);
        $this->assertDatabaseMissing('awards', [
            'school_name_snapshot' => 'โรงเรียนปลอมจากคำขอ',
        ]);
    }

    public function test_network_and_other_award_levels_can_be_saved(): void
    {
        $admin = $this->userWithRole('admin');
        $networkYear = $this->validYear();
        $otherYear = $this->validYear();

        $this->actingAs($admin)
            ->post(route('awards.school.store'), $this->payload($networkYear, [
                'title' => 'รางวัลระดับเครือข่าย',
                'award_level' => Award::LEVEL_NETWORK,
            ]))
            ->assertRedirect();

        $this->actingAs($admin)
            ->post(route('awards.school.store'), $this->payload($otherYear, [
                'title' => 'รางวัลระดับอื่น',
                'award_level' => Award::LEVEL_OTHER,
                'award_level_other' => 'ระดับสหวิทยาเขต',
            ]))
            ->assertRedirect();

        $this->assertDatabaseHas('awards', [
            'title' => 'รางวัลระดับเครือข่าย',
            'award_level' => Award::LEVEL_NETWORK,
            'award_level_other' => null,
        ]);
        $this->assertDatabaseHas('awards', [
            'title' => 'รางวัลระดับอื่น',
            'award_level' => Award::LEVEL_OTHER,
            'award_level_other' => 'ระดับสหวิทยาเขต',
        ]);
    }

    public function test_school_award_rejects_relations_from_another_school(): void
    {
        $admin = $this->userWithRole('admin');
        $year = $this->validYear();
        $otherSchool = School::factory()->create();
        $otherYear = AcademicYear::factory()->valid()->create(['school_id' => $otherSchool->id]);
        $otherUnit = OrganizationalUnit::factory()->create(['school_id' => $otherSchool->id]);
        $otherPersonnel = Personnel::factory()->create(['school_id' => $otherSchool->id]);

        $this->actingAs($admin)
            ->post(route('awards.school.store'), $this->payload($otherYear))
            ->assertSessionHasErrors('academic_year_id');

        $this->actingAs($admin)
            ->post(route('awards.school.store'), $this->payload($year, [
                'organizational_unit_id' => $otherUnit->id,
                'personnel' => [[
                    'personnel_id' => $otherPersonnel->id,
                    'duty_role' => 'ผู้รับผิดชอบ',
                ]],
            ]))
            ->assertSessionHasErrors(['organizational_unit_id', 'personnel.0.personnel_id']);

        $this->assertDatabaseCount('awards', 0);
    }

    public function test_award_date_must_be_within_academic_year_dates(): void
    {
        $admin = $this->userWithRole('admin');
        $year = $this->validYear([
            'start_date' => '2025-05-01',
            'end_date' => '2026-03-31',
        ]);

        $this->actingAs($admin)
            ->post(route('awards.school.store'), $this->payload($year, ['award_date' => '2025-04-30']))
            ->assertSessionHasErrors('award_date');

        $this->actingAs($admin)
            ->post(route('awards.school.store'), $this->payload($year, ['award_date' => '2026-04-01']))
            ->assertSessionHasErrors('award_date');

        $this->assertDatabaseCount('awards', 0);
    }

    public function test_selected_personnel_is_preserved_after_validation_failure(): void
    {
        $admin = $this->userWithRole('admin');
        $year = $this->validYear();
        $personnel = Personnel::factory()->create([
            'school_id' => $this->school->id,
            'first_name_th' => 'สมหญิง',
            'last_name_th' => 'ใจดี',
        ]);

        $this->actingAs($admin)
            ->post(route('awards.school.store'), $this->payload($year, [
                'title' => '',
                'personnel' => [[
                    'personnel_id' => $personnel->id,
                    'duty_role' => 'ผู้ประสานงาน',
                ]],
            ]))
            ->assertSessionHasErrors('title');

        $this->actingAs($admin)
            ->get(route('awards.school.create'))
            ->assertOk()
            ->assertSee('สมหญิง')
            ->assertSee('ใจดี')
            ->assertSee('ผู้ประสานงาน');
    }

    public function test_staff_cannot_manage_school_awards_even_via_direct_urls(): void
    {
        $admin = $this->userWithRole('admin');
        $staff = $this->userWithRole('staff');
        $year = $this->validYear();
        $award = $this->createSchoolAward($admin, $year);

        $this->actingAs($staff)->get(route('awards.school.create'))->assertForbidden();
        $this->actingAs($staff)
            ->post(route('awards.school.store'), $this->payload($year))
            ->assertForbidden();
        $this->actingAs($staff)->get(route('awards.school.edit', $award))->assertForbidden();
        $this->actingAs($staff)
            ->put(route('awards.school.update', $award), $this->payload($year, ['title' => 'พยายามแก้ไข']))
            ->assertForbidden();
        $this->actingAs($staff)->delete(route('awards.school.destroy', $award))->assertForbidden();
        $this->actingAs($staff)
            ->post(route('awards.school.attachments.store', $award), [
                'category' => 'image',
                'file' => UploadedFile::fake()->image('blocked.jpg'),
            ])
            ->assertForbidden();

        $this->assertDatabaseHas('awards', [
            'id' => $award->id,
            'title' => 'รางวัลโรงเรียนพระราชทาน',
        ]);
        $this->assertDatabaseCount('attachments', 0);
    }

    public function test_executive_can_view_but_cannot_manage_school_awards(): void
    {
        $admin = $this->userWithRole('admin');
        $executive = $this->userWithRole('executive');
        $year = $this->validYear();
        $award = $this->createSchoolAward($admin, $year);

        $this->actingAs($executive)->get(route('awards.school.show', $award))->assertOk();
        $this->actingAs($executive)->get(route('awards.school.create'))->assertForbidden();
        $this->actingAs($executive)->get(route('awards.school.edit', $award))->assertForbidden();
    }

    public function test_staff_can_view_approved_school_award(): void
    {
        $admin = $this->userWithRole('admin');
        $staff = $this->userWithRole('staff');
        $year = $this->validYear();
        $award = $this->createSchoolAward($admin, $year);

        $this->actingAs($staff)->get(route('awards.school.show', $award))->assertOk();
    }

    public function test_awards_from_another_school_are_not_visible_through_urls_or_index(): void
    {
        $admin = $this->userWithRole('admin');
        $defaultYear = $this->validYear();
        $defaultAward = $this->createSchoolAward($admin, $defaultYear);
        $otherSchool = School::factory()->create();
        $otherYear = AcademicYear::factory()->valid()->create(['school_id' => $otherSchool->id]);
        $otherAward = Award::factory()->school()->create([
            'academic_year_id' => $otherYear->id,
            'title' => 'รางวัลของโรงเรียนอื่น',
        ]);

        $this->actingAs($admin)
            ->get(route('awards.school.show', $otherAward))
            ->assertNotFound();
        $this->actingAs($admin)
            ->get(route('awards.school.edit', $otherAward))
            ->assertNotFound();

        $this->actingAs($admin)
            ->get(route('awards.school.index', ['academic_year_id' => $otherYear->id]))
            ->assertOk()
            ->assertSee($defaultAward->title)
            ->assertDontSee($otherAward->title);
    }

    public function test_edit_includes_the_awards_active_organizational_unit(): void
    {
        $admin = $this->userWithRole('admin');
        $year = $this->validYear();
        $unit = OrganizationalUnit::factory()->create([
            'school_id' => $this->school->id,
            'name_th' => 'กลุ่มสาระที่เปิดใช้งาน',
            'is_active' => true,
        ]);
        $award = $this->createSchoolAward($admin, $year);
        $award->update(['organizational_unit_id' => $unit->id]);

        $this->actingAs($admin)
            ->get(route('awards.school.edit', $award))
            ->assertOk()
            ->assertSeeInOrder(["value=\"{$unit->id}\"", 'selected', $unit->name_th], false);
    }

    public function test_edit_preserves_the_awards_inactive_organizational_unit(): void
    {
        $admin = $this->userWithRole('admin');
        $year = $this->validYear();
        $unit = OrganizationalUnit::factory()->create([
            'school_id' => $this->school->id,
            'name_th' => 'กลุ่มสาระเดิมที่ปิดใช้งาน',
            'is_active' => false,
        ]);
        $award = $this->createSchoolAward($admin, $year);
        $award->update(['organizational_unit_id' => $unit->id]);

        $this->actingAs($admin)
            ->get(route('awards.school.edit', $award))
            ->assertOk()
            ->assertSeeInOrder(["value=\"{$unit->id}\"", 'selected', $unit->name_th], false);
    }

    public function test_index_filters_by_year_award_title_and_award_level(): void
    {
        $admin = $this->userWithRole('admin');
        $year = $this->validYear();
        $otherYear = $this->validYear();

        $this->createSchoolAward($admin, $year)->update([
            'title' => 'รางวัลนวัตกรรมต้นแบบ',
            'award_level' => Award::LEVEL_NETWORK,
            'award_date' => '2026-07-10',
        ]);
        $this->createSchoolAward($admin, $year)->update([
            'title' => 'รางวัลนวัตกรรมระดับอื่น',
            'award_level' => Award::LEVEL_PROVINCE,
            'award_date' => '2026-06-10',
        ]);
        $this->createSchoolAward($admin, $year)->update([
            'title' => 'รางวัลสิ่งแวดล้อม',
            'award_level' => Award::LEVEL_NETWORK,
            'award_date' => '2026-07-15',
        ]);
        $this->createSchoolAward($admin, $otherYear)->update([
            'title' => 'รางวัลนวัตกรรมคนละปี',
            'award_level' => Award::LEVEL_NETWORK,
        ]);

        $response = $this->actingAs($admin)
            ->getJson(route('awards.school.index', [
                'academic_year_id' => $year->id,
                'q' => 'นวัตกรรม',
                'award_level' => Award::LEVEL_NETWORK,
            ]))
            ->assertOk()
            ->assertJsonPath('pagination.total', 1)
            ->assertJsonPath('pagination.current_page', 1);

        $this->assertStringContainsString('รางวัลนวัตกรรมต้นแบบ', $response->json('html'));
        $this->assertStringNotContainsString('รางวัลนวัตกรรมระดับอื่น', $response->json('html'));
        $this->assertStringNotContainsString('รางวัลสิ่งแวดล้อม', $response->json('html'));
        $this->assertStringNotContainsString('รางวัลนวัตกรรมคนละปี', $response->json('html'));
    }

    public function test_index_searches_only_the_award_title(): void
    {
        $admin = $this->userWithRole('admin');
        $year = $this->validYear();
        $this->createSchoolAward($admin, $year)->update([
            'title' => 'รางวัลนวัตกรรมดีเด่น',
            'competition_name' => 'การแข่งขันทั่วไป',
        ]);
        $this->createSchoolAward($admin, $year)->update([
            'title' => 'รางวัลทั่วไป',
            'competition_name' => 'การแข่งขันนวัตกรรมดีเด่น',
            'organizer' => 'หน่วยงานนวัตกรรมดีเด่น',
        ]);

        $response = $this->actingAs($admin)
            ->getJson(route('awards.school.index', [
                'academic_year_id' => $year->id,
                'q' => 'นวัตกรรมดีเด่น',
            ]))
            ->assertOk()
            ->assertJsonPath('pagination.total', 1);

        $this->assertStringContainsString('รางวัลนวัตกรรมดีเด่น', $response->json('html'));
        $this->assertStringNotContainsString('รางวัลทั่วไป', $response->json('html'));
    }

    public function test_index_renders_only_the_three_supported_filters_and_ignores_legacy_parameters(): void
    {
        $admin = $this->userWithRole('admin');
        $year = $this->validYear();
        $this->createSchoolAward($admin, $year)->update(['title' => 'รางวัลรายการที่หนึ่ง']);
        $this->createSchoolAward($admin, $year)->update(['title' => 'รางวัลรายการที่สอง']);

        $this->actingAs($admin)
            ->get(route('awards.school.index', ['academic_year_id' => $year->id]))
            ->assertOk()
            ->assertSee('name="academic_year_id"', false)
            ->assertSee('name="q"', false)
            ->assertSee('name="award_level"', false)
            ->assertSee('id="schoolAwardSearchRoot"', false)
            ->assertDontSee('name="organizational_unit_id"', false)
            ->assertDontSee('name="date_from"', false)
            ->assertDontSee('name="date_to"', false)
            ->assertDontSee('name="sort"', false)
            ->assertDontSee('name="direction"', false);

        $this->actingAs($admin)
            ->getJson(route('awards.school.index', [
                'academic_year_id' => $year->id,
                'organizational_unit_id' => 999999,
                'date_from' => 'invalid-date',
                'date_to' => 'invalid-date',
                'sort' => 'invalid-sort',
                'direction' => 'invalid-direction',
            ]))
            ->assertOk()
            ->assertJsonPath('pagination.total', 2);
    }

    public function test_closed_year_business_rule_returns_validation_instead_of_server_error(): void
    {
        $admin = $this->userWithRole('admin');
        $year = $this->validYear(['status' => AcademicYear::STATUS_CLOSED, 'closed_at' => now()]);

        $this->actingAs($admin)
            ->post(route('awards.school.store'), $this->payload($year))
            ->assertSessionHasErrors('academic_year_id');

        $this->assertDatabaseCount('awards', 0);
    }

    public function test_admin_can_update_school_award_and_it_remains_approved(): void
    {
        $creator = $this->userWithRole('admin');
        $editor = $this->userWithRole('admin');
        $year = $this->validYear();
        $award = $this->createSchoolAward($creator, $year);
        $approvedAt = $award->approved_at;

        $this->actingAs($editor)
            ->put(route('awards.school.update', $award), $this->payload($year, [
                'title' => 'รางวัลโรงเรียนพระราชทาน ฉบับแก้ไข',
            ]))
            ->assertRedirect(route('awards.school.show', $award));

        $award->refresh();
        $this->assertSame('รางวัลโรงเรียนพระราชทาน ฉบับแก้ไข', $award->title);
        $this->assertSame(Award::STATUS_APPROVED, $award->status);
        $this->assertSame($creator->id, $award->approved_by);
        $this->assertTrue($approvedAt->equalTo($award->approved_at));
        $this->assertSame($editor->id, $award->updated_by);
    }

    public function test_admin_can_delete_school_award(): void
    {
        $admin = $this->userWithRole('admin');
        $year = $this->validYear();
        $award = $this->createSchoolAward($admin, $year);

        $this->actingAs($admin)
            ->delete(route('awards.school.destroy', $award))
            ->assertRedirect(route('awards.school.index'));

        $this->assertSoftDeleted('awards', ['id' => $award->id]);
    }

    public function test_legacy_workflow_routes_are_removed(): void
    {
        $this->assertFalse(Route::has('awards.school.submit'));
        $this->assertFalse(Route::has('awards.school.approve'));
        $this->assertFalse(Route::has('awards.school.reject'));
    }

    public function test_download_response_does_not_expose_internal_storage_path(): void
    {
        $admin = $this->userWithRole('admin');
        $staff = $this->userWithRole('staff');
        $year = $this->validYear();
        $award = $this->createSchoolAward($admin, $year);

        $this->actingAs($admin)->post(route('awards.school.attachments.store', $award), [
            'category' => 'image',
            'file' => UploadedFile::fake()->image('photo.jpg', 800, 600),
        ])->assertRedirect();

        $attachment = $award->attachments()->firstOrFail();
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
        $admin = $this->userWithRole('admin');
        $year = $this->validYear();
        $award = $this->createSchoolAward($admin, $year);

        app(FileUploadService::class)->uploadFile(
            UploadedFile::fake()->image('photo.jpg'),
            'image',
            $award,
        );

        $attachment = $award->attachments()->firstOrFail();

        $this->get(route('awards.school.attachments.download', [$award, $attachment]))
            ->assertRedirect(route('login'));
    }
}
