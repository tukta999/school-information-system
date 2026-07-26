<?php

namespace Tests\Feature\Awards;

use App\Models\AcademicYear;
use App\Models\Award;
use App\Models\ClassGroup;
use App\Models\OrganizationalUnit;
use App\Models\Personnel;
use App\Models\Student;
use App\Models\StudentEnrollment;
use App\Models\User;
use App\Services\AwardService;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class StudentAwardSearchTest extends TestCase
{
    use RefreshDatabase;

    private User $staff;

    private AcademicYear $year;

    private AcademicYear $otherYear;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolePermissionSeeder::class);

        $this->staff = $this->staffUser();
        $this->year = AcademicYear::factory()->create(['year_be' => 2567]);
        $this->otherYear = AcademicYear::factory()->create(['year_be' => 2566]);
    }

    // -----------------------------------------------------------------------
    // Helpers
    // -----------------------------------------------------------------------

    private function staffUser(): User
    {
        $user = User::factory()->create();
        $user->assignRole('staff');

        return $user;
    }

    private function enrollment(AcademicYear $year): StudentEnrollment
    {
        $class = ClassGroup::factory()->create(['academic_year_id' => $year->id]);

        return StudentEnrollment::factory()->withClassGroupInYear($class)->create();
    }

    private function createAward(array $attrs = [], ?AcademicYear $year = null): Award
    {
        $year ??= $this->year;
        $enrollment = $this->enrollment($year);

        $base = [
            'academic_year_id' => $year->id,
            'title' => 'รางวัลทดสอบ',
            'award_level' => 'school',
            'award_date' => now()->toDateString(),
        ];

        return app(AwardService::class)->createStudentAward(
            $this->staff,
            array_merge($base, $attrs),
            [$enrollment->id],
        );
    }

    private function indexRoute(array $params = []): string
    {
        return route('awards.students.index', array_merge(
            ['academic_year_id' => $this->year->id],
            $params,
        ));
    }

    // -----------------------------------------------------------------------
    // 1. ค้นหาด้วยปีการศึกษา — คืนเฉพาะข้อมูลของปีที่เลือก
    // -----------------------------------------------------------------------
    public function test_filter_by_academic_year_returns_only_that_year(): void
    {
        $this->createAward(['title' => 'รางวัลปีใหม่'], $this->year);
        $this->createAward(['title' => 'รางวัลปีเก่า'], $this->otherYear);

        $this->actingAs($this->staff)
            ->getJson($this->indexRoute())
            ->assertOk()
            ->assertJsonPath('pagination.total', 1);
    }

    public function test_all_academic_years_returns_records_from_each_valid_year(): void
    {
        $this->createAward(['title' => 'รางวัลปีใหม่'], $this->year);
        $this->createAward(['title' => 'รางวัลปีเก่า'], $this->otherYear);

        $this->actingAs($this->staff)
            ->getJson(route('awards.students.index', ['academic_year_id' => 'all']))
            ->assertOk()
            ->assertJsonPath('pagination.total', 2);
    }

    // -----------------------------------------------------------------------
    // 2. ค้นหาด้วยชื่อการแข่งขัน (competition_name)
    // -----------------------------------------------------------------------
    public function test_search_by_competition_name(): void
    {
        $this->createAward(['competition_name' => 'การแข่งขันคณิตศาสตร์โอลิมปิก']);
        $this->createAward(['competition_name' => 'วาดภาพระบายสี']);

        $this->actingAs($this->staff)
            ->getJson($this->indexRoute(['q' => 'คณิตศาสตร์']))
            ->assertOk()
            ->assertJsonPath('pagination.total', 1);
    }

    // -----------------------------------------------------------------------
    // 3. ค้นหาด้วยชื่อรางวัล (title)
    // -----------------------------------------------------------------------
    public function test_search_by_award_title(): void
    {
        $this->createAward(['title' => 'รางวัลเหรียญทอง']);
        $this->createAward(['title' => 'รางวัลชมเชย']);

        $this->actingAs($this->staff)
            ->getJson($this->indexRoute(['q' => 'เหรียญทอง']))
            ->assertOk()
            ->assertJsonPath('pagination.total', 1);
    }

    // -----------------------------------------------------------------------
    // 4. ค้นหาด้วยชื่อนักเรียน (first_name หรือ last_name)
    // -----------------------------------------------------------------------
    public function test_search_by_student_name(): void
    {
        // สร้างนักเรียนสองคนที่มีชื่อต่างกัน
        $classA = ClassGroup::factory()->create(['academic_year_id' => $this->year->id]);
        $classB = ClassGroup::factory()->create(['academic_year_id' => $this->year->id]);

        $enrollA = StudentEnrollment::factory()
            ->withClassGroupInYear($classA)
            ->create(['first_name_snapshot' => 'สมชาย', 'last_name_snapshot' => 'ใจดี']);

        $enrollB = StudentEnrollment::factory()
            ->withClassGroupInYear($classB)
            ->create(['first_name_snapshot' => 'สมหญิง', 'last_name_snapshot' => 'รักเรียน']);

        app(AwardService::class)->createStudentAward(
            $this->staff,
            ['academic_year_id' => $this->year->id, 'title' => 'รางวัล A', 'award_level' => 'school', 'award_date' => now()->toDateString()],
            [$enrollA->id],
        );

        app(AwardService::class)->createStudentAward(
            $this->staff,
            ['academic_year_id' => $this->year->id, 'title' => 'รางวัล B', 'award_level' => 'school', 'award_date' => now()->toDateString()],
            [$enrollB->id],
        );

        $this->actingAs($this->staff)
            ->getJson($this->indexRoute(['q' => 'สมชาย']))
            ->assertOk()
            ->assertJsonPath('pagination.total', 1);
    }

    // -----------------------------------------------------------------------
    // 5. ค้นหาด้วยรหัสนักเรียน
    // -----------------------------------------------------------------------
    public function test_search_by_student_code(): void
    {
        // สร้าง Student ที่มี student_code ที่ต้องการ แล้ว enroll เข้าปีนี้
        $targetStudent = Student::factory()->create(['student_code' => 'STD66001']);
        $class = ClassGroup::factory()->create(['academic_year_id' => $this->year->id]);
        $enrollment = StudentEnrollment::factory()
            ->withClassGroupInYear($class)
            ->create([
                'student_id' => $targetStudent->id,
                'prefix_snapshot' => $targetStudent->prefix,
                'first_name_snapshot' => $targetStudent->first_name,
                'last_name_snapshot' => $targetStudent->last_name,
            ]);

        app(AwardService::class)->createStudentAward(
            $this->staff,
            ['academic_year_id' => $this->year->id, 'title' => 'รางวัลรหัส', 'award_level' => 'school', 'award_date' => now()->toDateString()],
            [$enrollment->id],
        );
        // รางวัลอื่นที่ไม่มีนักเรียนรหัสนี้
        $this->createAward(['title' => 'รางวัลอื่น']);

        $this->actingAs($this->staff)
            ->getJson($this->indexRoute(['q' => 'STD66001']))
            ->assertOk()
            ->assertJsonPath('pagination.total', 1);
    }

    // -----------------------------------------------------------------------
    // 6. ค้นหาด้วยชื่อครู (first_name_th / last_name_th)
    // -----------------------------------------------------------------------
    public function test_search_by_teacher_name(): void
    {
        $personnel = Personnel::factory()->create([
            'first_name_th' => 'วรรณา',
            'last_name_th' => 'สอนดี',
        ]);

        $award = $this->createAward(['title' => 'รางวัลมีครู']);
        // attach personnel to award
        $award->personnel()->attach($personnel->id, ['duty_role' => 'ครูผู้ฝึกสอน', 'prefix' => 'นาง', 'first_name' => 'วรรณา', 'last_name' => 'สอนดี']);

        $this->createAward(['title' => 'รางวัลไม่มีครู']);

        $this->actingAs($this->staff)
            ->getJson($this->indexRoute(['q' => 'วรรณา']))
            ->assertOk()
            ->assertJsonPath('pagination.total', 1);
    }

    // -----------------------------------------------------------------------
    // 7. ค้นหาด้วย organizational_unit_id (กลุ่มสาระ/งาน)
    // -----------------------------------------------------------------------
    public function test_filter_by_organizational_unit_id(): void
    {
        $unit = OrganizationalUnit::factory()->create(['name_th' => 'กลุ่มสาระคณิตศาสตร์', 'is_active' => true]);
        $other = OrganizationalUnit::factory()->create(['name_th' => 'กลุ่มสาระภาษาไทย',   'is_active' => true]);

        $this->createAward(['organizational_unit_id' => $unit->id]);
        $this->createAward(['organizational_unit_id' => $other->id]);
        $this->createAward(); // ไม่มีกลุ่ม

        $this->actingAs($this->staff)
            ->getJson($this->indexRoute(['organizational_unit_id' => $unit->id]))
            ->assertOk()
            ->assertJsonPath('pagination.total', 1);
    }

    // -----------------------------------------------------------------------
    // 8. ใช้หลายตัวกรองพร้อมกัน (ปี + q + award_level)
    // -----------------------------------------------------------------------
    public function test_combined_filters_narrow_results(): void
    {
        // ตรงกันทั้งสามเงื่อนไข
        $this->createAward(['title' => 'วาดภาพชนะเลิศ', 'competition_name' => 'วาดภาพ', 'award_level' => 'national']);
        // ตรงแค่ q ไม่ตรง level
        $this->createAward(['competition_name' => 'วาดภาพ', 'award_level' => 'school']);
        // ตรงแค่ level ไม่ตรง q
        $this->createAward(['title' => 'รางวัลอื่น', 'award_level' => 'national']);

        $this->actingAs($this->staff)
            ->getJson($this->indexRoute(['q' => 'วาดภาพ', 'award_level' => 'national']))
            ->assertOk()
            ->assertJsonPath('pagination.total', 1);
    }

    public function test_network_award_level_filter_is_rejected(): void
    {
        $this->actingAs($this->staff)
            ->getJson($this->indexRoute(['award_level' => 'network']))
            ->assertUnprocessable()
            ->assertJsonValidationErrors('award_level');
    }

    public function test_date_query_parameters_do_not_filter_results(): void
    {
        $this->createAward(['title' => 'รางวัลเก่า', 'award_date' => '2024-01-15']);
        $this->createAward(['title' => 'รางวัลใหม่', 'award_date' => '2025-01-15']);

        $this->actingAs($this->staff)
            ->getJson($this->indexRoute([
                'date_from' => '2025-01-01',
                'date_to' => '2025-12-31',
            ]))
            ->assertOk()
            ->assertJsonPath('pagination.total', 2);
    }

    // -----------------------------------------------------------------------
    // 9. OR query ต้องไม่ทำให้ข้อมูลหลุดออกจากปีที่เลือก
    // -----------------------------------------------------------------------
    public function test_search_q_does_not_leak_records_from_other_year(): void
    {
        // สร้างรางวัลชื่อเดียวกันทั้งสองปี
        $this->createAward(['competition_name' => 'วิทยาศาสตร์เด่น'], $this->year);
        $this->createAward(['competition_name' => 'วิทยาศาสตร์เด่น'], $this->otherYear);

        // ค้นหาโดยระบุปี 2567 เท่านั้น — ต้องได้ 1 รายการ
        $this->actingAs($this->staff)
            ->getJson($this->indexRoute(['q' => 'วิทยาศาสตร์เด่น']))
            ->assertOk()
            ->assertJsonPath('pagination.total', 1);
    }

    // -----------------------------------------------------------------------
    // 10. Pagination คง query string ไปด้วย
    // -----------------------------------------------------------------------
    public function test_pagination_preserves_query_string(): void
    {
        // สร้าง 11 รายการ แล้วขอ per_page=10 — ต้องได้ last_page=2
        for ($i = 1; $i <= 11; $i++) {
            $this->createAward(['title' => "รางวัล {$i}", 'competition_name' => 'ทดสอบ']);
        }

        $response = $this->actingAs($this->staff)
            ->getJson($this->indexRoute(['q' => 'ทดสอบ', 'per_page' => 10]))
            ->assertOk();

        $pagination = $response->json('pagination');
        $this->assertEquals(11, $pagination['total']);
        $this->assertEquals(10, $pagination['per_page']);
        $this->assertEquals(2, $pagination['last_page']);
    }

    // -----------------------------------------------------------------------
    // 11. per_page รับเฉพาะ 10, 20, 50 — ค่าอื่น fallback เป็น 20
    // -----------------------------------------------------------------------
    public function test_invalid_per_page_falls_back_to_20(): void
    {
        $this->createAward();

        $this->actingAs($this->staff)
            ->getJson($this->indexRoute(['per_page' => 999]))
            ->assertOk()
            ->assertJsonPath('pagination.per_page', 20);
    }

    public function test_valid_per_page_10_is_accepted(): void
    {
        $this->createAward();

        $this->actingAs($this->staff)
            ->getJson($this->indexRoute(['per_page' => 10]))
            ->assertOk()
            ->assertJsonPath('pagination.per_page', 10);
    }

    public function test_valid_per_page_50_is_accepted(): void
    {
        $this->createAward();

        $this->actingAs($this->staff)
            ->getJson($this->indexRoute(['per_page' => 50]))
            ->assertOk()
            ->assertJsonPath('pagination.per_page', 50);
    }

    // -----------------------------------------------------------------------
    // 12. JSON endpoint ส่ง html + pagination ถูกต้อง
    // -----------------------------------------------------------------------
    public function test_json_endpoint_returns_html_and_pagination_meta(): void
    {
        $this->createAward(['title' => 'รางวัล JSON']);

        $response = $this->actingAs($this->staff)
            ->getJson($this->indexRoute())
            ->assertOk()
            ->assertJsonStructure([
                'html',
                'pagination' => ['total', 'per_page', 'current_page', 'last_page', 'from', 'to'],
            ]);

        $this->assertStringContainsString('รางวัล JSON', $response->json('html'));
        $this->assertEquals(1, $response->json('pagination.total'));
    }

    public function test_index_has_all_years_option_without_date_filters(): void
    {
        $this->actingAs($this->staff)
            ->get($this->indexRoute())
            ->assertOk()
            ->assertSee('value="all"', false)
            ->assertDontSee('name="date_from"', false)
            ->assertDontSee('name="date_to"', false);
    }

    public function test_owner_sees_view_and_edit_actions_in_result_list(): void
    {
        $award = $this->createAward(['title' => 'รางวัลพร้อมปุ่ม']);

        $response = $this->actingAs($this->staff)
            ->getJson($this->indexRoute())
            ->assertOk();

        $html = $response->json('html');
        $this->assertStringContainsString(route('awards.students.show', $award), $html);
        $this->assertStringContainsString(route('awards.students.edit', $award), $html);
        $this->assertStringNotContainsString('ไฟล์แนบ', $html);
    }

    // -----------------------------------------------------------------------
    // 13. ผู้ที่ไม่ใช่เจ้าของและไม่มี manage-all ต้องไม่เห็นปุ่มแก้ไข
    // -----------------------------------------------------------------------
    public function test_non_owner_does_not_see_edit_button_in_json_html(): void
    {
        // owner สร้างรางวัล
        $owner = $this->staffUser();
        $class = ClassGroup::factory()->create(['academic_year_id' => $this->year->id]);
        $enrollment = StudentEnrollment::factory()->withClassGroupInYear($class)->create();

        app(AwardService::class)->createStudentAward(
            $owner,
            ['academic_year_id' => $this->year->id, 'title' => 'รางวัลของ owner', 'award_level' => 'school', 'award_date' => now()->toDateString()],
            [$enrollment->id],
        );

        // อีกคนที่ไม่ใช่เจ้าของดูรายการ
        $other = $this->staffUser();

        $response = $this->actingAs($other)
            ->getJson($this->indexRoute())
            ->assertOk();

        // html ไม่ควรมีลิงก์ edit
        $html = $response->json('html');
        $this->assertStringNotContainsString(route('awards.students.edit', Award::first()), $html);
    }

    // -----------------------------------------------------------------------
    // 14. ไม่พบข้อมูลแสดง empty state
    // -----------------------------------------------------------------------
    public function test_no_results_shows_empty_state_in_html(): void
    {
        $response = $this->actingAs($this->staff)
            ->getJson($this->indexRoute(['q' => 'ไม่มีอยู่จริงเลย']))
            ->assertOk()
            ->assertJsonPath('pagination.total', 0);

        $this->assertStringContainsString('ไม่พบข้อมูลรางวัลที่ตรงกับเงื่อนไข', $response->json('html'));
    }

    // -----------------------------------------------------------------------
    // 15. ไม่มี N+1 query ที่เห็นได้ชัด — query count ต้องไม่โตตามจำนวนรายการ
    // -----------------------------------------------------------------------
    public function test_no_obvious_n_plus_1_query(): void
    {
        // สร้าง 5 รายการ
        for ($i = 1; $i <= 5; $i++) {
            $this->createAward(['title' => "รางวัล {$i}"]);
        }

        DB::enableQueryLog();
        $this->actingAs($this->staff)->getJson($this->indexRoute())->assertOk();
        $queryCount5 = count(DB::getQueryLog());
        DB::disableQueryLog();

        // สร้างเพิ่มอีก 10 รายการ (รวม 15)
        for ($i = 6; $i <= 15; $i++) {
            $this->createAward(['title' => "รางวัล {$i}"]);
        }

        DB::enableQueryLog();
        $this->actingAs($this->staff)->getJson($this->indexRoute())->assertOk();
        $queryCount15 = count(DB::getQueryLog());
        DB::disableQueryLog();

        // Query count ต้องไม่โตเกิน 3 เท่า (ถ้า N+1 จริง ต้องโตตามขนาดข้อมูล)
        $this->assertLessThanOrEqual($queryCount5 * 3, $queryCount15,
            "Query count เพิ่มขึ้นมากเกินไป ({$queryCount5} → {$queryCount15}) อาจมี N+1 query");
    }
}
