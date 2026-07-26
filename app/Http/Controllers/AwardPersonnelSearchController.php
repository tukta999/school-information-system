<?php

namespace App\Http\Controllers;

use App\Models\Personnel;
use App\Services\SchoolContextService;
use Illuminate\Http\Request;

class AwardPersonnelSearchController extends Controller
{
    public function __construct(
        private SchoolContextService $schoolContextService,
    ) {}

    public function search(Request $request)
    {
        abort_unless(
            $request->user()->can('awards.students.view') || $request->user()->can('awards.school.view'),
            403
        );

        $search = (string) $request->input('q', '');
        $school = $this->schoolContextService->getDefaultSchool();

        abort_unless($school, 409, 'กรุณากำหนดสถานศึกษาเริ่มต้นที่เปิดใช้งานก่อนค้นหาบุคลากร');

        $query = Personnel::query()
            ->where('school_id', $school->id)
            ->where('status', 'active')
            ->where('employment_status', Personnel::EMPLOYMENT_STATUS_NORMAL);

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('staff_code', 'like', "%{$search}%")
                    ->orWhere('first_name_th', 'like', "%{$search}%")
                    ->orWhere('last_name_th', 'like', "%{$search}%");
            });
        }

        $personnel = $query->orderBy('first_name_th')
            ->paginate(15)
            ->through(fn (Personnel $person) => [
                'id' => $person->id,
                'staff_code' => $person->staff_code,
                'prefix' => $person->prefix,
                'first_name' => $person->first_name_th,
                'last_name' => $person->last_name_th,
            ]);

        return response()->json($personnel);
    }
}
