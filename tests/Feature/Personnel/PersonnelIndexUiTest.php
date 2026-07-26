<?php

namespace Tests\Feature\Personnel;

use App\Models\AcademicRank;
use App\Models\EmploymentType;
use App\Models\File;
use App\Models\OrganizationalUnit;
use App\Models\Personnel;
use App\Models\Position;
use App\Models\School;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Tests\TestCase;

class PersonnelIndexUiTest extends TestCase
{
    use RefreshDatabase;

    private School $school;

    private User $superAdmin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
        DB::table('schools')->delete();
        $this->school = School::factory()->default()->create();
        $this->superAdmin = User::factory()->create();
        $this->superAdmin->assignRole('super_admin');
    }

    public function test_index_shows_school_summary_and_auto_search_hooks(): void
    {
        Personnel::factory()->create([
            'school_id' => $this->school->id,
            'status' => 'active',
            'gender' => 'male',
        ]);
        Personnel::factory()->create([
            'school_id' => $this->school->id,
            'status' => 'inactive',
            'gender' => 'male',
        ]);
        Personnel::factory()->create([
            'school_id' => $this->school->id,
            'status' => 'active',
            'gender' => 'female',
        ]);

        $response = $this->actingAs($this->superAdmin)
            ->get(route('settings.personnel.index'));

        $response
            ->assertOk()
            ->assertViewHas('personnelSummary', fn (array $summary) => $summary === [
                'total' => 3,
                'active' => 2,
                'male' => 2,
                'female' => 1,
                'administration' => 0,
                'subject_group' => 0,
                'foreign_teacher' => 0,
            ])
            ->assertSee('บุคลากรทั้งหมด')
            ->assertSee('data-personnel-index', false)
            ->assertSee('data-personnel-filter-form', false)
            ->assertSee('data-personnel-search-input', false)
            ->assertSee('data-personnel-results', false)
            ->assertDontSee('อื่นๆ');
    }

    public function test_search_covers_multiple_words_position_unit_rank_and_linked_account(): void
    {
        $linkedUser = User::factory()->create([
            'name' => 'บัญชีครูสมชาย',
            'email' => 'somchai.personnel@example.test',
        ]);
        $employmentType = EmploymentType::factory()->create(['name_th' => 'ข้าราชการครู']);
        $position = Position::factory()->create(['name_th' => 'ครูผู้สอน']);
        $rank = AcademicRank::factory()->create(['name_th' => 'ชำนาญการพิเศษ']);
        $unit = OrganizationalUnit::factory()->create([
            'school_id' => $this->school->id,
            'name_th' => 'กลุ่มสาระวิทยาศาสตร์',
        ]);
        $target = Personnel::factory()->create([
            'school_id' => $this->school->id,
            'user_id' => $linkedUser->id,
            'employment_type_id' => $employmentType->id,
            'staff_code' => 'SCI-001',
            'first_name_th' => 'สมชาย',
            'last_name_th' => 'ใจดี',
            'status' => 'active',
        ]);
        $target->positionHistories()->create([
            'position_id' => $position->id,
            'position_number' => 'PN-998',
            'start_date' => today()->subYear(),
        ]);
        $target->rankHistories()->create([
            'academic_rank_id' => $rank->id,
            'effective_date' => today()->subYear(),
        ]);
        $target->unitAssignments()->create([
            'organizational_unit_id' => $unit->id,
            'is_primary' => true,
            'start_date' => today()->subYear(),
        ]);
        $inactivePersonnel = Personnel::factory()->create([
            'school_id' => $this->school->id,
            'first_name_th' => 'มาลี',
            'status' => 'inactive',
        ]);

        foreach ([
            'สมชาย ใจดี',
            'PN-998',
            'วิทยาศาสตร์',
            'ชำนาญการพิเศษ',
            'somchai.personnel@example.test',
        ] as $search) {
            $this->actingAs($this->superAdmin)
                ->get(route('settings.personnel.index', ['q' => $search]))
                ->assertOk()
                ->assertViewHas('personnel', fn ($results) => $results->total() === 1
                    && $results->first()->is($target));
        }

        $this->actingAs($this->superAdmin)
            ->get(route('settings.personnel.index', ['status' => 'inactive']))
            ->assertOk()
            ->assertViewHas('personnel', fn ($results) => $results->total() === 1
                && $results->first()->is($inactivePersonnel))
            ->assertViewHas('personnelSummary', fn (array $summary) => $summary['total'] === 2);

        $this->actingAs($this->superAdmin)
            ->get(route('settings.personnel.index', ['q' => '%_']))
            ->assertOk()
            ->assertViewHas('search', '');
    }

    public function test_index_uses_secure_photo_url_and_displays_service_information(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-07-26 12:00:00'));
        $personnel = Personnel::factory()->create([
            'school_id' => $this->school->id,
            'staff_code' => 'T777',
            'birth_date' => '1966-10-01',
            'government_service_start_date' => '2000-10-01',
            'gender' => 'female',
        ]);
        $file = File::create([
            'uuid' => Str::uuid()->toString(),
            'disk' => 'local',
            'path' => 'uploads/images/personnel-index-test.jpg',
            'original_name' => 'profile.jpg',
            'extension' => 'jpg',
            'mime_type' => 'image/jpeg',
            'size_bytes' => 1024,
            'checksum_sha256' => str_repeat('b', 64),
            'uploaded_by' => $this->superAdmin->id,
        ]);
        $personnel->attachments()->create([
            'file_id' => $file->id,
            'category' => 'image',
            'is_cover' => true,
            'is_public' => false,
        ]);

        $response = $this->actingAs($this->superAdmin)
            ->get(route('settings.personnel.index'));

        $response
            ->assertOk()
            ->assertSee('25 ปี 9 เดือน 25 วัน')
            ->assertSee('เกษียณ 30/09/2570')
            ->assertSee('personnel-gender is-female', false)
            ->assertSee('src="'.route('settings.personnel.photo', $personnel).'"', false)
            ->assertDontSee('uploads/images/personnel-index-test.jpg');
    }

    public function test_index_filters_and_displays_employment_status_separately_from_system_status(): void
    {
        Personnel::factory()->create([
            'school_id' => $this->school->id,
            'first_name_th' => 'บุคลากรปกติ',
            'employment_status' => Personnel::EMPLOYMENT_STATUS_NORMAL,
            'status' => 'active',
        ]);
        $retired = Personnel::factory()->create([
            'school_id' => $this->school->id,
            'first_name_th' => 'บุคลากรเกษียณ',
            'employment_status' => Personnel::EMPLOYMENT_STATUS_RETIRED,
            'status' => 'active',
        ]);

        $this->actingAs($this->superAdmin)
            ->get(route('settings.personnel.index', [
                'employment_status' => Personnel::EMPLOYMENT_STATUS_RETIRED,
            ]))
            ->assertOk()
            ->assertViewHas('employmentStatus', Personnel::EMPLOYMENT_STATUS_RETIRED)
            ->assertViewHas('personnel', fn ($results) => $results->total() === 1
                && $results->first()->is($retired))
            ->assertSee('data-personnel-employment-status-filter', false)
            ->assertSee('personnel-employment-badge is-retired', false)
            ->assertSee('เกษียณ')
            ->assertSee('เปิดใช้งาน');
    }

    public function test_current_personnel_summary_separates_three_groups_without_double_counting(): void
    {
        $administrationUnit = OrganizationalUnit::factory()->create([
            'school_id' => $this->school->id,
            'unit_type' => OrganizationalUnit::TYPE_ADMINISTRATION_GROUP,
        ]);
        $subjectUnit = OrganizationalUnit::factory()->create([
            'school_id' => $this->school->id,
            'unit_type' => OrganizationalUnit::TYPE_SUBJECT_GROUP,
        ]);

        $administrationPersonnel = Personnel::factory()->create([
            'school_id' => $this->school->id,
        ]);
        $subjectPersonnel = Personnel::factory()->create([
            'school_id' => $this->school->id,
        ]);
        $foreignTeacher = Personnel::factory()->create([
            'school_id' => $this->school->id,
            'is_foreign_teacher' => true,
        ]);
        $retiredPersonnel = Personnel::factory()->create([
            'school_id' => $this->school->id,
            'employment_status' => Personnel::EMPLOYMENT_STATUS_RETIRED,
        ]);
        $inactivePersonnel = Personnel::factory()->create([
            'school_id' => $this->school->id,
            'status' => 'inactive',
        ]);

        foreach ([
            [$administrationPersonnel, $administrationUnit],
            [$subjectPersonnel, $subjectUnit],
            [$foreignTeacher, $subjectUnit],
            [$retiredPersonnel, $subjectUnit],
            [$inactivePersonnel, $administrationUnit],
        ] as [$personnel, $unit]) {
            $personnel->unitAssignments()->create([
                'organizational_unit_id' => $unit->id,
                'is_primary' => true,
                'start_date' => today()->subYear(),
            ]);
        }

        $this->actingAs($this->superAdmin)
            ->get(route('settings.personnel.index'))
            ->assertOk()
            ->assertViewHas('personnelSummary', fn (array $summary) => [
                $summary['administration'],
                $summary['subject_group'],
                $summary['foreign_teacher'],
            ] === [1, 1, 1])
            ->assertSee('personnel-category-summary', false)
            ->assertSee('ฝ่ายบริหาร')
            ->assertSee('กลุ่มสาระ')
            ->assertSee('ครูต่างชาติ');
    }
}
