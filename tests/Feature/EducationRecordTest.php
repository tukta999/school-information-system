<?php

namespace Tests\Feature;

use App\Models\DegreeLevel;
use App\Models\EducationRecord;
use App\Models\Major;
use App\Models\Personnel;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EducationRecordTest extends TestCase
{
    use RefreshDatabase;

    public function test_personnel_can_have_multiple_education_records(): void
    {
        $personnel = Personnel::factory()->create();
        $bachelor = DegreeLevel::factory()->create(['name_th' => 'ปริญญาตรี']);
        $master = DegreeLevel::factory()->create(['name_th' => 'ปริญญาโท']);

        EducationRecord::create([
            'personnel_id' => $personnel->id,
            'degree_level_id' => $bachelor->id,
            'qualification_name' => 'ครุศาสตรบัณฑิต',
            'institution_name' => 'มหาวิทยาลัยเชียงใหม่',
        ]);

        EducationRecord::create([
            'personnel_id' => $personnel->id,
            'degree_level_id' => $master->id,
            'qualification_name' => 'ครุศาสตรมหาบัณฑิต',
            'institution_name' => 'จุฬาลงกรณ์มหาวิทยาลัย',
        ]);

        $this->assertEquals(2, $personnel->educationRecords()->count());
    }

    public function test_education_record_can_have_one_primary_major(): void
    {
        $personnel = Personnel::factory()->create();
        $degree = DegreeLevel::factory()->create();
        $major = Major::factory()->create(['name_th' => 'คณิตศาสตร์']);

        $record = EducationRecord::create([
            'personnel_id' => $personnel->id,
            'degree_level_id' => $degree->id,
            'qualification_name' => 'ครุศาสตรบัณฑิต',
            'institution_name' => 'มหาวิทยาลัยเชียงใหม่',
        ]);

        $record->majors()->attach($major->id, ['major_type' => 'primary']);

        $primaryMajors = $record->primaryMajor;

        $this->assertEquals(1, $primaryMajors->count());
        $this->assertEquals($major->id, $primaryMajors->first()->id);
    }

    public function test_education_record_can_have_multiple_secondary_majors(): void
    {
        $personnel = Personnel::factory()->create();
        $degree = DegreeLevel::factory()->create();
        $major1 = Major::factory()->create(['name_th' => 'คณิตศาสตร์']);
        $major2 = Major::factory()->create(['name_th' => 'วิทยาศาสตร์']);
        $major3 = Major::factory()->create(['name_th' => 'ภาษาไทย']);

        $record = EducationRecord::create([
            'personnel_id' => $personnel->id,
            'degree_level_id' => $degree->id,
            'qualification_name' => 'ครุศาสตรบัณฑิต',
            'institution_name' => 'มหาวิทยาลัยเชียงใหม่',
        ]);

        $record->majors()->attach($major1->id, ['major_type' => 'primary']);
        $record->majors()->attach($major2->id, ['major_type' => 'secondary']);
        $record->majors()->attach($major3->id, ['major_type' => 'secondary']);

        $secondaryMajors = $record->secondaryMajors;

        $this->assertEquals(2, $secondaryMajors->count());
    }

    public function test_duplicate_major_in_same_record_is_prevented(): void
    {
        $this->expectException(\Illuminate\Database\UniqueConstraintViolationException::class);

        $personnel = Personnel::factory()->create();
        $degree = DegreeLevel::factory()->create();
        $major = Major::factory()->create(['name_th' => 'คณิตศาสตร์']);

        $record = EducationRecord::create([
            'personnel_id' => $personnel->id,
            'degree_level_id' => $degree->id,
            'qualification_name' => 'ครุศาสตรบัณฑิต',
            'institution_name' => 'มหาวิทยาลัยเชียงใหม่',
        ]);

        $record->majors()->attach($major->id, ['major_type' => 'primary']);
        $record->majors()->attach($major->id, ['major_type' => 'primary']);
    }

    public function test_education_record_supports_soft_delete(): void
    {
        $personnel = Personnel::factory()->create();
        $degree = DegreeLevel::factory()->create();

        $record = EducationRecord::create([
            'personnel_id' => $personnel->id,
            'degree_level_id' => $degree->id,
            'qualification_name' => 'ครุศาสตรบัณฑิต',
            'institution_name' => 'มหาวิทยาลัยเชียงใหม่',
        ]);

        $record->delete();

        $this->assertSoftDeleted($record);
        $this->assertEquals(0, EducationRecord::count());
        $this->assertEquals(1, EducationRecord::withTrashed()->count());
    }

    public function test_education_record_majors_cascade_on_delete(): void
    {
        $personnel = Personnel::factory()->create();
        $degree = DegreeLevel::factory()->create();
        $major = Major::factory()->create();

        $record = EducationRecord::create([
            'personnel_id' => $personnel->id,
            'degree_level_id' => $degree->id,
            'qualification_name' => 'ครุศาสตรบัณฑิต',
            'institution_name' => 'มหาวิทยาลัยเชียงใหม่',
        ]);

        $record->majors()->attach($major->id, ['major_type' => 'primary']);

        $this->assertEquals(1, $record->majors()->count());

        $record->forceDelete();

        $this->assertEquals(0, \DB::table('education_record_majors')->where('education_record_id', $record->id)->count());
    }

    public function test_education_record_can_have_country_field(): void
    {
        $personnel = Personnel::factory()->create();
        $degree = DegreeLevel::factory()->create();

        $record = EducationRecord::create([
            'personnel_id' => $personnel->id,
            'degree_level_id' => $degree->id,
            'qualification_name' => 'Master of Education',
            'institution_name' => 'University of Oxford',
            'country' => 'United Kingdom',
        ]);

        $this->assertEquals('United Kingdom', $record->country);
    }

    public function test_same_major_can_be_used_in_different_records(): void
    {
        $personnel = Personnel::factory()->create();
        $bachelor = DegreeLevel::factory()->create(['name_th' => 'ปริญญาตรี']);
        $master = DegreeLevel::factory()->create(['name_th' => 'ปริญญาโท']);
        $major = Major::factory()->create(['name_th' => 'คณิตศาสตร์']);

        $record1 = EducationRecord::create([
            'personnel_id' => $personnel->id,
            'degree_level_id' => $bachelor->id,
            'qualification_name' => 'ครุศาสตรบัณฑิต',
            'institution_name' => 'มหาวิทยาลัยเชียงใหม่',
        ]);

        $record2 = EducationRecord::create([
            'personnel_id' => $personnel->id,
            'degree_level_id' => $master->id,
            'qualification_name' => 'ครุศาสตรมหาบัณฑิต',
            'institution_name' => 'จุฬาลงกรณ์มหาวิทยาลัย',
        ]);

        $record1->majors()->attach($major->id, ['major_type' => 'primary']);
        $record2->majors()->attach($major->id, ['major_type' => 'primary']);

        $this->assertEquals(1, $record1->majors()->count());
        $this->assertEquals(1, $record2->majors()->count());
    }
}
