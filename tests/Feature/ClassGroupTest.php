<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\ClassGroup;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ClassGroupTest extends TestCase
{
    use RefreshDatabase;

    public function test_class_code_101_for_grade_1_room_1(): void
    {
        $year = AcademicYear::factory()->create();

        $classGroup = ClassGroup::create([
            'academic_year_id' => $year->id,
            'grade_level' => 1,
            'room_number' => 1,
        ]);

        $this->assertEquals('101', $classGroup->class_code);
    }

    public function test_parse_class_code_accepts_canonical_and_display_formats(): void
    {
        $this->assertSame([
            'grade_level' => 1,
            'room_number' => 1,
            'class_code' => '101',
        ], ClassGroup::parseClassCode('101'));

        $this->assertSame([
            'grade_level' => 6,
            'room_number' => 10,
            'class_code' => '610',
        ], ClassGroup::parseClassCode('ม.610'));
    }

    public function test_parse_class_code_rejects_ambiguous_or_out_of_range_values(): void
    {
        foreach (['11', '100', '701', 'ม.1/1', 'ABC'] as $value) {
            $this->assertNull(ClassGroup::parseClassCode($value));
        }
    }

    public function test_class_code_205_for_grade_2_room_5(): void
    {
        $year = AcademicYear::factory()->create();

        $classGroup = ClassGroup::create([
            'academic_year_id' => $year->id,
            'grade_level' => 2,
            'room_number' => 5,
        ]);

        $this->assertEquals('205', $classGroup->class_code);
    }

    public function test_class_code_610_for_grade_6_room_10(): void
    {
        $year = AcademicYear::factory()->create();

        $classGroup = ClassGroup::create([
            'academic_year_id' => $year->id,
            'grade_level' => 6,
            'room_number' => 10,
        ]);

        $this->assertEquals('610', $classGroup->class_code);
    }

    public function test_class_code_is_always_computed_and_ignores_direct_input(): void
    {
        $year = AcademicYear::factory()->create();

        $classGroup = ClassGroup::create([
            'academic_year_id' => $year->id,
            'grade_level' => 3,
            'room_number' => 2,
            'class_code' => '999',
        ]);

        $this->assertEquals('302', $classGroup->class_code);
    }

    public function test_grade_level_below_range_is_rejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $year = AcademicYear::factory()->create();

        ClassGroup::create([
            'academic_year_id' => $year->id,
            'grade_level' => 0,
            'room_number' => 1,
        ]);
    }

    public function test_grade_level_above_range_is_rejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $year = AcademicYear::factory()->create();

        ClassGroup::create([
            'academic_year_id' => $year->id,
            'grade_level' => 7,
            'room_number' => 1,
        ]);
    }

    public function test_room_number_below_range_is_rejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $year = AcademicYear::factory()->create();

        ClassGroup::create([
            'academic_year_id' => $year->id,
            'grade_level' => 1,
            'room_number' => 0,
        ]);
    }

    public function test_room_number_above_range_is_rejected(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        $year = AcademicYear::factory()->create();

        ClassGroup::create([
            'academic_year_id' => $year->id,
            'grade_level' => 1,
            'room_number' => 100,
        ]);
    }

    public function test_display_name_format(): void
    {
        $year = AcademicYear::factory()->create();

        $classGroup = ClassGroup::create([
            'academic_year_id' => $year->id,
            'grade_level' => 2,
            'room_number' => 5,
        ]);

        $this->assertEquals('ม.205', $classGroup->displayName());
    }

    public function test_unique_grade_and_room_per_year(): void
    {
        $year = AcademicYear::factory()->create();

        ClassGroup::create([
            'academic_year_id' => $year->id,
            'grade_level' => 1,
            'room_number' => 1,
        ]);

        $this->expectException(QueryException::class);

        ClassGroup::create([
            'academic_year_id' => $year->id,
            'grade_level' => 1,
            'room_number' => 1,
        ]);
    }

    public function test_same_grade_and_room_allowed_in_different_years(): void
    {
        $year1 = AcademicYear::factory()->create(['year_be' => 2567]);
        $year2 = AcademicYear::factory()->create(['year_be' => 2568]);

        $classGroup1 = ClassGroup::create([
            'academic_year_id' => $year1->id,
            'grade_level' => 1,
            'room_number' => 1,
        ]);

        $classGroup2 = ClassGroup::create([
            'academic_year_id' => $year2->id,
            'grade_level' => 1,
            'room_number' => 1,
        ]);

        $this->assertEquals('101', $classGroup1->class_code);
        $this->assertEquals('101', $classGroup2->class_code);
        $this->assertNotEquals($classGroup1->academic_year_id, $classGroup2->academic_year_id);
    }

    public function test_class_group_belongs_to_academic_year(): void
    {
        $year = AcademicYear::factory()->create();
        $classGroup = ClassGroup::factory()->create(['academic_year_id' => $year->id]);

        $this->assertEquals($year->id, $classGroup->academicYear->id);
    }
}
