<?php

namespace Tests\Feature;

use App\Models\OrganizationalUnit;
use App\Models\Project;
use App\Models\School;
use App\Models\User;
use App\Services\OrganizationalUnitImportService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Tests\TestCase;

class OrganizationalUnitManagementTest extends TestCase
{
    use RefreshDatabase;

    private School $school;

    /** @var array<int, string> */
    private array $temporaryFiles = [];

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
        $this->school = School::query()->default()->active()->firstOrFail();
    }

    protected function tearDown(): void
    {
        foreach ($this->temporaryFiles as $path) {
            if (is_file($path)) {
                unlink($path);
            }
        }

        parent::tearDown();
    }

    public function test_only_super_admin_can_access_management_page(): void
    {
        $this->actingAs($this->userWithRole('admin'))
            ->get(route('settings.organizational-units.index'))
            ->assertForbidden();

        $this->actingAs($this->userWithRole('super_admin'))
            ->get(route('settings.organizational-units.index'))
            ->assertOk()
            ->assertSee('กลุ่มสาระ/งาน/ฝ่าย');
    }

    public function test_super_admin_can_create_a_flat_organizational_unit(): void
    {
        $this->actingAs($this->userWithRole('super_admin'))
            ->post(route('settings.organizational-units.store'), [
                'code' => ' div-01 ',
                'unit_type' => OrganizationalUnit::TYPE_ADMINISTRATION_GROUP,
                'name_th' => 'ฝ่ายบริหารวิชาการ',
                'sort_order' => 10,
                'is_active' => 1,
            ])
            ->assertRedirect(route('settings.organizational-units.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('organizational_units', [
            'school_id' => $this->school->id,
            'parent_id' => null,
            'code' => 'DIV-01',
            'unit_type' => OrganizationalUnit::TYPE_ADMINISTRATION_GROUP,
            'name_th' => 'ฝ่ายบริหารวิชาการ',
            'sort_order' => 10,
            'is_active' => true,
        ]);
    }

    public function test_invalid_type_is_rejected(): void
    {
        $this->actingAs($this->userWithRole('super_admin'))
            ->post(route('settings.organizational-units.store'), [
                'code' => 'OTHER-01',
                'unit_type' => 'department',
                'name_th' => 'ข้อมูลทดสอบ',
                'sort_order' => 0,
                'is_active' => 1,
            ])
            ->assertSessionHasErrors('unit_type');

        $this->assertDatabaseMissing('organizational_units', ['code' => 'OTHER-01']);
    }

    public function test_referenced_unit_locks_code_and_type_but_allows_other_edits(): void
    {
        $unit = OrganizationalUnit::factory()->create([
            'school_id' => $this->school->id,
            'code' => 'SUB-01',
            'unit_type' => OrganizationalUnit::TYPE_SUBJECT_GROUP,
            'name_th' => 'กลุ่มสาระภาษาไทย',
        ]);
        $project = Project::factory()->create();
        $project->organizationalUnits()->attach($unit, ['responsibility_role' => 'owner']);
        $superAdmin = $this->userWithRole('super_admin');

        $this->actingAs($superAdmin)
            ->from(route('settings.organizational-units.edit', $unit))
            ->put(route('settings.organizational-units.update', $unit), [
                'code' => 'SUB-02',
                'unit_type' => OrganizationalUnit::TYPE_WORK,
                'name_th' => 'กลุ่มสาระภาษาไทย',
                'sort_order' => 1,
                'is_active' => 1,
            ])
            ->assertRedirect(route('settings.organizational-units.edit', $unit))
            ->assertSessionHasErrors(['code', 'unit_type']);

        $this->actingAs($superAdmin)
            ->put(route('settings.organizational-units.update', $unit), [
                'code' => 'SUB-01',
                'unit_type' => OrganizationalUnit::TYPE_SUBJECT_GROUP,
                'name_th' => 'กลุ่มสาระการเรียนรู้ภาษาไทย',
                'sort_order' => 25,
                'is_active' => 0,
            ])
            ->assertRedirect(route('settings.organizational-units.index'));

        $unit->refresh();
        $this->assertSame('กลุ่มสาระการเรียนรู้ภาษาไทย', $unit->name_th);
        $this->assertSame(25, $unit->sort_order);
        $this->assertFalse($unit->is_active);
    }

    public function test_index_combines_reference_counts_and_toggle_changes_status(): void
    {
        $unit = OrganizationalUnit::factory()->create([
            'school_id' => $this->school->id,
            'is_active' => true,
        ]);
        $project = Project::factory()->create();
        $project->organizationalUnits()->attach($unit, ['responsibility_role' => 'owner']);
        $superAdmin = $this->userWithRole('super_admin');

        $this->actingAs($superAdmin)
            ->get(route('settings.organizational-units.index'))
            ->assertOk()
            ->assertViewHas('units', function ($units) use ($unit) {
                $listedUnit = $units->firstWhere('id', $unit->id);

                return $listedUnit && $listedUnit->reference_count === 1;
            });

        $this->actingAs($superAdmin)
            ->patch(route('settings.organizational-units.toggle-active', $unit))
            ->assertSessionHas('success');

        $this->assertFalse($unit->fresh()->is_active);
    }

    public function test_excel_template_has_expected_columns_and_example_sheet(): void
    {
        $response = $this->actingAs($this->userWithRole('super_admin'))
            ->get(route('settings.organizational-units.import.template'));

        $response->assertOk();
        $path = $this->temporaryPath('organizational-unit-template-');
        file_put_contents($path, $response->streamedContent());
        $workbook = IOFactory::load($path);

        try {
            $sheet = $workbook->getSheetByName('ข้อมูลหน่วยงาน');

            $this->assertNotNull($sheet);
            $this->assertSame(OrganizationalUnitImportService::HEADERS, $sheet->rangeToArray('A1:E1')[0]);
            $this->assertNotNull($workbook->getSheetByName('ตัวอย่าง'));
            $this->assertSame('"ฝ่าย,กลุ่มสาระ,งาน"', $sheet->getCell('B2')->getDataValidation()->getFormula1());
        } finally {
            $workbook->disconnectWorksheets();
        }
    }

    public function test_excel_import_previews_then_creates_and_updates_in_one_transaction(): void
    {
        $existing = OrganizationalUnit::factory()->create([
            'school_id' => $this->school->id,
            'code' => 'SUB-01',
            'unit_type' => OrganizationalUnit::TYPE_SUBJECT_GROUP,
            'name_th' => 'ชื่อเดิม',
            'sort_order' => 1,
        ]);
        $superAdmin = $this->userWithRole('super_admin');
        $file = $this->xlsxUpload([
            ['DIV-01', 'ฝ่าย', 'ฝ่ายบริหารทั่วไป', 10, 'เปิดใช้งาน'],
            ['SUB-01', 'กลุ่มสาระ', 'กลุ่มสาระการเรียนรู้ภาษาไทย', 20, 'เปิดใช้งาน'],
            ['WORK-01', 'งาน', 'งานทะเบียนนักเรียน', 30, 'ปิดใช้งาน'],
        ]);

        $uploadResponse = $this->actingAs($superAdmin)
            ->post(route('settings.organizational-units.import.upload'), ['file' => $file])
            ->assertRedirect();
        $previewUrl = $uploadResponse->headers->get('Location');
        $token = basename((string) parse_url($previewUrl, PHP_URL_PATH));

        $this->actingAs($superAdmin)
            ->get($previewUrl)
            ->assertOk()
            ->assertSee('เพิ่มใหม่')
            ->assertSee('อัปเดต');

        $this->actingAs($superAdmin)
            ->post(route('settings.organizational-units.import.confirm', $token))
            ->assertRedirect(route('settings.organizational-units.index'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('organizational_units', [
            'school_id' => $this->school->id,
            'parent_id' => null,
            'code' => 'DIV-01',
            'unit_type' => OrganizationalUnit::TYPE_ADMINISTRATION_GROUP,
            'is_active' => true,
        ]);
        $this->assertDatabaseHas('organizational_units', [
            'id' => $existing->id,
            'name_th' => 'กลุ่มสาระการเรียนรู้ภาษาไทย',
            'sort_order' => 20,
        ]);
        $this->assertDatabaseHas('organizational_units', [
            'code' => 'WORK-01',
            'is_active' => false,
        ]);
        $this->assertSame(3, OrganizationalUnit::count());
    }

    public function test_excel_import_blocks_duplicate_codes_before_confirm(): void
    {
        $superAdmin = $this->userWithRole('super_admin');
        $file = $this->xlsxUpload([
            ['DUP-01', 'ฝ่าย', 'ฝ่ายหนึ่ง', 1, 'เปิดใช้งาน'],
            ['dup-01', 'งาน', 'งานหนึ่ง', 2, 'เปิดใช้งาน'],
        ]);

        $uploadResponse = $this->actingAs($superAdmin)
            ->post(route('settings.organizational-units.import.upload'), ['file' => $file])
            ->assertRedirect();
        $previewUrl = $uploadResponse->headers->get('Location');

        $this->actingAs($superAdmin)
            ->get($previewUrl)
            ->assertOk()
            ->assertSee('รหัสซ้ำกันภายในไฟล์')
            ->assertSee('disabled', false);

        $this->assertSame(0, OrganizationalUnit::count());
    }

    private function userWithRole(string $role): User
    {
        $user = User::factory()->create();
        $user->assignRole($role);

        return $user;
    }

    private function xlsxUpload(array $rows): UploadedFile
    {
        $spreadsheet = new Spreadsheet;
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->fromArray([OrganizationalUnitImportService::HEADERS, ...$rows], null, 'A1');
        $path = $this->temporaryPath('organizational-unit-import-');
        (new Xlsx($spreadsheet))->save($path);
        $spreadsheet->disconnectWorksheets();

        return new UploadedFile(
            $path,
            'organizational-units.xlsx',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            null,
            true,
        );
    }

    private function temporaryPath(string $prefix): string
    {
        $path = tempnam(sys_get_temp_dir(), $prefix);
        $this->temporaryFiles[] = $path;

        return $path;
    }
}
