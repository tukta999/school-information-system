<?php

namespace App\Http\Controllers;

use App\Http\Requests\DestroySchoolAwardAttachmentRequest;
use App\Http\Requests\SchoolAwardFilterRequest;
use App\Http\Requests\StoreAwardAttachmentRequest;
use App\Http\Requests\StoreSchoolAwardRequest;
use App\Http\Requests\UpdateSchoolAwardRequest;
use App\Models\AcademicYear;
use App\Models\Attachment;
use App\Models\Award;
use App\Models\OrganizationalUnit;
use App\Models\Personnel;
use App\Models\School;
use App\Services\AcademicCalendarService;
use App\Services\AwardService;
use App\Services\FileUploadService;
use App\Services\SchoolContextService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

class SchoolAwardController extends Controller
{
    public function __construct(
        private AwardService $awardService,
        private AcademicCalendarService $academicCalendarService,
        private FileUploadService $fileUploadService,
        private SchoolContextService $schoolContextService,
    ) {}

    public function index(SchoolAwardFilterRequest $request)
    {
        $this->authorize('awards.school.view');

        $filters = $request->validated();
        $school = $this->defaultSchool();
        $academicYears = AcademicYear::validYear()
            ->where('school_id', $school->id)
            ->orderByDesc('year_be')
            ->get();
        $currentYear = $this->academicCalendarService->getCurrentYear();
        if ($currentYear && (int) $currentYear->school_id !== $school->id) {
            $currentYear = null;
        }

        $selectedYearId = (int) $request->input(
            'academic_year_id',
            optional($currentYear)->id ?? optional($academicYears->first())->id,
        );

        if (! $academicYears->contains('id', $selectedYearId)) {
            $selectedYearId = (int) optional($academicYears->first())->id;
        }

        $query = Award::query()
            ->schoolType()
            ->forYear($selectedYearId)
            ->whereHas('academicYear', fn ($query) => $query->where('school_id', $school->id))
            ->visibleTo($request->user());

        if ($rawSearch = ($filters['q'] ?? null)) {
            $search = str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $rawSearch);
            $query->where('title', 'like', "%{$search}%");
        }

        if (! empty($filters['award_level'])) {
            $query->where('award_level', $filters['award_level']);
        }

        $awards = $query
            ->orderByDesc('award_date')
            ->orderByDesc('id')
            ->paginate(20)
            ->appends($request->only(['academic_year_id', 'q', 'award_level']));

        if ($request->expectsJson()) {
            return response()->json([
                'html' => view('awards.school._list', compact('awards'))->render(),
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

        return view('awards.school.index', [
            'awards' => $awards,
            'academicYears' => $academicYears,
            'selectedYear' => $academicYears->firstWhere('id', $selectedYearId),
            'filters' => $filters,
        ]);
    }

    public function create(Request $request)
    {
        $this->authorize('awards.school.manage-all');

        $school = $this->defaultSchool();
        $academicYears = AcademicYear::validYear()
            ->where('school_id', $school->id)
            ->orderByDesc('year_be')
            ->get();
        $currentYear = $this->academicCalendarService->getCurrentYear();

        if ($currentYear && (int) $currentYear->school_id !== $school->id) {
            $currentYear = null;
        }

        return view('awards.school.create', [
            'academicYears' => $academicYears,
            'currentYear' => $currentYear,
            'organizationalUnits' => $this->organizationalUnitsForForm($school),
            'schoolName' => $school->name_th,
            'selectedPersonnel' => $this->selectedPersonnelForForm($request, $school),
        ]);
    }

    public function store(StoreSchoolAwardRequest $request)
    {
        try {
            $award = DB::transaction(function () use ($request) {
                $award = $this->awardService->createSchoolAward(
                    $request->user(),
                    $request->only([
                        'academic_year_id', 'title', 'category', 'competition_name', 'award_level',
                        'award_level_other', 'result', 'organizer', 'award_date', 'venue',
                        'organizational_unit_id', 'project_id', 'activity_id',
                        'official_order_id', 'description', 'notes',
                    ]),
                    $request->input('personnel', []),
                );
                $this->processSchoolAwardFiles($request, $award);

                return $award;
            });
        } catch (InvalidArgumentException) {
            throw ValidationException::withMessages([
                'academic_year_id' => 'ไม่สามารถบันทึกรางวัลในปีการศึกษานี้ได้ โปรดตรวจสอบสถานะปีการศึกษาหรือรอบบันทึกย้อนหลัง',
            ]);
        }

        return redirect()->route('awards.school.show', $award)->with('success', 'บันทึกรางวัลสถานศึกษาสำเร็จ');
    }

    public function show(Request $request, Award $award)
    {
        abort_unless($award->isSchoolType(), 404);
        $this->assertAwardBelongsToDefaultSchool($award);
        $this->authorize('awards.school.view');
        $this->authorizeVisible($request, $award);

        $award->load(['academicYear', 'organizationalUnit', 'project', 'activity', 'officialOrder', 'personnel', 'attachments.file', 'createdByUser', 'approvedByUser']);

        return view('awards.school.show', ['award' => $award]);
    }

    public function edit(Request $request, Award $award)
    {
        abort_unless($award->isSchoolType(), 404);
        $this->authorize('awards.school.manage-all');
        $school = $this->assertAwardBelongsToDefaultSchool($award);

        $award->load(['academicYear', 'personnel', 'attachments.file']);

        return view('awards.school.edit', [
            'award' => $award,
            'academicYears' => AcademicYear::validYear()
                ->where('school_id', $school->id)
                ->orderByDesc('year_be')
                ->get(),
            'organizationalUnits' => $this->organizationalUnitsForForm($school, $award),
            'schoolName' => $award->school_name_snapshot,
            'selectedPersonnel' => $this->selectedPersonnelForForm($request, $school, $award),
        ]);
    }

    public function update(UpdateSchoolAwardRequest $request, Award $award)
    {
        abort_unless($award->isSchoolType(), 404);
        $this->assertAwardBelongsToDefaultSchool($award);

        try {
            DB::transaction(function () use ($request, $award) {
                $this->awardService->updateSchoolAward(
                    $request->user(),
                    $award,
                    $request->only([
                        'academic_year_id', 'title', 'category', 'competition_name', 'award_level',
                        'award_level_other', 'result', 'organizer', 'award_date', 'venue',
                        'organizational_unit_id', 'project_id', 'activity_id',
                        'official_order_id', 'description', 'notes',
                    ]),
                    $request->input('personnel', []),
                );
                $this->deleteSchoolAwardAttachments($request, $award);
                $this->processSchoolAwardFiles($request, $award);
            });
        } catch (InvalidArgumentException) {
            throw ValidationException::withMessages([
                'academic_year_id' => 'ไม่สามารถแก้ไขรางวัลในปีการศึกษานี้ได้ โปรดตรวจสอบสถานะปีการศึกษาหรือรอบบันทึกย้อนหลัง',
            ]);
        }

        return redirect()->route('awards.school.show', $award)->with('success', 'บันทึกการแก้ไขรางวัลสถานศึกษาสำเร็จ');
    }

    public function destroy(Request $request, Award $award)
    {
        abort_unless($award->isSchoolType(), 404);
        $this->assertAwardBelongsToDefaultSchool($award);

        try {
            $this->awardService->deleteSchoolAward($request->user(), $award);
        } catch (InvalidArgumentException) {
            throw ValidationException::withMessages([
                'award' => 'ไม่สามารถลบรางวัลในปีการศึกษานี้ได้ โปรดตรวจสอบสถานะปีการศึกษาหรือรอบบันทึกย้อนหลัง',
            ]);
        }

        return redirect()->route('awards.school.index')->with('success', 'ลบรางวัลสถานศึกษาสำเร็จ');
    }

    public function storeAttachment(StoreAwardAttachmentRequest $request, Award $award)
    {
        abort_unless($award->isSchoolType(), 404);
        $this->assertAwardBelongsToDefaultSchool($award);
        $this->authorize('awards.school.manage-all');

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

        return redirect()->route('awards.school.show', $award)->with('success', 'อัปโหลดไฟล์แนบสำเร็จ');
    }

    public function destroyAttachment(DestroySchoolAwardAttachmentRequest $request, Award $award, Attachment $attachment)
    {
        abort_unless($award->isSchoolType(), 404);
        abort_unless($attachment->attachable_type === Award::class && $attachment->attachable_id === $award->id, 404);
        $this->assertAwardBelongsToDefaultSchool($award);
        $this->authorize('awards.school.manage-all');

        try {
            $this->fileUploadService->deleteAttachment($attachment, $request->input('reason'));
        } catch (InvalidArgumentException) {
            throw ValidationException::withMessages([
                'reason' => 'ไม่สามารถลบไฟล์แนบได้ โปรดระบุเหตุผลและตรวจสอบสิทธิ์ของปีการศึกษา',
            ]);
        }

        return redirect()->route('awards.school.show', $award)->with('success', 'ลบไฟล์แนบสำเร็จ');
    }

    public function downloadAttachment(Request $request, Award $award, Attachment $attachment)
    {
        abort_unless($award->isSchoolType(), 404);
        abort_unless($attachment->attachable_type === Award::class && $attachment->attachable_id === $award->id, 404);
        $this->assertAwardBelongsToDefaultSchool($award);
        $this->authorize('awards.school.view');
        $this->authorizeVisible($request, $award);

        return Storage::disk($attachment->file->disk)->download($attachment->file->path, $attachment->file->original_name);
    }

    private function processSchoolAwardFiles(StoreSchoolAwardRequest $request, Award $award): void
    {
        $field = 'photos';
        $reason = $request->input('reason');

        try {
            foreach ($request->file('photos', []) as $i => $file) {
                $this->fileUploadService->uploadFile($file, 'image', $award, sortOrder: $i, reason: $reason);
            }

            $field = 'documents';
            foreach ($request->file('documents', []) as $i => $file) {
                $this->fileUploadService->uploadFile($file, 'document', $award, sortOrder: $i, reason: $reason);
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

    private function deleteSchoolAwardAttachments(StoreSchoolAwardRequest $request, Award $award): void
    {
        $attachmentIds = collect($request->input('removed_attachment_ids', []))
            ->map(fn ($id) => (int) $id)
            ->unique()
            ->values();

        if ($attachmentIds->isEmpty()) {
            return;
        }

        $attachments = $award->attachments()
            ->with('file')
            ->whereIn('id', $attachmentIds)
            ->get();

        foreach ($attachments as $attachment) {
            $this->fileUploadService->deleteAttachment($attachment, $request->input('reason'));
        }
    }

    private function authorizeVisible(Request $request, Award $award): void
    {
        $user = $request->user();

        abort_unless(
            $award->status === Award::STATUS_APPROVED || $award->created_by === $user->id || $user->can('awards.school.manage-all'),
            403,
        );
    }

    private function defaultSchool(): School
    {
        $school = $this->schoolContextService->getDefaultSchool();

        abort_unless($school, 409, 'กรุณากำหนดสถานศึกษาเริ่มต้นที่เปิดใช้งานก่อนจัดการรางวัลสถานศึกษา');

        return $school;
    }

    private function assertAwardBelongsToDefaultSchool(Award $award): School
    {
        $school = $this->defaultSchool();
        $award->loadMissing('academicYear');

        abort_unless(
            $award->academicYear && (int) $award->academicYear->school_id === $school->id,
            404,
        );

        return $school;
    }

    private function organizationalUnitsForForm(School $school, ?Award $award = null)
    {
        return OrganizationalUnit::query()
            ->where('school_id', $school->id)
            ->where(function ($query) use ($award) {
                $query->where('is_active', true);

                if ($award?->organizational_unit_id) {
                    $query->orWhere('id', $award->organizational_unit_id);
                }
            })
            ->orderBy('sort_order')
            ->orderBy('name_th')
            ->get();
    }

    private function selectedPersonnelForForm(Request $request, School $school, ?Award $award = null): array
    {
        if (! $request->session()->hasOldInput('personnel')) {
            return $award
                ? $award->personnel->map(fn (Personnel $person) => [
                    'id' => $person->id,
                    'prefix' => $person->pivot->prefix,
                    'first_name' => $person->pivot->first_name,
                    'last_name' => $person->pivot->last_name,
                    'duty_role' => $person->pivot->duty_role,
                ])->values()->all()
                : [];
        }

        $entries = collect($request->old('personnel', []));
        $personnel = Personnel::query()
            ->where('school_id', $school->id)
            ->whereIn('id', $entries->pluck('personnel_id')->filter()->map(fn ($id) => (int) $id))
            ->get()
            ->keyBy('id');

        return $entries->map(function ($entry) use ($personnel) {
            if (! is_array($entry)) {
                return null;
            }

            $person = $personnel->get((int) ($entry['personnel_id'] ?? 0));

            if (! $person) {
                return null;
            }

            return [
                'id' => $person->id,
                'prefix' => $person->prefix,
                'first_name' => $person->first_name_th,
                'last_name' => $person->last_name_th,
                'duty_role' => $entry['duty_role'] ?? null,
            ];
        })->filter()->values()->all();
    }
}
