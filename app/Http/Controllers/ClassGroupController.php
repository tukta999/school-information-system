<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreClassGroupRequest;
use App\Models\AcademicYear;
use App\Models\ClassGroup;
use App\Services\AcademicCalendarService;
use Illuminate\Http\Request;

class ClassGroupController extends Controller
{
    public function __construct(
        private AcademicCalendarService $academicCalendarService,
    ) {}

    public function index(Request $request)
    {
        $request->validate([
            'academic_year_id' => ['required', 'integer', 'exists:academic_years,id'],
        ]);

        $classGroups = ClassGroup::forYear((int) $request->input('academic_year_id'))
            ->orderBy('grade_level')
            ->orderBy('room_number')
            ->get()
            ->map(fn (ClassGroup $classGroup) => $this->toArray($classGroup));

        return response()->json(['data' => $classGroups]);
    }

    public function store(StoreClassGroupRequest $request)
    {
        $year = AcademicYear::findOrFail($request->input('academic_year_id'));

        abort_unless(
            $this->academicCalendarService->canEnterHistoricalData($request->user(), $year->id, null, 'students'),
            403,
            'ไม่สามารถสร้างห้องเรียนในปีการศึกษานี้ได้ในขณะนี้'
        );

        $classGroup = ClassGroup::create([
            'academic_year_id' => $year->id,
            'grade_level' => $request->input('grade_level'),
            'room_number' => $request->input('room_number'),
            'is_active' => true,
        ]);

        return response()->json(['data' => $this->toArray($classGroup)], 201);
    }

    private function toArray(ClassGroup $classGroup): array
    {
        return [
            'id' => $classGroup->id,
            'grade_level' => $classGroup->grade_level,
            'room_number' => $classGroup->room_number,
            'class_code' => $classGroup->class_code,
            'display_name' => $classGroup->displayName(),
        ];
    }
}
