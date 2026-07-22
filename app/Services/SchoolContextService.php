<?php

namespace App\Services;

use App\Models\School;
use Illuminate\Support\Facades\Cache;

/**
 * SchoolContextService
 *
 * จัดการ context ของสถานศึกษา:
 * - ดึงสถานศึกษา default
 * - ดึงชื่อสถานศึกษาสำหรับแสดงผล
 * - cache เพื่อลด query
 */
class SchoolContextService
{
    /**
     * ดึงสถานศึกษา default
     */
    public function getDefaultSchool(): ?School
    {
        return School::default()->active()->first();
    }

    /**
     * ชื่อสถานศึกษา default สำหรับแสดงผล
     * fallback ไปที่ config('school.name') ถ้าไม่มีข้อมูล
     */
    public function getDefaultSchoolName(): string
    {
        $school = $this->getDefaultSchool();

        return $school?->display_name ?? config('school.name', config('app.name', 'โรงเรียน'));
    }

    /**
     * Clear cache เมื่อมีการเปลี่ยนแปลง default school
     */
    public function clearCache(): void
    {
        Cache::forget('school.default');
    }

    /**
     * ดึงรายการสถานศึกษาที่ active ทั้งหมด
     */
    public function getActiveSchools()
    {
        return School::active()
            ->orderBy('is_default', 'desc')
            ->orderBy('name_th')
            ->get();
    }
}
