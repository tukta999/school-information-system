<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePersonnelRequest;
use App\Http\Requests\UpdatePersonnelRequest;
use App\Models\AcademicRank;
use App\Models\EmploymentType;
use App\Models\OrganizationalUnit;
use App\Models\Personnel;
use App\Models\Position;
use App\Models\School;
use App\Models\User;
use App\Services\PersonnelService;
use App\Services\SchoolContextService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PersonnelController extends Controller
{
    public function __construct(
        private readonly SchoolContextService $schoolContextService,
        private readonly PersonnelService $personnelService,
    ) {}

    public function index(Request $request): View
    {
        $this->authorize('personnel.manage');

        $school = $this->schoolContextService->getDefaultSchool();
        $search = trim(str_replace(
            ['%', '_'],
            '',
            mb_substr(trim((string) $request->query('q')), 0, 100),
        ));
        $status = in_array($request->query('status'), ['active', 'inactive'], true)
            ? (string) $request->query('status')
            : '';
        $employmentStatus = in_array($request->query('employment_status'), Personnel::EMPLOYMENT_STATUSES, true)
            ? (string) $request->query('employment_status')
            : '';
        $searchTerms = preg_split('/\s+/u', $search, -1, PREG_SPLIT_NO_EMPTY) ?: [];

        $baseQuery = Personnel::query()
            ->when(
                $school,
                fn ($query) => $query->where('school_id', $school->id),
                fn ($query) => $query->whereRaw('1 = 0'),
            );

        $summary = (clone $baseQuery)
            ->selectRaw('COUNT(*) as total_count')
            ->selectRaw("SUM(CASE WHEN status = 'active' THEN 1 ELSE 0 END) as active_count")
            ->selectRaw("SUM(CASE WHEN gender = 'male' THEN 1 ELSE 0 END) as male_count")
            ->selectRaw("SUM(CASE WHEN gender = 'female' THEN 1 ELSE 0 END) as female_count")
            ->first();
        $personnelSummary = [
            'total' => (int) ($summary?->total_count ?? 0),
            'active' => (int) ($summary?->active_count ?? 0),
            'male' => (int) ($summary?->male_count ?? 0),
            'female' => (int) ($summary?->female_count ?? 0),
        ];
        $currentPersonnelQuery = (clone $baseQuery)
            ->where('status', 'active')
            ->where('employment_status', Personnel::EMPLOYMENT_STATUS_NORMAL);
        $personnelSummary['administration'] = (clone $currentPersonnelQuery)
            ->where('is_foreign_teacher', false)
            ->whereHas(
                'currentPrimaryUnitAssignment.organizationalUnit',
                fn (Builder $query) => $query->where(
                    'unit_type',
                    OrganizationalUnit::TYPE_ADMINISTRATION_GROUP,
                ),
            )
            ->count();
        $personnelSummary['subject_group'] = (clone $currentPersonnelQuery)
            ->where('is_foreign_teacher', false)
            ->whereHas(
                'currentPrimaryUnitAssignment.organizationalUnit',
                fn (Builder $query) => $query->where(
                    'unit_type',
                    OrganizationalUnit::TYPE_SUBJECT_GROUP,
                ),
            )
            ->count();
        $personnelSummary['foreign_teacher'] = (clone $currentPersonnelQuery)
            ->where('is_foreign_teacher', true)
            ->count();
        $employmentStatuses = Personnel::EMPLOYMENT_STATUS_LABELS;

        $personnel = (clone $baseQuery)
            ->when($searchTerms !== [], fn (Builder $query) => $this->applyPersonnelSearch($query, $searchTerms))
            ->when($status === 'active', fn ($query) => $query->where('status', 'active'))
            ->when($status === 'inactive', fn ($query) => $query->where('status', 'inactive'))
            ->when($employmentStatus !== '', fn ($query) => $query->where('employment_status', $employmentStatus))
            ->with([
                'employmentType',
                'user',
                'currentPosition.position',
                'currentAcademicRank.academicRank',
                'currentPrimaryUnitAssignment.organizationalUnit',
                'profilePhoto.file',
            ])
            ->orderBy('first_name_th')
            ->orderBy('last_name_th')
            ->orderBy('id')
            ->paginate(20)
            ->withQueryString();

        return view('settings.personnel.index', compact(
            'personnel',
            'personnelSummary',
            'search',
            'status',
            'employmentStatus',
            'employmentStatuses',
            'school',
        ));
    }

    public function create(): View|RedirectResponse
    {
        $this->authorize('personnel.manage');

        $school = $this->schoolContextService->getDefaultSchool();

        if (! $school) {
            return $this->missingSchoolRedirect();
        }

        return view('settings.personnel.create', $this->formData($school));
    }

    public function store(StorePersonnelRequest $request): RedirectResponse
    {
        $school = $this->schoolContextService->getDefaultSchool();

        if (! $school) {
            return $this->missingSchoolRedirect();
        }

        $this->personnelService->create($request->validated(), $school->id);

        return redirect()
            ->route('settings.personnel.index')
            ->with('success', 'เพิ่มข้อมูลบุคลากรเรียบร้อยแล้ว');
    }

    public function edit(Personnel $personnel): View|RedirectResponse
    {
        $this->authorize('personnel.manage');

        $school = $this->assertPersonnelBelongsToDefaultSchool($personnel);

        $personnel->load([
            'user',
            'currentPosition.position',
            'currentAcademicRank.academicRank',
            'currentPrimaryUnitAssignment.organizationalUnit',
            'profilePhoto.file',
            'rankHistories' => fn ($query) => $query->latest('effective_date')->latest('id'),
            'rankHistories.academicRank',
        ]);

        return view('settings.personnel.edit', [
            'personnel' => $personnel,
            ...$this->formData($school, $personnel),
        ]);
    }

    public function update(UpdatePersonnelRequest $request, Personnel $personnel): RedirectResponse
    {
        $this->assertPersonnelBelongsToDefaultSchool($personnel);

        $data = $request->validated();

        if (! $request->filled('citizen_id')) {
            unset($data['citizen_id']);
        }

        $this->personnelService->update($personnel, $data);

        return redirect()
            ->route('settings.personnel.index')
            ->with('success', 'แก้ไขข้อมูลบุคลากรเรียบร้อยแล้ว');
    }

    public function photo(Personnel $personnel): StreamedResponse
    {
        $this->authorize('personnel.manage');
        $this->assertPersonnelBelongsToDefaultSchool($personnel);

        $personnel->load('profilePhoto.file');
        $file = $personnel->profilePhoto?->file;

        abort_unless($file, 404);

        $disk = Storage::disk($file->disk);
        $path = $file->thumbnail_path && $disk->exists($file->thumbnail_path)
            ? $file->thumbnail_path
            : $file->path;

        abort_unless($disk->exists($path), 404);

        return $disk->response($path, $file->original_name, [
            'Content-Type' => $file->mime_type,
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function toggleActive(Personnel $personnel): RedirectResponse
    {
        $this->authorize('personnel.manage');

        $this->assertPersonnelBelongsToDefaultSchool($personnel);

        $newStatus = $personnel->status === 'active' ? 'inactive' : 'active';
        $personnel->update(['status' => $newStatus]);
        $statusLabel = $newStatus === 'active' ? 'เปิดใช้งาน' : 'ปิดใช้งาน';

        return back()->with('success', "{$statusLabel}บุคลากรเรียบร้อยแล้ว");
    }

    private function assertPersonnelBelongsToDefaultSchool(Personnel $personnel): School
    {
        $school = $this->schoolContextService->getDefaultSchool();
        abort_unless($school && (int) $personnel->school_id === (int) $school->id, 404);

        return $school;
    }

    /** @param array<int, string> $searchTerms */
    private function applyPersonnelSearch(Builder $query, array $searchTerms): void
    {
        foreach ($searchTerms as $term) {
            $pattern = "%{$term}%";

            $query->where(function (Builder $searchQuery) use ($pattern) {
                $searchQuery
                    ->whereLike('staff_code', $pattern)
                    ->orWhereLike('prefix', $pattern)
                    ->orWhereLike('first_name_th', $pattern)
                    ->orWhereLike('last_name_th', $pattern)
                    ->orWhereLike('official_email', $pattern)
                    ->orWhereLike('phone', $pattern)
                    ->orWhereHas('employmentType', fn (Builder $employmentQuery) => $employmentQuery
                        ->whereLike('name_th', $pattern))
                    ->orWhereHas('user', fn (Builder $userQuery) => $userQuery
                        ->whereLike('name', $pattern)
                        ->orWhereLike('email', $pattern))
                    ->orWhereHas('currentPosition', fn (Builder $positionHistoryQuery) => $positionHistoryQuery
                        ->whereLike('position_number', $pattern)
                        ->orWhereHas('position', fn (Builder $positionQuery) => $positionQuery
                            ->whereLike('name_th', $pattern)))
                    ->orWhereHas('currentAcademicRank.academicRank', fn (Builder $rankQuery) => $rankQuery
                        ->whereLike('name_th', $pattern))
                    ->orWhereHas('currentPrimaryUnitAssignment.organizationalUnit', fn (Builder $unitQuery) => $unitQuery
                        ->whereLike('name_th', $pattern));
            });
        }
    }

    private function missingSchoolRedirect(): RedirectResponse
    {
        return redirect()->route('settings.personnel.index')
            ->with('error', 'กรุณากำหนดสถานศึกษาหลักที่เปิดใช้งานก่อนจัดการข้อมูลบุคลากร');
    }

    private function formData(School $school, ?Personnel $personnel = null): array
    {
        $employmentTypes = EmploymentType::query()
            ->where(function ($query) use ($personnel) {
                $query->where('is_active', true);

                if ($personnel?->employment_type_id) {
                    $query->orWhere('id', $personnel->employment_type_id);
                }
            })
            ->orderBy('sort_order')
            ->orderBy('name_th')
            ->get();

        $users = User::query()
            ->where(function ($query) use ($personnel) {
                $query->whereDoesntHave('personnel', fn ($personnelQuery) => $personnelQuery->withTrashed());

                if ($personnel?->user_id) {
                    $query->orWhere('id', $personnel->user_id);
                }
            })
            ->orderBy('name')
            ->orderBy('email')
            ->get(['id', 'name', 'email']);

        $currentPositionId = $personnel?->currentPosition?->position_id;
        $currentRankId = $personnel?->currentAcademicRank?->academic_rank_id;
        $currentUnitId = $personnel?->currentPrimaryUnitAssignment?->organizational_unit_id;

        $positions = Position::query()
            ->where(function ($query) use ($currentPositionId) {
                $query->where('is_active', true);

                if ($currentPositionId) {
                    $query->orWhere('id', $currentPositionId);
                }
            })
            ->ordered()
            ->get();
        $academicRanks = AcademicRank::query()
            ->where(function ($query) use ($currentRankId) {
                $query->where('is_active', true);

                if ($currentRankId) {
                    $query->orWhere('id', $currentRankId);
                }
            })
            ->ordered()
            ->get();
        $organizationalUnits = OrganizationalUnit::query()
            ->where('school_id', $school->id)
            ->where(function ($query) use ($currentUnitId) {
                $query->where('is_active', true);

                if ($currentUnitId) {
                    $query->orWhere('id', $currentUnitId);
                }
            })
            ->orderBy('sort_order')
            ->orderBy('name_th')
            ->get();
        $employmentStatuses = Personnel::EMPLOYMENT_STATUS_LABELS;

        return compact(
            'employmentTypes',
            'users',
            'positions',
            'academicRanks',
            'organizationalUnits',
            'employmentStatuses',
        );
    }
}
