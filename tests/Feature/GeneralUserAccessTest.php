<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\Award;
use App\Models\School;
use App\Models\Student;
use App\Models\User;
use App\Services\FileUploadService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class GeneralUserAccessTest extends TestCase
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

    public function test_general_user_can_view_aggregate_reports_search_awards_and_download_files(): void
    {
        $generalUser = $this->userWithRole('general_user');
        $admin = $this->userWithRole('admin');
        $year = $this->validYear();
        $studentAward = Award::factory()->student()->create([
            'academic_year_id' => $year->id,
            'title' => 'รางวัลนักเรียนสำหรับผู้ใช้ทั่วไป',
            'created_by' => $admin->id,
        ]);
        $schoolAward = Award::factory()->school()->create([
            'academic_year_id' => $year->id,
            'title' => 'รางวัลสถานศึกษาสำหรับผู้ใช้ทั่วไป',
            'created_by' => $admin->id,
        ]);

        $this->actingAs($admin);
        $studentAttachment = app(FileUploadService::class)->uploadFile(
            UploadedFile::fake()->image('student-award.jpg'),
            'image',
            $studentAward,
        );
        $schoolAttachment = app(FileUploadService::class)->uploadFile(
            UploadedFile::fake()->create('school-award.pdf', 100, 'application/pdf'),
            'document',
            $schoolAward,
        );

        $this->actingAs($generalUser)
            ->get(route('dashboard', ['academic_year_id' => $year->id]))
            ->assertOk()
            ->assertSee('จำนวนนักเรียนแยกตามห้องและเพศ')
            ->assertDontSee('ส่งออก Excel')
            ->assertDontSee('ดูรายชื่อ');

        $this->actingAs($generalUser)
            ->get(route('awards.students.index', [
                'academic_year_id' => $year->id,
                'q' => 'สำหรับผู้ใช้ทั่วไป',
            ]))
            ->assertOk()
            ->assertSee($studentAward->title);
        $this->actingAs($generalUser)
            ->get(route('awards.students.show', $studentAward))
            ->assertOk();
        $this->actingAs($generalUser)
            ->get(route('awards.students.attachments.download', [$studentAward, $studentAttachment]))
            ->assertOk();

        $this->actingAs($generalUser)
            ->get(route('awards.school.index', [
                'academic_year_id' => $year->id,
                'q' => 'สำหรับผู้ใช้ทั่วไป',
            ]))
            ->assertOk()
            ->assertSee($schoolAward->title);
        $this->actingAs($generalUser)
            ->get(route('awards.school.show', $schoolAward))
            ->assertOk();
        $this->actingAs($generalUser)
            ->get(route('awards.school.attachments.download', [$schoolAward, $schoolAttachment]))
            ->assertOk();
    }

    public function test_general_user_cannot_manage_awards_or_search_recipient_sources(): void
    {
        $generalUser = $this->userWithRole('general_user');
        $admin = $this->userWithRole('admin');
        $year = $this->validYear();
        $studentAward = Award::factory()->student()->create([
            'academic_year_id' => $year->id,
            'created_by' => $admin->id,
        ]);
        $schoolAward = Award::factory()->school()->create([
            'academic_year_id' => $year->id,
            'created_by' => $admin->id,
        ]);

        $this->actingAs($generalUser)->get(route('awards.students.create'))->assertForbidden();
        $this->actingAs($generalUser)->post(route('awards.students.store'), [])->assertForbidden();
        $this->actingAs($generalUser)->get(route('awards.students.edit', $studentAward))->assertForbidden();
        $this->actingAs($generalUser)->put(route('awards.students.update', $studentAward), [])->assertForbidden();
        $this->actingAs($generalUser)->delete(route('awards.students.destroy', $studentAward))->assertForbidden();
        $this->actingAs($generalUser)->post(route('awards.students.attachments.store', $studentAward), [])->assertForbidden();
        $this->actingAs($generalUser)->get(route('awards.students.search-students'))->assertForbidden();

        $this->actingAs($generalUser)->get(route('awards.school.create'))->assertForbidden();
        $this->actingAs($generalUser)->post(route('awards.school.store'), [])->assertForbidden();
        $this->actingAs($generalUser)->get(route('awards.school.edit', $schoolAward))->assertForbidden();
        $this->actingAs($generalUser)->put(route('awards.school.update', $schoolAward), [])->assertForbidden();
        $this->actingAs($generalUser)->delete(route('awards.school.destroy', $schoolAward))->assertForbidden();
        $this->actingAs($generalUser)->post(route('awards.school.attachments.store', $schoolAward), [])->assertForbidden();
        $this->actingAs($generalUser)->get(route('awards.personnel.search'))->assertForbidden();
    }

    public function test_general_user_cannot_view_individual_records_export_or_manage_settings(): void
    {
        $generalUser = $this->userWithRole('general_user');
        $year = $this->validYear();
        $student = Student::factory()->create();

        $this->actingAs($generalUser)->get(route('students.index'))->assertForbidden();
        $this->actingAs($generalUser)->get(route('students.show', $student))->assertForbidden();
        $this->actingAs($generalUser)->get(route('students.export'))->assertForbidden();
        $this->actingAs($generalUser)
            ->get(route('students.reports.summary.export', ['academic_year_id' => $year->id]))
            ->assertForbidden();
        $this->actingAs($generalUser)->get(route('settings.personnel.index'))->assertForbidden();
        $this->actingAs($generalUser)->get(route('settings.academic-years.index'))->assertForbidden();
        $this->actingAs($generalUser)->get(route('settings.schools.index'))->assertForbidden();
        $this->actingAs($generalUser)->get(route('settings.users.index'))->assertForbidden();
    }

    public function test_general_user_cannot_view_unapproved_school_award(): void
    {
        $generalUser = $this->userWithRole('general_user');
        $admin = $this->userWithRole('admin');
        $year = $this->validYear();
        $draft = Award::factory()->school()->draft()->create([
            'academic_year_id' => $year->id,
            'title' => 'รางวัลฉบับร่าง',
            'created_by' => $admin->id,
        ]);

        $this->actingAs($generalUser)
            ->get(route('awards.school.show', $draft))
            ->assertForbidden();

        $this->actingAs($generalUser)
            ->get(route('awards.school.index', ['academic_year_id' => $year->id]))
            ->assertOk()
            ->assertDontSee($draft->title);
    }

    private function userWithRole(string $role): User
    {
        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }

    private function validYear(): AcademicYear
    {
        return AcademicYear::factory()->valid()->create([
            'school_id' => $this->school->id,
        ]);
    }
}
