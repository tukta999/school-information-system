<?php

namespace Tests\Feature;

use App\Models\EmploymentType;
use App\Models\OrganizationalUnit;
use App\Models\Personnel;
use App\Models\PersonnelUnitAssignment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PersonnelTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_and_personnel_are_one_to_one(): void
    {
        $user = User::factory()->create();
        $employmentType = EmploymentType::factory()->create();

        $personnel = Personnel::create([
            'user_id' => $user->id,
            'employment_type_id' => $employmentType->id,
            'staff_code' => 'STAFF-001',
            'prefix' => 'นาย',
            'first_name_th' => 'สมชาย',
            'last_name_th' => 'ใจดี',
            'status' => 'active',
        ]);

        $this->assertEquals($user->id, $personnel->user->id);
        $this->assertEquals($personnel->id, $user->personnel->id);
    }

    public function test_user_can_only_link_to_one_personnel(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('This user is already linked to another personnel record.');

        $user = User::factory()->create();
        $employmentType = EmploymentType::factory()->create();

        Personnel::create([
            'user_id' => $user->id,
            'employment_type_id' => $employmentType->id,
            'staff_code' => 'STAFF-001',
            'prefix' => 'นาย',
            'first_name_th' => 'สมชาย',
            'last_name_th' => 'ใจดี',
            'status' => 'active',
        ]);

        Personnel::create([
            'user_id' => $user->id,
            'employment_type_id' => $employmentType->id,
            'staff_code' => 'STAFF-002',
            'prefix' => 'นาง',
            'first_name_th' => 'สมหญิง',
            'last_name_th' => 'ใจดี',
            'status' => 'active',
        ]);
    }

    public function test_admin_can_exist_without_personnel(): void
    {
        $admin = User::factory()->create(['email' => 'admin@school.test']);

        $this->assertNull($admin->personnel);
    }

    public function test_personnel_can_have_one_active_primary_assignment(): void
    {
        $employmentType = EmploymentType::factory()->create();
        $personnel = Personnel::factory()->create(['employment_type_id' => $employmentType->id]);
        $unit1 = OrganizationalUnit::factory()->create();

        $assignment = PersonnelUnitAssignment::create([
            'personnel_id' => $personnel->id,
            'organizational_unit_id' => $unit1->id,
            'is_primary' => true,
            'start_date' => now(),
        ]);

        $this->assertTrue($assignment->exists);
    }

    public function test_personnel_cannot_have_multiple_active_primary_assignments(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Personnel can only have one active primary assignment.');

        $employmentType = EmploymentType::factory()->create();
        $personnel = Personnel::factory()->create(['employment_type_id' => $employmentType->id]);
        $unit1 = OrganizationalUnit::factory()->create();
        $unit2 = OrganizationalUnit::factory()->create();

        PersonnelUnitAssignment::create([
            'personnel_id' => $personnel->id,
            'organizational_unit_id' => $unit1->id,
            'is_primary' => true,
            'start_date' => now(),
        ]);

        PersonnelUnitAssignment::create([
            'personnel_id' => $personnel->id,
            'organizational_unit_id' => $unit2->id,
            'is_primary' => true,
            'start_date' => now(),
        ]);
    }

    public function test_personnel_can_have_multiple_active_secondary_assignments(): void
    {
        $employmentType = EmploymentType::factory()->create();
        $personnel = Personnel::factory()->create(['employment_type_id' => $employmentType->id]);
        $unit1 = OrganizationalUnit::factory()->create();
        $unit2 = OrganizationalUnit::factory()->create();

        PersonnelUnitAssignment::create([
            'personnel_id' => $personnel->id,
            'organizational_unit_id' => $unit1->id,
            'is_primary' => false,
            'start_date' => now(),
        ]);

        PersonnelUnitAssignment::create([
            'personnel_id' => $personnel->id,
            'organizational_unit_id' => $unit2->id,
            'is_primary' => false,
            'start_date' => now(),
        ]);

        $this->assertEquals(2, $personnel->unitAssignments()->count());
    }

    public function test_assignment_history_is_preserved(): void
    {
        $employmentType = EmploymentType::factory()->create();
        $personnel = Personnel::factory()->create(['employment_type_id' => $employmentType->id]);
        $unit = OrganizationalUnit::factory()->create();

        $oldAssignment = PersonnelUnitAssignment::create([
            'personnel_id' => $personnel->id,
            'organizational_unit_id' => $unit->id,
            'is_primary' => true,
            'start_date' => now()->subYear(),
            'end_date' => now()->subMonth(),
        ]);

        $newAssignment = PersonnelUnitAssignment::create([
            'personnel_id' => $personnel->id,
            'organizational_unit_id' => $unit->id,
            'is_primary' => true,
            'start_date' => now(),
        ]);

        $this->assertEquals(2, $personnel->unitAssignments()->count());
        $this->assertNotNull($oldAssignment->end_date);
        $this->assertNull($newAssignment->end_date);
    }

    public function test_overlapping_assignments_are_prevented(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Overlapping assignment detected for the same unit and personnel.');

        $employmentType = EmploymentType::factory()->create();
        $personnel = Personnel::factory()->create(['employment_type_id' => $employmentType->id]);
        $unit = OrganizationalUnit::factory()->create();

        PersonnelUnitAssignment::create([
            'personnel_id' => $personnel->id,
            'organizational_unit_id' => $unit->id,
            'is_primary' => false,
            'start_date' => now(),
            'end_date' => now()->addMonths(6),
        ]);

        PersonnelUnitAssignment::create([
            'personnel_id' => $personnel->id,
            'organizational_unit_id' => $unit->id,
            'is_primary' => false,
            'start_date' => now()->addMonths(3),
            'end_date' => now()->addMonths(9),
        ]);
    }

    public function test_citizen_id_is_encrypted(): void
    {
        $employmentType = EmploymentType::factory()->create();
        $personnel = Personnel::create([
            'employment_type_id' => $employmentType->id,
            'staff_code' => 'STAFF-001',
            'prefix' => 'นาย',
            'first_name_th' => 'สมชาย',
            'last_name_th' => 'ใจดี',
            'citizen_id' => '1234567890123',
            'status' => 'active',
        ]);

        $this->assertNotEquals('1234567890123', $personnel->getAttributes()['citizen_id_encrypted']);
        $this->assertNotNull($personnel->getAttributes()['citizen_id_hash']);
        $this->assertEquals('1234567890123', $personnel->citizen_id);
    }

    public function test_citizen_id_rejects_invalid_format(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Citizen ID must be exactly 13 digits.');

        $employmentType = EmploymentType::factory()->create();

        Personnel::create([
            'employment_type_id' => $employmentType->id,
            'staff_code' => 'STAFF-001',
            'prefix' => 'นาย',
            'first_name_th' => 'สมชาย',
            'last_name_th' => 'ใจดี',
            'citizen_id' => '12345',
            'status' => 'active',
        ]);
    }

    public function test_duplicate_citizen_id_is_prevented(): void
    {
        $this->expectException(\Illuminate\Database\UniqueConstraintViolationException::class);

        $employmentType = EmploymentType::factory()->create();

        Personnel::create([
            'employment_type_id' => $employmentType->id,
            'staff_code' => 'STAFF-001',
            'prefix' => 'นาย',
            'first_name_th' => 'สมชาย',
            'last_name_th' => 'ใจดี',
            'citizen_id' => '1234567890123',
            'status' => 'active',
        ]);

        Personnel::create([
            'employment_type_id' => $employmentType->id,
            'staff_code' => 'STAFF-002',
            'prefix' => 'นาง',
            'first_name_th' => 'สมหญิง',
            'last_name_th' => 'ใจดี',
            'citizen_id' => '1234567890123',
            'status' => 'active',
        ]);
    }

    public function test_citizen_id_encrypted_and_hash_are_hidden(): void
    {
        $employmentType = EmploymentType::factory()->create();
        $personnel = Personnel::create([
            'employment_type_id' => $employmentType->id,
            'staff_code' => 'STAFF-001',
            'prefix' => 'นาย',
            'first_name_th' => 'สมชาย',
            'last_name_th' => 'ใจดี',
            'citizen_id' => '1234567890123',
            'status' => 'active',
        ]);

        $array = $personnel->toArray();

        $this->assertArrayNotHasKey('citizen_id_encrypted', $array);
        $this->assertArrayNotHasKey('citizen_id_hash', $array);
    }

    public function test_soft_delete_works(): void
    {
        $employmentType = EmploymentType::factory()->create();
        $personnel = Personnel::create([
            'employment_type_id' => $employmentType->id,
            'staff_code' => 'STAFF-001',
            'prefix' => 'นาย',
            'first_name_th' => 'สมชาย',
            'last_name_th' => 'ใจดี',
            'status' => 'active',
        ]);

        $personnel->delete();

        $this->assertSoftDeleted($personnel);
        $this->assertEquals(0, Personnel::count());
        $this->assertEquals(1, Personnel::withTrashed()->count());
    }

    public function test_end_date_cannot_be_before_start_date(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('End date must not be before start date.');

        $employmentType = EmploymentType::factory()->create();
        $personnel = Personnel::factory()->create(['employment_type_id' => $employmentType->id]);
        $unit = OrganizationalUnit::factory()->create();

        PersonnelUnitAssignment::create([
            'personnel_id' => $personnel->id,
            'organizational_unit_id' => $unit->id,
            'is_primary' => false,
            'start_date' => now(),
            'end_date' => now()->subDay(),
        ]);
    }
}
