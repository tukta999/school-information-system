<?php

namespace Tests\Feature\Personnel;

use App\Models\Personnel;
use App\Models\Position;
use App\Models\School;
use App\Models\User;
use Carbon\CarbonImmutable;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class PersonnelPhaseOneTest extends TestCase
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

    public function test_retirement_date_uses_the_confirmed_september_boundary(): void
    {
        $septemberBirthday = new Personnel(['birth_date' => '1980-09-30']);
        $octoberBirthday = new Personnel(['birth_date' => '1980-10-01']);
        $missingBirthday = new Personnel;

        $this->assertSame('2040-09-30', $septemberBirthday->retirementDate()?->toDateString());
        $this->assertSame('2041-09-30', $octoberBirthday->retirementDate()?->toDateString());
        $this->assertNull($missingBirthday->retirementDate());
    }

    public function test_government_service_duration_uses_today_retirement_or_explicit_end_date(): void
    {
        $activePersonnel = new Personnel([
            'birth_date' => '1990-05-15',
            'government_service_start_date' => '2020-01-01',
        ]);
        $retiredPersonnel = new Personnel([
            'birth_date' => '1960-09-30',
            'government_service_start_date' => '2000-10-01',
        ]);
        $explicitlyEndedPersonnel = new Personnel([
            'birth_date' => '1960-09-30',
            'government_service_start_date' => '2000-10-01',
            'government_service_end_date' => '2021-12-31',
        ]);

        $this->assertSame(
            CarbonImmutable::parse('2020-01-01')->diffInDays('2025-04-15'),
            $activePersonnel->governmentServiceDuration(CarbonImmutable::parse('2025-04-15'))?->totalDays,
        );
        $this->assertSame(
            CarbonImmutable::parse('2000-10-01')->diffInDays('2020-09-30'),
            $retiredPersonnel->governmentServiceDuration(CarbonImmutable::parse('2025-04-15'))?->totalDays,
        );
        $this->assertSame(
            CarbonImmutable::parse('2000-10-01')->diffInDays('2021-12-31'),
            $explicitlyEndedPersonnel->governmentServiceDuration(CarbonImmutable::parse('2025-04-15'))?->totalDays,
        );
    }

    public function test_gender_is_limited_to_male_and_female(): void
    {
        $this->actingAs($this->userWithRole('super_admin'))
            ->post(route('settings.personnel.store'), $this->validPayload([
                'gender' => 'other',
            ]))
            ->assertSessionHasErrors('gender');

        $this->assertDatabaseCount('personnel', 0);
    }

    public function test_government_service_end_date_is_validated_and_persisted(): void
    {
        $superAdmin = $this->userWithRole('super_admin');

        $this->actingAs($superAdmin)
            ->post(route('settings.personnel.store'), $this->validPayload([
                'government_service_start_date' => '2020-01-01',
                'government_service_end_date' => '2019-12-31',
            ]))
            ->assertSessionHasErrors('government_service_end_date');

        $this->actingAs($superAdmin)
            ->post(route('settings.personnel.store'), $this->validPayload([
                'staff_code' => 'T901',
                'government_service_end_date' => '2025-03-31',
            ]))
            ->assertSessionHasErrors('government_service_start_date');

        $this->actingAs($superAdmin)
            ->post(route('settings.personnel.store'), $this->validPayload([
                'staff_code' => 'T902',
                'government_service_start_date' => '2020-01-01',
                'government_service_end_date' => '2025-03-31',
            ]))
            ->assertRedirect(route('settings.personnel.index'));

        $personnel = Personnel::where('staff_code', 'T902')->firstOrFail();

        $this->assertSame('2025-03-31', $personnel->government_service_end_date?->toDateString());
    }

    public function test_staff_code_can_be_used_as_the_position_number(): void
    {
        $position = Position::factory()->create();

        $this->actingAs($this->userWithRole('super_admin'))
            ->post(route('settings.personnel.store'), $this->validPayload([
                'staff_code' => 'same-001',
                'position_id' => $position->id,
                'position_number' => 'SHOULD-BE-REPLACED',
                'use_staff_code_as_position_number' => true,
            ]))
            ->assertRedirect(route('settings.personnel.index'));

        $personnel = Personnel::where('staff_code', 'SAME-001')->firstOrFail();

        $this->assertDatabaseHas('personnel_position_histories', [
            'personnel_id' => $personnel->id,
            'position_number' => 'SAME-001',
        ]);
    }

    public function test_profile_photo_can_be_uploaded_replaced_and_removed_privately(): void
    {
        Storage::fake('local');
        $superAdmin = $this->userWithRole('super_admin');

        $this->actingAs($superAdmin)
            ->post(route('settings.personnel.store'), $this->validPayload([
                'profile_photo' => UploadedFile::fake()->image('first.jpg', 300, 300)->size(100),
            ]))
            ->assertRedirect(route('settings.personnel.index'));

        $personnel = Personnel::where('staff_code', 'T900')->firstOrFail();
        $firstAttachment = $personnel->profilePhoto()->with('file')->firstOrFail();

        $this->assertFalse($firstAttachment->is_public);
        $this->assertTrue($firstAttachment->is_cover);
        Storage::disk('local')->assertExists($firstAttachment->file->path);

        $this->actingAs($superAdmin)
            ->put(route('settings.personnel.update', $personnel), $this->validPayload([
                'profile_photo' => UploadedFile::fake()->image('replacement.png', 200, 250)->size(120),
            ]))
            ->assertRedirect(route('settings.personnel.index'));

        $personnel->refresh();
        $replacement = $personnel->profilePhoto()->with('file')->firstOrFail();

        $this->assertNotSame($firstAttachment->id, $replacement->id);
        $this->assertSame('replacement.png', $replacement->file->original_name);
        $this->assertSame(1, $personnel->attachments()->where('category', 'image')->count());
        $this->assertDatabaseMissing('attachments', ['id' => $firstAttachment->id]);

        $this->actingAs($superAdmin)
            ->put(route('settings.personnel.update', $personnel), $this->validPayload([
                'remove_profile_photo' => true,
            ]))
            ->assertRedirect(route('settings.personnel.index'));

        $this->assertSame(0, $personnel->attachments()->where('category', 'image')->count());
    }

    public function test_profile_photo_rejects_invalid_files(): void
    {
        Storage::fake('local');

        $this->actingAs($this->userWithRole('super_admin'))
            ->post(route('settings.personnel.store'), $this->validPayload([
                'profile_photo' => UploadedFile::fake()->create('profile.pdf', 100, 'application/pdf'),
            ]))
            ->assertSessionHasErrors('profile_photo');

        $this->assertDatabaseCount('personnel', 0);
        $this->assertDatabaseCount('attachments', 0);
    }

    public function test_profile_photo_route_enforces_permission_and_school_ownership(): void
    {
        Storage::fake('local');
        $superAdmin = $this->userWithRole('super_admin');

        $this->actingAs($superAdmin)
            ->post(route('settings.personnel.store'), $this->validPayload([
                'profile_photo' => UploadedFile::fake()->image('profile.jpg', 100, 100),
            ]));

        $personnel = Personnel::where('staff_code', 'T900')->firstOrFail();

        $this->actingAs($superAdmin)
            ->get(route('settings.personnel.photo', $personnel))
            ->assertOk()
            ->assertHeader('Cache-Control', 'no-store, private')
            ->assertHeader('X-Content-Type-Options', 'nosniff');

        $this->actingAs($this->userWithRole('staff'))
            ->get(route('settings.personnel.photo', $personnel))
            ->assertForbidden();

        $otherSchool = School::factory()->create();
        $otherPersonnel = Personnel::factory()->create(['school_id' => $otherSchool->id]);

        $this->actingAs($superAdmin)
            ->get(route('settings.personnel.photo', $otherPersonnel))
            ->assertNotFound();
    }

    private function validPayload(array $overrides = []): array
    {
        return array_replace([
            'staff_code' => 'T900',
            'prefix' => 'นาย',
            'first_name_th' => 'ทดสอบ',
            'last_name_th' => 'ระบบ',
            'gender' => 'male',
            'status' => 'active',
        ], $overrides);
    }

    private function userWithRole(string $role): User
    {
        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }
}
