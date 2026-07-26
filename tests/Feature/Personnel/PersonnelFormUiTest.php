<?php

namespace Tests\Feature\Personnel;

use App\Models\File;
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

class PersonnelFormUiTest extends TestCase
{
    use RefreshDatabase;

    private School $school;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
        DB::table('schools')->delete();
        $this->school = School::factory()->default()->create();
    }

    public function test_create_form_exposes_the_phase_two_fields_without_other_gender(): void
    {
        $response = $this->actingAs($this->superAdmin())
            ->get(route('settings.personnel.create'));

        $response
            ->assertOk()
            ->assertSee('enctype="multipart/form-data"', false)
            ->assertSee('data-personnel-form', false)
            ->assertSee('name="profile_photo"', false)
            ->assertSee('data-profile-photo-crop-modal', false)
            ->assertSee('data-profile-photo-crop-image', false)
            ->assertSee('data-apply-profile-photo-crop', false)
            ->assertSee('data-crop-action="zoom-in"', false)
            ->assertSee('data-crop-action="rotate-left"', false)
            ->assertSee('data-crop-action="reset"', false)
            ->assertSee('name="employment_status"', false)
            ->assertSee('name="is_foreign_teacher"', false)
            ->assertSee('id="personnel-foreign-teacher"', false)
            ->assertSee('ระบุเป็นครูต่างชาติ')
            ->assertSee('<option value="normal"', false)
            ->assertSee('<option value="retired"', false)
            ->assertSee('<option value="transferred"', false)
            ->assertSee('<option value="resigned"', false)
            ->assertSee('<option value="deceased"', false)
            ->assertSee('name="government_service_end_date"', false)
            ->assertSee('name="use_staff_code_as_position_number"', false)
            ->assertSee('วันที่เกษียณ')
            ->assertSee('อายุราชการรวม')
            ->assertSee('<option value="male"', false)
            ->assertSee('<option value="female"', false)
            ->assertDontSee('<option value="other"', false);
    }

    public function test_edit_form_shows_retirement_duration_matching_code_and_secure_photo_url(): void
    {
        $this->travelTo(CarbonImmutable::parse('2026-07-26 12:00:00'));
        $superAdmin = $this->superAdmin();
        $personnel = Personnel::factory()->create([
            'school_id' => $this->school->id,
            'staff_code' => 'T777',
            'birth_date' => '1966-10-01',
            'government_service_start_date' => '2000-10-01',
        ]);
        $position = Position::factory()->create();

        $personnel->positionHistories()->create([
            'position_id' => $position->id,
            'position_number' => 'T777',
            'start_date' => '2020-01-01',
        ]);

        $file = File::create([
            'uuid' => Str::uuid()->toString(),
            'disk' => 'local',
            'path' => 'uploads/images/personnel-ui-test.jpg',
            'original_name' => 'profile.jpg',
            'extension' => 'jpg',
            'mime_type' => 'image/jpeg',
            'size_bytes' => 1024,
            'checksum_sha256' => str_repeat('a', 64),
            'uploaded_by' => $superAdmin->id,
        ]);
        $personnel->attachments()->create([
            'file_id' => $file->id,
            'category' => 'image',
            'is_cover' => true,
            'is_public' => false,
        ]);

        $response = $this->actingAs($superAdmin)
            ->get(route('settings.personnel.edit', $personnel));

        $response
            ->assertOk()
            ->assertSee('30/09/2570')
            ->assertSee('25 ปี 9 เดือน 25 วัน')
            ->assertSee('src="'.route('settings.personnel.photo', $personnel).'"', false)
            ->assertSee('name="remove_profile_photo"', false);

        $content = $response->getContent();

        $this->assertMatchesRegularExpression(
            '/id="personnel-position-number"[^>]*readonly/s',
            $content,
        );
        $this->assertMatchesRegularExpression(
            '/data-use-staff-code-as-position-number[^>]*checked/s',
            $content,
        );
        $this->assertStringNotContainsString('uploads/images/personnel-ui-test.jpg', $content);
    }

    private function superAdmin(): User
    {
        $user = User::factory()->create();
        $user->assignRole('super_admin');

        return $user;
    }
}
