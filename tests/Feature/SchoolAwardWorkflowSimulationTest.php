<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\Award;
use App\Models\OrganizationalUnit;
use App\Models\Personnel;
use App\Models\School;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SchoolAwardWorkflowSimulationTest extends TestCase
{
    use RefreshDatabase;

    public function test_five_awards_complete_realistic_http_workflow(): void
    {
        Storage::fake('local');
        $this->seed(RolePermissionSeeder::class);

        $school = School::query()->default()->active()->firstOrFail();
        $school->update(['name_th' => 'โรงเรียนจำลองระบบสารสนเทศ']);
        $year = AcademicYear::factory()
            ->valid()
            ->open()
            ->withDates('2026-05-01', '2027-03-31')
            ->create(['school_id' => $school->id]);
        $unit = OrganizationalUnit::factory()->create([
            'school_id' => $school->id,
            'name_th' => 'กลุ่มบริหารวิชาการ',
        ]);
        $personnel = Personnel::factory()->create([
            'school_id' => $school->id,
            'first_name_th' => 'อรุณ',
            'last_name_th' => 'ทดสอบระบบ',
        ]);
        $admin = User::factory()->create();
        $admin->assignRole('admin');
        $superAdmin = User::factory()->create();
        $superAdmin->assignRole('super_admin');
        $staff = User::factory()->create();
        $staff->assignRole('staff');
        $executive = User::factory()->create();
        $executive->assignRole('executive');

        $levels = [
            Award::LEVEL_SCHOOL,
            Award::LEVEL_PROVINCE,
            Award::LEVEL_DISTRICT,
            Award::LEVEL_NATIONAL,
            Award::LEVEL_OTHER,
        ];

        foreach ($levels as $index => $level) {
            $actor = $index === 4 ? $superAdmin : $admin;
            $payload = [
                'academic_year_id' => $year->id,
                'title' => 'รางวัลจำลองลำดับที่ '.($index + 1),
                'award_level' => $level,
                'award_level_other' => $level === Award::LEVEL_OTHER ? 'ระดับความร่วมมือพิเศษ' : null,
                'award_date' => sprintf('2026-%02d-15', $index + 5),
                'organizational_unit_id' => $unit->id,
            ];

            if ($index % 2 === 0) {
                $payload['personnel'] = [[
                    'personnel_id' => $personnel->id,
                    'duty_role' => 'ผู้ประสานงาน',
                ]];
            }

            if ($index === 0) {
                $payload['photos'] = [UploadedFile::fake()->image('award-photo.jpg')];
            }

            $this->actingAs($actor)
                ->post(route('awards.school.store'), $payload)
                ->assertRedirect();
        }

        $awards = Award::query()->schoolType()->orderBy('id')->get();
        $this->assertCount(5, $awards);
        foreach ($awards as $award) {
            $this->assertSame(Award::STATUS_APPROVED, $award->status);
            $this->assertSame($year->id, $award->academic_year_id);
            $this->assertSame($unit->id, $award->organizational_unit_id);
            $this->assertSame('โรงเรียนจำลองระบบสารสนเทศ', $award->school_name_snapshot);
            $this->assertNotNull($award->approved_at);
            $this->assertNotNull($award->approved_by);
        }
        $this->assertCount(1, $awards[0]->personnel);
        $this->assertCount(0, $awards[1]->personnel);
        $this->assertCount(1, $awards[2]->personnel);
        $this->assertDatabaseCount('attachments', 1);

        $this->actingAs($admin)
            ->post(route('awards.school.attachments.store', $awards[2]), [
                'category' => 'document',
                'title' => 'หนังสือรับรอง',
                'file' => UploadedFile::fake()->create('certificate.pdf', 100, 'application/pdf'),
            ])
            ->assertRedirect(route('awards.school.show', $awards[2]));
        $this->assertDatabaseCount('attachments', 2);

        $this->actingAs($staff)
            ->get(route('awards.school.index', ['academic_year_id' => $year->id]))
            ->assertOk()
            ->assertSee('รางวัลจำลองลำดับที่ 1')
            ->assertSee('รางวัลจำลองลำดับที่ 5');
        $this->actingAs($executive)
            ->get(route('awards.school.show', $awards[0]))
            ->assertOk();

        $this->actingAs($admin)
            ->put(route('awards.school.update', $awards[1]), [
                'academic_year_id' => $year->id,
                'title' => 'รางวัลจำลองลำดับที่ 2 ฉบับแก้ไข',
                'award_level' => Award::LEVEL_PROVINCE,
                'award_date' => '2026-06-20',
                'organizational_unit_id' => $unit->id,
            ])
            ->assertRedirect(route('awards.school.show', $awards[1]));
        $this->assertDatabaseHas('awards', [
            'id' => $awards[1]->id,
            'title' => 'รางวัลจำลองลำดับที่ 2 ฉบับแก้ไข',
            'status' => Award::STATUS_APPROVED,
        ]);

        $document = $awards[2]->attachments()->where('category', 'document')->firstOrFail();
        $this->actingAs($staff)
            ->get(route('awards.school.attachments.download', [$awards[2], $document]))
            ->assertOk();

        $this->actingAs($admin)
            ->delete(route('awards.school.destroy', $awards[4]))
            ->assertRedirect(route('awards.school.index'));

        $this->assertSame(4, Award::query()->schoolType()->count());
        $this->assertSame(5, Award::withTrashed()->schoolType()->count());
    }
}
