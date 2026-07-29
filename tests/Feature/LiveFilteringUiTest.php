<?php

namespace Tests\Feature;

use App\Models\AcademicYear;
use App\Models\School;
use App\Models\User;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LiveFilteringUiTest extends TestCase
{
    use RefreshDatabase;

    private User $superAdmin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(RolePermissionSeeder::class);
        $this->superAdmin = User::factory()->create();
        $this->superAdmin->assignRole('super_admin');
    }

    public function test_index_pages_expose_shared_live_filter_hooks(): void
    {
        $year = AcademicYear::factory()->valid()->open()->create();
        $pages = [
            [route('students.index', ['academic_year_id' => $year->id]), 'studentResults'],
            [route('settings.users.index'), 'userResults'],
            [route('settings.positions.index'), 'positionResults'],
            [route('settings.academic-ranks.index'), 'academicRankResults'],
            [route('settings.organizational-units.index'), 'organizationalUnitResults'],
            [route('students.import-history.index'), 'studentImportHistoryResults'],
            [route('settings.schools.index'), 'schoolResults'],
        ];

        foreach ($pages as [$url, $resultsId]) {
            $this->actingAs($this->superAdmin)
                ->get($url)
                ->assertOk()
                ->assertSee('data-live-filter', false)
                ->assertSee('data-live-filter-form', false)
                ->assertSee('data-live-filter-results="'.$resultsId.'"', false)
                ->assertSee('id="'.$resultsId.'"', false)
                ->assertSee('data-result-count=', false)
                ->assertSee('data-live-filter-status', false);
        }
    }

    public function test_school_index_filters_by_search_and_status(): void
    {
        $activeSchool = School::factory()->create([
            'school_code' => 'LIVE-SEARCH-001',
            'name_th' => 'โรงเรียนค้นหาทันที',
            'affiliation' => 'เขตพื้นที่นวัตกรรมดิจิทัล',
            'is_active' => true,
        ]);
        School::factory()->inactive()->create([
            'school_code' => 'LIVE-SEARCH-002',
            'name_th' => 'โรงเรียนปิดใช้งาน',
        ]);

        $this->actingAs($this->superAdmin)
            ->get(route('settings.schools.index', [
                'q' => 'LIVE-SEARCH-001',
                'status' => 'active',
            ]))
            ->assertOk()
            ->assertViewHas('search', 'LIVE-SEARCH-001')
            ->assertViewHas('status', 'active')
            ->assertViewHas('schools', fn ($schools) => $schools->total() === 1
                && $schools->first()->is($activeSchool))
            ->assertSee($activeSchool->name_th);

        $this->actingAs($this->superAdmin)
            ->get(route('settings.schools.index', [
                'q' => 'LIVE-SEARCH',
                'status' => 'inactive',
            ]))
            ->assertOk()
            ->assertViewHas('schools', fn ($schools) => $schools->total() === 1
                && $schools->first()->school_code === 'LIVE-SEARCH-002');
    }

    public function test_paginated_results_use_compact_application_navigation(): void
    {
        User::factory()->count(25)->create();

        $this->actingAs($this->superAdmin)
            ->get(route('settings.users.index'))
            ->assertOk()
            ->assertSee('sis-pagination', false)
            ->assertSee('sis-pagination-meta', false)
            ->assertSee('sis-pagination-pages', false)
            ->assertSee('aria-label="หน้าถัดไป"', false)
            ->assertSee('หน้า <strong>1</strong> / 2', false);
    }

    public function test_student_index_keeps_sorting_and_export_links_in_sync(): void
    {
        $year = AcademicYear::factory()->valid()->open()->create();

        $this->actingAs($this->superAdmin)
            ->get(route('students.index', ['academic_year_id' => $year->id]))
            ->assertOk()
            ->assertSee('data-live-filter-link', false)
            ->assertSee('data-live-filter-sync-url', false)
            ->assertSee('data-live-filter-default="'.$year->id.'"', false);
    }
}
