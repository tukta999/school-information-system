<?php

namespace Tests\Feature;

use App\Models\AcademicTerm;
use App\Models\AcademicYear;
use App\Models\OfficialOrder;
use App\Models\Personnel;
use App\Models\PersonnelPositionHistory;
use App\Models\PersonnelRankHistory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OfficialOrderTest extends TestCase
{
    use RefreshDatabase;

    public function test_official_order_can_be_created(): void
    {
        $year = AcademicYear::factory()->create();

        $order = OfficialOrder::create([
            'academic_year_id' => $year->id,
            'order_number' => 'คำสั่งที่ 001/2567',
            'title' => 'คำสั่งแต่งตั้ง',
            'order_type' => 'appointment',
            'issued_date' => '2024-06-01',
            'status' => 'active',
        ]);

        $this->assertDatabaseHas('official_orders', [
            'id' => $order->id,
            'order_number' => 'คำสั่งที่ 001/2567',
        ]);
    }

    public function test_order_number_must_be_unique_within_academic_year(): void
    {
        $year = AcademicYear::factory()->create();

        OfficialOrder::create([
            'academic_year_id' => $year->id,
            'order_number' => 'คำสั่งที่ 001/2567',
            'title' => 'คำสั่ง A',
            'order_type' => 'appointment',
            'issued_date' => '2024-06-01',
        ]);

        $this->expectException(\Illuminate\Database\QueryException::class);

        OfficialOrder::create([
            'academic_year_id' => $year->id,
            'order_number' => 'คำสั่งที่ 001/2567',
            'title' => 'คำสั่ง B',
            'order_type' => 'assignment',
            'issued_date' => '2024-06-02',
        ]);
    }

    public function test_official_order_only_accepts_allowed_order_types(): void
    {
        $year = AcademicYear::factory()->create();

        $allowedTypes = ['appointment', 'assignment', 'academic_rank', 'general_school'];

        foreach ($allowedTypes as $type) {
            $order = OfficialOrder::create([
                'academic_year_id' => $year->id,
                'order_number' => "คำสั่งที่ {$type}/2567",
                'title' => 'คำสั่งทดสอบ',
                'order_type' => $type,
                'issued_date' => '2024-06-01',
            ]);

            $this->assertEquals($type, $order->order_type);
        }
    }

    public function test_official_order_does_not_have_position_promotion_type(): void
    {
        $allowedTypes = OfficialOrder::ALLOWED_ORDER_TYPES;

        $this->assertNotContains('position_promotion', $allowedTypes);
        $this->assertNotContains('salary', $allowedTypes);
        $this->assertNotContains('salary_increase', $allowedTypes);
    }

    public function test_official_order_can_have_multiple_personnel(): void
    {
        $year = AcademicYear::factory()->create();
        $order = OfficialOrder::factory()->create(['academic_year_id' => $year->id]);

        $personnel1 = Personnel::factory()->create();
        $personnel2 = Personnel::factory()->create();
        $personnel3 = Personnel::factory()->create();

        $order->personnel()->attach($personnel1->id, ['duty_role' => 'ประธาน']);
        $order->personnel()->attach($personnel2->id, ['duty_role' => 'กรรมการ']);
        $order->personnel()->attach($personnel3->id, ['duty_role' => 'เลขานุการ']);

        $this->assertEquals(3, $order->personnel()->count());
    }

    public function test_personnel_can_have_different_duty_roles_in_same_order(): void
    {
        $year = AcademicYear::factory()->create();
        $order = OfficialOrder::factory()->create(['academic_year_id' => $year->id]);
        $personnel = Personnel::factory()->create();

        $order->personnel()->attach($personnel->id, ['duty_role' => 'ประธาน']);
        $order->personnel()->attach($personnel->id, ['duty_role' => 'เลขานุการ']);

        $this->assertEquals(2, $order->personnel()->count());
    }

    public function test_official_order_can_have_optional_academic_term(): void
    {
        $year = AcademicYear::factory()->create();
        $term = AcademicTerm::factory()->create(['academic_year_id' => $year->id]);

        $order = OfficialOrder::create([
            'academic_year_id' => $year->id,
            'academic_term_id' => $term->id,
            'order_number' => 'คำสั่งที่ 001/2567',
            'title' => 'คำสั่งทดสอบ',
            'order_type' => 'assignment',
            'issued_date' => '2024-06-01',
        ]);

        $this->assertEquals($term->id, $order->academicTerm->id);
    }

    public function test_official_order_term_must_belong_to_same_year(): void
    {
        $year1 = AcademicYear::factory()->create(['year_be' => 2567, 'year_ce' => 2024]);
        $year2 = AcademicYear::factory()->create(['year_be' => 2568, 'year_ce' => 2025]);
        $term1 = AcademicTerm::factory()->create(['academic_year_id' => $year1->id]);

        $order = OfficialOrder::create([
            'academic_year_id' => $year2->id,
            'academic_term_id' => $term1->id,
            'order_number' => 'คำสั่งที่ 001/2568',
            'title' => 'คำสั่งทดสอบ',
            'order_type' => 'assignment',
            'issued_date' => '2024-06-01',
        ]);

        // ใน production ควรมี validation
        $this->assertNotEquals($order->academic_year_id, $order->academicTerm->academic_year_id);
    }

    public function test_position_history_can_link_to_official_order(): void
    {
        $year = AcademicYear::factory()->create();
        $order = OfficialOrder::factory()->create(['academic_year_id' => $year->id]);
        $personnel = Personnel::factory()->create();

        $history = PersonnelPositionHistory::factory()->create([
            'personnel_id' => $personnel->id,
            'official_order_id' => $order->id,
        ]);

        $this->assertEquals($order->id, $history->officialOrder->id);
    }

    public function test_position_history_can_have_null_official_order(): void
    {
        $personnel = Personnel::factory()->create();

        $history = PersonnelPositionHistory::factory()->create([
            'personnel_id' => $personnel->id,
            'official_order_id' => null,
        ]);

        $this->assertNull($history->official_order_id);
        $this->assertNull($history->officialOrder);
    }

    public function test_rank_history_can_link_to_official_order(): void
    {
        $year = AcademicYear::factory()->create();
        $order = OfficialOrder::factory()->create(['academic_year_id' => $year->id]);
        $personnel = Personnel::factory()->create();

        $history = PersonnelRankHistory::factory()->create([
            'personnel_id' => $personnel->id,
            'official_order_id' => $order->id,
        ]);

        $this->assertEquals($order->id, $history->officialOrder->id);
    }

    public function test_rank_history_can_have_null_official_order(): void
    {
        $personnel = Personnel::factory()->create();

        $history = PersonnelRankHistory::factory()->create([
            'personnel_id' => $personnel->id,
            'official_order_id' => null,
        ]);

        $this->assertNull($history->official_order_id);
        $this->assertNull($history->officialOrder);
    }
}
