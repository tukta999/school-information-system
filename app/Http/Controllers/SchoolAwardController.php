<?php

namespace App\Http\Controllers;

use App\Http\Requests\ApproveSchoolAwardRequest;
use App\Http\Requests\RejectSchoolAwardRequest;
use App\Http\Requests\StoreAwardAttachmentRequest;
use App\Http\Requests\StoreSchoolAwardRequest;
use App\Http\Requests\SubmitSchoolAwardRequest;
use App\Http\Requests\UpdateSchoolAwardRequest;
use App\Models\AcademicYear;
use App\Models\Attachment;
use App\Models\Award;
use App\Services\AcademicCalendarService;
use App\Services\AwardService;
use App\Services\FileUploadService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class SchoolAwardController extends Controller
{
    public function __construct(
        private AwardService $awardService,
        private AcademicCalendarService $academicCalendarService,
        private FileUploadService $fileUploadService,
    ) {}

    public function index(Request $request)
    {
        $this->authorize('awards.school.view');

        $academicYears = AcademicYear::validYear()->orderByDesc('year_be')->get();
        $currentYear = $this->academicCalendarService->getCurrentYear();
        $selectedYearId = (int) $request->input('academic_year_id', optional($currentYear)->id ?? optional($academicYears->first())->id);

        $query = Award::query()
            ->schoolType()
            ->forYear($selectedYearId)
            ->visibleTo($request->user())
            ->with(['personnel']);

        if ($search = $request->input('q')) {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('competition_name', 'like', "%{$search}%")
                    ->orWhere('organizer', 'like', "%{$search}%")
                    ->orWhereHas('personnel', function ($pq) use ($search) {
                        $pq->where('first_name_th', 'like', "%{$search}%")
                            ->orWhere('last_name_th', 'like', "%{$search}%");
                    });
            });
        }

        if ($request->filled('award_level')) {
            $query->where('award_level', $request->input('award_level'));
        }

        if ($request->filled('organizational_unit_id')) {
            $query->where('organizational_unit_id', $request->input('organizational_unit_id'));
        }

        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }

        if ($request->filled('date_from')) {
            $query->where('award_date', '>=', $request->input('date_from'));
        }

        if ($request->filled('date_to')) {
            $query->where('award_date', '<=', $request->input('date_to'));
        }

        $sort = $request->input('sort', 'award_date');
        $direction = $request->input('direction', 'desc') === 'asc' ? 'asc' : 'desc';
        $allowedSorts = ['award_date', 'title', 'award_level', 'status'];
        $query->orderBy(in_array($sort, $allowedSorts, true) ? $sort : 'award_date', $direction);

        $awards = $query->paginate(20)->withQueryString();

        return view('awards.school.index', [
            'awards' => $awards,
            'academicYears' => $academicYears,
            'selectedYear' => $academicYears->firstWhere('id', $selectedYearId),
            'filters' => $request->only(['q', 'award_level', 'organizational_unit_id', 'status', 'date_from', 'date_to', 'sort', 'direction']),
        ]);
    }

    public function create(Request $request)
    {
        $this->authorize('awards.school.manage-own');

        return view('awards.school.create', [
            'academicYears' => AcademicYear::validYear()->orderByDesc('year_be')->get(),
            'currentYear' => $this->academicCalendarService->getCurrentYear(),
        ]);
    }

    public function store(StoreSchoolAwardRequest $request)
    {
        $award = DB::transaction(function () use ($request) {
            $award = $this->awardService->createSchoolAwardDraft(
                $request->user(),
                $request->only([
                    'academic_year_id', 'title', 'category', 'competition_name', 'award_level',
                    'award_level_other', 'result', 'organizer', 'award_date', 'venue',
                    'school_name_snapshot', 'organizational_unit_id', 'project_id', 'activity_id',
                    'official_order_id', 'description', 'notes',
                ]),
                $request->input('personnel', []),
            );
            $this->processSchoolAwardFiles($request, $award);

            return $award;
        });

        return redirect()->route('awards.school.show', $award)->with('success', 'บันทึกร่างรางวัลสถานศึกษาสำเร็จ');
    }

    public function show(Request $request, Award $award)
    {
        abort_unless($award->isSchoolType(), 404);
        $this->authorize('awards.school.view');
        $this->authorizeVisible($request, $award);

        $award->load(['academicYear', 'organizationalUnit', 'project', 'activity', 'officialOrder', 'personnel', 'attachments.file', 'createdByUser', 'submittedByUser', 'approvedByUser', 'rejectedByUser']);

        return view('awards.school.show', ['award' => $award]);
    }

    public function edit(Request $request, Award $award)
    {
        abort_unless($award->isSchoolType(), 404);
        $this->authorize('awards.school.manage-own');
        $this->authorizeOwnerOrManageAll($request, $award, 'awards.school.manage-own', 'awards.school.manage-all');

        $award->load(['personnel', 'attachments.file']);

        return view('awards.school.edit', [
            'award' => $award,
            'academicYears' => AcademicYear::validYear()->orderByDesc('year_be')->get(),
        ]);
    }

    public function update(UpdateSchoolAwardRequest $request, Award $award)
    {
        abort_unless($award->isSchoolType(), 404);

        DB::transaction(function () use ($request, $award) {
            $this->awardService->updateSchoolAward(
                $request->user(),
                $award,
                $request->only([
                    'academic_year_id', 'title', 'category', 'competition_name', 'award_level',
                    'award_level_other', 'result', 'organizer', 'award_date', 'venue',
                    'school_name_snapshot', 'organizational_unit_id', 'project_id', 'activity_id',
                    'official_order_id', 'description', 'notes',
                ]),
                $request->input('personnel', []),
            );
            $this->processSchoolAwardFiles($request, $award);
        });

        return redirect()->route('awards.school.show', $award)->with('success', 'บันทึกการแก้ไขรางวัลสถานศึกษาสำเร็จ');
    }

    public function destroy(Request $request, Award $award)
    {
        abort_unless($award->isSchoolType(), 404);

        $this->awardService->deleteSchoolAward($request->user(), $award);

        return redirect()->route('awards.school.index')->with('success', 'ลบรางวัลสถานศึกษาสำเร็จ');
    }

    public function submit(SubmitSchoolAwardRequest $request, Award $award)
    {
        abort_unless($award->isSchoolType(), 404);

        $this->awardService->submitSchoolAward($request->user(), $award);

        return redirect()->route('awards.school.show', $award)->with('success', 'ส่งรางวัลสถานศึกษาเพื่อรออนุมัติสำเร็จ');
    }

    public function approve(ApproveSchoolAwardRequest $request, Award $award)
    {
        abort_unless($award->isSchoolType(), 404);

        $this->awardService->approveSchoolAward($request->user(), $award);

        return redirect()->route('awards.school.show', $award)->with('success', 'อนุมัติรางวัลสถานศึกษาสำเร็จ');
    }

    public function reject(RejectSchoolAwardRequest $request, Award $award)
    {
        abort_unless($award->isSchoolType(), 404);

        $this->awardService->rejectSchoolAward($request->user(), $award, $request->input('rejection_reason'));

        return redirect()->route('awards.school.show', $award)->with('success', 'ปฏิเสธรางวัลสถานศึกษาสำเร็จ');
    }

    public function storeAttachment(StoreAwardAttachmentRequest $request, Award $award)
    {
        abort_unless($award->isSchoolType(), 404);
        $this->authorizeOwnerOrManageAll($request, $award, 'awards.school.manage-own', 'awards.school.manage-all');
        $this->assertAttachmentsEditable($request, $award);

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

        return redirect()->route('awards.school.show', $award)->with('success', 'อัปโหลดไฟล์แนบสำเร็จ');
    }

    public function destroyAttachment(Request $request, Award $award, Attachment $attachment)
    {
        abort_unless($award->isSchoolType(), 404);
        abort_unless($attachment->attachable_type === Award::class && $attachment->attachable_id === $award->id, 404);
        $this->authorizeOwnerOrManageAll($request, $award, 'awards.school.manage-own', 'awards.school.manage-all');
        $this->assertAttachmentsEditable($request, $award);

        $this->fileUploadService->deleteAttachment($attachment, $request->input('reason'));

        return redirect()->route('awards.school.show', $award)->with('success', 'ลบไฟล์แนบสำเร็จ');
    }

    public function downloadAttachment(Request $request, Award $award, Attachment $attachment)
    {
        abort_unless($award->isSchoolType(), 404);
        abort_unless($attachment->attachable_type === Award::class && $attachment->attachable_id === $award->id, 404);
        $this->authorize('awards.school.view');
        $this->authorizeVisible($request, $award);

        return Storage::disk($attachment->file->disk)->download($attachment->file->path, $attachment->file->original_name);
    }

    private function processSchoolAwardFiles(StoreSchoolAwardRequest $request, Award $award): void
    {
        foreach ($request->file('photos', []) as $i => $file) {
            $this->fileUploadService->uploadFile($file, 'image', $award, sortOrder: $i);
        }

        foreach ($request->file('documents', []) as $i => $file) {
            $this->fileUploadService->uploadFile($file, 'document', $award, sortOrder: $i);
        }

        if ($request->hasFile('video')) {
            $this->fileUploadService->uploadFile($request->file('video'), 'video', $award);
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

    private function authorizeOwnerOrManageAll(Request $request, Award $award, string $ownPermission, string $allPermission): void
    {
        $user = $request->user();

        abort_unless(
            $user->can($allPermission) || ($award->created_by === $user->id && $user->can($ownPermission)),
            403,
        );
    }

    private function assertAttachmentsEditable(Request $request, Award $award): void
    {
        $user = $request->user();

        if ($user->can('awards.school.manage-all')) {
            return;
        }

        abort_if(in_array($award->status, [Award::STATUS_PENDING, Award::STATUS_APPROVED], true), 403, 'รายการนี้อยู่ระหว่างการพิจารณาหรืออนุมัติแล้ว ไม่สามารถแก้ไขไฟล์แนบได้');
    }
}
