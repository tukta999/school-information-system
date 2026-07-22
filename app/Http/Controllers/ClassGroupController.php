<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreClassGroupRequest;
use App\Models\AcademicYear;
use App\Models\ClassGroup;
use App\Services\AcademicCalendarService;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class ClassGroupController extends Controller
{
    public function __construct(
        private AcademicCalendarService $academicCalendarService,
    ) {}

    public function index(Request $request)
    {
        $request->validate([
            'academic_year_id' => [
                'bail',
                'required',
                'integer',
                Rule::exists('academic_years', 'id')->where(fn ($query) => $query
                    ->where('year_be', '>=', AcademicYear::MIN_VALID_YEAR_BE)
                    ->where('year_be', '<=', AcademicYear::maxValidYearBe())),
            ],
        ], [
            'academic_year_id.required' => 'กรุณาเลือกปีการศึกษา',
            'academic_year_id.exists' => 'เลือกปีการศึกษาได้ตั้งแต่ พ.ศ. '.AcademicYear::MIN_VALID_YEAR_BE.' ถึง '.AcademicYear::maxValidYearBe().' เท่านั้น',
        ]);

        $classGroups = ClassGroup::forYear((int) $request->input('academic_year_id'))
            ->active()
            ->orderBy('grade_level')
            ->orderBy('room_number')
            ->get()
            ->map(fn (ClassGroup $classGroup) => $this->toArray($classGroup));

        return response()->json(['data' => $classGroups]);
    }

    public function store(StoreClassGroupRequest $request)
    {
        $year = AcademicYear::validYear()->findOrFail($request->input('academic_year_id'));

        abort_unless(
            $this->academicCalendarService->canEnterHistoricalData($request->user(), $year->id, null, 'students'),
            403,
            'ไม่สามารถสร้างห้องเรียนในปีการศึกษานี้ได้ในขณะนี้'
        );

        try {
            $classGroup = ClassGroup::create([
                'academic_year_id' => $year->id,
                'grade_level' => $request->input('grade_level'),
                'room_number' => $request->input('room_number'),
                'is_active' => true,
            ]);
        } catch (QueryException $exception) {
            $alreadyExists = ClassGroup::forYear($year->id)
                ->where('grade_level', $request->input('grade_level'))
                ->where('room_number', $request->input('room_number'))
                ->exists();

            if ($alreadyExists) {
                throw ValidationException::withMessages([
                    'room_number' => 'ห้องเรียนนี้มีอยู่แล้วในปีการศึกษาที่เลือก',
                ]);
            }

            throw $exception;
        }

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
