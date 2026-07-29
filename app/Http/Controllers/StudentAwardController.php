<?php

namespace App\Http\Controllers;

use App\Http\Requests\DestroyStudentAwardAttachmentRequest;
use App\Http\Requests\StoreStudentAwardAttachmentRequest;
use App\Http\Requests\StoreStudentAwardRequest;
use App\Http\Requests\StudentAwardFilterRequest;
use App\Http\Requests\UpdateStudentAwardRequest;
use App\Models\AcademicYear;
use App\Models\Attachment;
use App\Models\Award;
use App\Models\ClassGroup;
use App\Models\OrganizationalUnit;
use App\Models\StudentEnrollment;
use App\Services\AcademicCalendarService;
use App\Services\AwardService;
use App\Services\FileUploadService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

class StudentAwardController extends Controller
{
    public function __construct(
        private AwardService $awardService,
        private AcademicCalendarService $academicCalendarService,
        private FileUploadService $fileUploadService,
    ) {}

    public function index(StudentAwardFilterRequest $request)
    {
        $validatedFilters = $request->validated();

        $academicYears = AcademicYear::validYear()->orderByDesc('year_be')->get();
        $currentYear = $this->academicCalendarService->getCurrentYear();
        $defaultYearId = optional($currentYear)->id ?? optional($academicYears->first())->id;
        $requestedYear = $request->input('academic_year_id');
        $showAllYears = $requestedYear === 'all';
        $selectedYearId = $showAllYears ? null : (int) ($requestedYear ?: $defaultYearId);

        $perPage = in_array((int) $request->input('per_page', 20), [10, 20, 50], true)
            ? (int) $request->input('per_page', 20)
            : 20;

        $query = Award::query()
            ->studentType()
            ->visibleTo($request->user())
            ->with('studentRecipients');

        if ($showAllYears) {
            $query->whereIn('academic_year_id', $academicYears->modelKeys());
        } else {
            $query->forYear($selectedYearId);
        }

        $rawSearch = trim((string) $request->input('q', ''));
        if ($rawSearch !== '') {
            // Escape LIKE wildcards so user input is treated as a literal string
            $search = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $rawSearch);
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('competition_name', 'like', "%{$search}%")
                    ->orWhere('organizer', 'like', "%{$search}%")
                    ->orWhereHas('studentRecipients', function ($sq) use ($search) {
                        $sq->where('first_name', 'like', "%{$search}%")
                            ->orWhere('last_name', 'like', "%{$search}%")
                            ->orWhere('student_code', 'like', "%{$search}%");
                    })
                    ->orWhereHas('personnel', function ($pq) use ($search) {
                        $pq->where('first_name_th', 'like', "%{$search}%")
                            ->orWhere('last_name_th', 'like', "%{$search}%");
                    })
                    ->orWhereHas('organizationalUnit', function ($oq) use ($search) {
                        $oq->where('name_th', 'like', "%{$search}%");
                    });
            });
        }

        if (! empty($validatedFilters['award_level'])) {
            $query->where('award_level', $validatedFilters['award_level']);
        }

        if ($request->filled('organizational_unit_id')) {
            $query->where('organizational_unit_id', $request->input('organizational_unit_id'));
        }

        $sort = $request->input('sort', 'award_date');
        $direction = $request->input('direction', 'desc') === 'asc' ? 'asc' : 'desc';
        $allowedSorts = ['award_date', 'title', 'award_level'];
        $query->orderBy(in_array($sort, $allowedSorts, true) ? $sort : 'award_date', $direction);

        $paginationParameters = $request->only([
            'academic_year_id', 'q', 'award_level', 'organizational_unit_id',
            'sort', 'direction', 'per_page',
        ]);
        $awards = $query->paginate($perPage)->appends($paginationParameters);

        $organizationalUnits = OrganizationalUnit::active()
            ->orderBy('sort_order')
            ->orderBy('name_th')
            ->get();

        $selectedYear = $selectedYearId === null
            ? null
            : $academicYears->firstWhere('id', $selectedYearId);
        $filters = $request->only([
            'q', 'award_level', 'organizational_unit_id', 'sort', 'direction', 'per_page',
        ]);

        // AJAX / JSON path: ส่ง HTML partial + pagination meta เท่านั้น
        if ($request->expectsJson()) {
            return response()->json([
                'html' => view('awards.students._list', compact('awards', 'filters'))->render(),
                'pagination' => [
                    'total' => $awards->total(),
                    'per_page' => $awards->perPage(),
                    'current_page' => $awards->currentPage(),
                    'last_page' => $awards->lastPage(),
                    'from' => $awards->firstItem(),
                    'to' => $awards->lastItem(),
                ],
            ]);
        }

        return view('awards.students.index', compact(
            'awards', 'academicYears', 'selectedYear',
            'organizationalUnits', 'filters', 'perPage', 'showAllYears',
        ));
    }

    public function create(Request $request)
    {
        $this->authorize('awards.students.manage-own');

        return view('awards.students.create', [
            'academicYears' => AcademicYear::validYear()->orderByDesc('year_be')->get(),
            'currentYear' => $this->academicCalendarService->getCurrentYear(),
        ]);
    }

    public function store(StoreStudentAwardRequest $request)
    {
        $award = DB::transaction(function () use ($request) {
            $award = $this->awardService->createStudentAward(
                $request->user(),
                $request->only([
                    'academic_year_id', 'title', 'competition_name', 'award_level',
                    'award_level_other', 'result', 'organizer', 'award_date', 'venue',
                    'organizational_unit_id', 'project_id', 'activity_id', 'official_order_id',
                    'description', 'notes',
                ]),
                $request->input('student_enrollment_ids'),
                $request->input('personnel', []),
            );
            $this->processStudentAwardFiles($request, $award);

            return $award;
        });

        return redirect()->route('awards.students.show', $award)->with('success', 'บันทึกรางวัลนักเรียนสำเร็จ');
    }

    public function show(Request $request, Award $award)
    {
        abort_unless($award->isStudentType(), 404);
        $this->authorize('awards.students.view');
        $this->authorizeVisible($request, $award);

        $award->load(['academicYear', 'organizationalUnit', 'project', 'activity', 'officialOrder', 'studentRecipients', 'personnel', 'attachments.file', 'createdByUser']);

        return view('awards.students.show', ['award' => $award]);
    }

    public function edit(Request $request, Award $award)
    {
        abort_unless($award->isStudentType(), 404);
        $this->authorize('awards.students.manage-own');
        $this->authorizeOwnerOrManageAll($request, $award, 'awards.students.manage-own', 'awards.students.manage-all');

        $award->load(['studentRecipients', 'personnel', 'attachments.file']);

        return view('awards.students.edit', [
            'award' => $award,
            'academicYears' => AcademicYear::validYear()->orderByDesc('year_be')->get(),
        ]);
    }

    public function update(UpdateStudentAwardRequest $request, Award $award)
    {
        abort_unless($award->isStudentType(), 404);

        DB::transaction(function () use ($request, $award) {
            $this->awardService->updateStudentAward(
                $request->user(),
                $award,
                $request->only([
                    'academic_year_id', 'title', 'competition_name', 'award_level',
                    'award_level_other', 'result', 'organizer', 'award_date', 'venue',
                    'organizational_unit_id', 'project_id', 'activity_id', 'official_order_id',
                    'description', 'notes',
                ]),
                $request->input('student_enrollment_ids'),
                $request->input('personnel', []),
            );
            $this->processStudentAwardFiles($request, $award);
        });

        return redirect()->route('awards.students.show', $award)->with('success', 'บันทึกการแก้ไขรางวัลนักเรียนสำเร็จ');
    }

    public function destroy(Request $request, Award $award)
    {
        abort_unless($award->isStudentType(), 404);

        $this->awardService->deleteStudentAward($request->user(), $award);

        return redirect()->route('awards.students.index')->with('success', 'ลบรางวัลนักเรียนสำเร็จ');
    }

    public function searchStudents(Request $request)
    {
        $this->authorize('awards.students.manage-own');

        $academicYearId = (int) $request->input('academic_year_id');
        abort_unless($academicYearId, 422, 'ต้องเลือกปีการศึกษาก่อนค้นหานักเรียน');

        $search = trim((string) $request->input('q', ''));

        $query = StudentEnrollment::query()
            ->with(['student', 'classGroup'])
            ->forYear($academicYearId);

        $parsedClassCode = ClassGroup::parseClassCode($search);

        if ($parsedClassCode) {
            $query->whereHas('classGroup', function ($classQuery) use ($parsedClassCode) {
                $classQuery->where('class_code', $parsedClassCode['class_code']);
            });
        } elseif ($search !== '') {
            $query->whereHas('student', function ($studentQuery) use ($search) {
                $studentQuery->where('student_code', 'like', "%{$search}%")
                    ->orWhere('first_name', 'like', "%{$search}%")
                    ->orWhere('last_name', 'like', "%{$search}%");
            });
        }

        $enrollments = $query->orderBy('student_number')
            ->paginate(15)
            ->through(fn (StudentEnrollment $enrollment) => [
                'id' => $enrollment->id,
                'student_code' => $enrollment->student->student_code,
                'prefix' => $enrollment->prefix_snapshot,
                'first_name' => $enrollment->first_name_snapshot,
                'last_name' => $enrollment->last_name_snapshot,
                'class_code' => $enrollment->classGroup->class_code,
                'student_number' => $enrollment->student_number,
            ]);

        return response()->json($enrollments);
    }

    public function storeAttachment(StoreStudentAwardAttachmentRequest $request, Award $award)
    {
        abort_unless($award->isStudentType(), 404);
        $this->authorizeOwnerOrManageAll($request, $award, 'awards.students.manage-own', 'awards.students.manage-all');

        try {
            $this->fileUploadService->uploadFile(
                $request->file('file'),
                $request->input('category'),
                $award,
                $request->input('title'),
                false,
                false,
                0,
                $request->input('reason'),
            );
        } catch (InvalidArgumentException) {
            throw ValidationException::withMessages([
                'file' => 'ไม่สามารถอัปโหลดไฟล์ได้ เนื่องจากจำนวนหรือคุณสมบัติของไฟล์ไม่เป็นไปตามข้อกำหนด',
            ]);
        }

        if ($request->expectsJson()) {
            return response()->json(['message' => 'อัปโหลดไฟล์แนบสำเร็จ'], 201);
        }

        return redirect()->route('awards.students.show', $award)->with('success', 'อัปโหลดไฟล์แนบสำเร็จ');
    }

    public function destroyAttachment(DestroyStudentAwardAttachmentRequest $request, Award $award, Attachment $attachment)
    {
        abort_unless($award->isStudentType(), 404);
        abort_unless($attachment->attachable_type === Award::class && $attachment->attachable_id === $award->id, 404);
        $this->authorizeOwnerOrManageAll($request, $award, 'awards.students.manage-own', 'awards.students.manage-all');

        try {
            $this->fileUploadService->deleteAttachment($attachment, $request->input('reason'));
        } catch (InvalidArgumentException) {
            throw ValidationException::withMessages([
                'reason' => 'ไม่สามารถลบไฟล์แนบได้ โปรดระบุเหตุผลและตรวจสอบสิทธิ์ของปีการศึกษา',
            ]);
        }

        return redirect()->route('awards.students.show', $award)->with('success', 'ลบไฟล์แนบสำเร็จ');
    }

    public function downloadAttachment(Request $request, Award $award, Attachment $attachment)
    {
        abort_unless($award->isStudentType(), 404);
        abort_unless($attachment->attachable_type === Award::class && $attachment->attachable_id === $award->id, 404);
        $this->authorize('awards.students.view');
        $this->authorizeVisible($request, $award);

        return Storage::disk($attachment->file->disk)->download($attachment->file->path, $attachment->file->original_name);
    }

    private function processStudentAwardFiles(StoreStudentAwardRequest $request, Award $award): void
    {
        $field = 'photos';
        $reason = $request->input('reason');

        try {
            foreach ($request->file('photos', []) as $i => $file) {
                $this->fileUploadService->uploadFile($file, 'image', $award, sortOrder: $i, reason: $reason);
            }

            $field = 'certificates';
            foreach ($request->file('certificates', []) as $i => $file) {
                $this->fileUploadService->uploadFile($file, 'certificate', $award, sortOrder: $i, reason: $reason);
            }

            $field = 'video';
            if ($request->hasFile('video')) {
                $this->fileUploadService->uploadFile($request->file('video'), 'video', $award, reason: $reason);
            }
        } catch (InvalidArgumentException) {
            throw ValidationException::withMessages([
                $field => 'ไม่สามารถเพิ่มไฟล์ได้ เนื่องจากจำนวนหรือคุณสมบัติของไฟล์ไม่เป็นไปตามข้อกำหนด',
            ]);
        }
    }

    private function authorizeVisible(Request $request, Award $award): void
    {
        $user = $request->user();

        abort_unless(
            $award->status === Award::STATUS_PUBLISHED || $award->created_by === $user->id || $user->can('awards.students.manage-all'),
            403,
        );
    }

    private function authorizeOwnerOrManageAll(Request $request, Award $award, string $ownPermission, string $allPermission): void
    {
        $user = $request->user();

        abort_unless(
            $user->can($allPermission) || ($award->created_by === $user->id && $user->can($ownPermission)),
            403,
        );
    }
}
