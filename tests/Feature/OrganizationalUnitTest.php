<?php

namespace Tests\Feature;

use App\Models\OrganizationalUnit;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrganizationalUnitTest extends TestCase
{
    use RefreshDatabase;

    public function test_unit_can_have_parent_and_children(): void
    {
        $parent = OrganizationalUnit::create([
            'code' => 'ADMIN',
            'name_th' => 'ฝ่ายบริหาร',
            'unit_type' => 'administration_group',
        ]);

        $child = OrganizationalUnit::create([
            'parent_id' => $parent->id,
            'code' => 'ADMIN-HR',
            'name_th' => 'งานบุคคล',
            'unit_type' => 'work',
        ]);

        $this->assertEquals($parent->id, $child->parent->id);
        $this->assertEquals(1, $parent->children->count());
        $this->assertEquals($child->id, $parent->children->first()->id);
    }

    public function test_unit_cannot_be_its_own_parent(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('A unit cannot be its own parent.');

        $unit = OrganizationalUnit::create([
            'code' => 'TEST',
            'name_th' => 'Test Unit',
            'unit_type' => 'work',
        ]);

        $unit->parent_id = $unit->id;
        $unit->save();
    }

    public function test_circular_reference_is_prevented(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $unitA = OrganizationalUnit::create([
            'code' => 'UNIT-A',
            'name_th' => 'Unit A',
            'unit_type' => 'administration_group',
        ]);

        $unitB = OrganizationalUnit::create([
            'parent_id' => $unitA->id,
            'code' => 'UNIT-B',
            'name_th' => 'Unit B',
            'unit_type' => 'work_group',
        ]);

        $unitC = OrganizationalUnit::create([
            'parent_id' => $unitB->id,
            'code' => 'UNIT-C',
            'name_th' => 'Unit C',
            'unit_type' => 'work',
        ]);

        $unitA->parent_id = $unitC->id;
        $unitA->save();
    }

    public function test_active_scope_works(): void
    {
        OrganizationalUnit::create([
            'code' => 'ACTIVE',
            'name_th' => 'Active Unit',
            'unit_type' => 'work',
            'is_active' => true,
        ]);

        OrganizationalUnit::create([
            'code' => 'INACTIVE',
            'name_th' => 'Inactive Unit',
            'unit_type' => 'work',
            'is_active' => false,
        ]);

        $this->assertEquals(1, OrganizationalUnit::active()->count());
    }
}
