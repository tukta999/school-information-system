<?php

namespace App\Http\Controllers;

use App\Http\Requests\OrganizationalUnitImportUploadRequest;
use App\Http\Requests\StoreOrganizationalUnitRequest;
use App\Http\Requests\UpdateOrganizationalUnitRequest;
use App\Models\OrganizationalUnit;
use App\Models\School;
use App\Services\OrganizationalUnitImportService;
use App\Services\SchoolContextService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use InvalidArgumentException;
use Symfony\Component\HttpFoundation\StreamedResponse;

class OrganizationalUnitController extends Controller
{
    public function __construct(
        private SchoolContextService $schoolContextService,
        private OrganizationalUnitImportService $importService,
    ) {}

    public function index(Request $request): View
    {
        $this->authorize('organizational-units.manage');

        $school = $this->schoolContextService->getDefaultSchool();
        $query = OrganizationalUnit::query()
            ->withCount(OrganizationalUnit::REFERENCE_RELATIONS);

        if ($school) {
            $query->where('school_id', $school->id);
        } else {
            $query->whereRaw('1 = 0');
        }

        $search = trim((string) $request->query('q'));
        $type = (string) $request->query('type');
        $status = (string) $request->query('status');

        $query
            ->when($search !== '', fn ($builder) => $builder->where(function ($nested) use ($search) {
                $nested->where('code', 'like', "%{$search}%")
                    ->orWhere('name_th', 'like', "%{$search}%");
            }))
            ->when(in_array($type, OrganizationalUnit::ALLOWED_TYPES, true), fn ($builder) => $builder->where('unit_type', $type))
            ->when($status === 'active', fn ($builder) => $builder->where('is_active', true))
            ->when($status === 'inactive', fn ($builder) => $builder->where('is_active', false));

        $units = $query
            ->orderBy('sort_order')
            ->orderBy('unit_type')
            ->orderBy('name_th')
            ->paginate(20)
            ->withQueryString();

        return view('settings.organizational-units.index', compact('school', 'units', 'search', 'type', 'status'));
    }

    public function create(): View|RedirectResponse
    {
        $this->authorize('organizational-units.manage');

        if (! $this->schoolContextService->getDefaultSchool()) {
            return $this->missingSchoolRedirect();
        }

        return view('settings.organizational-units.create');
    }

    public function store(StoreOrganizationalUnitRequest $request): RedirectResponse
    {
        $school = $this->schoolContextService->getDefaultSchool();

        if (! $school) {
            return $this->missingSchoolRedirect();
        }

        OrganizationalUnit::create([
            ...$request->validated(),
            'school_id' => $school->id,
            'parent_id' => null,
        ]);

        return redirect()
            ->route('settings.organizational-units.index')
            ->with('success', 'เพิ่มข้อมูลกลุ่มสาระ/งาน/ฝ่ายเรียบร้อยแล้ว');
    }

    public function edit(OrganizationalUnit $organizationalUnit): View
    {
        $this->authorize('organizational-units.manage');
        $this->assertUnitBelongsToDefaultSchool($organizationalUnit);

        return view('settings.organizational-units.edit', [
            'unit' => $organizationalUnit,
            'hasReferences' => $organizationalUnit->hasReferences(),
        ]);
    }

    public function update(
        UpdateOrganizationalUnitRequest $request,
        OrganizationalUnit $organizationalUnit,
    ): RedirectResponse {
        $this->assertUnitBelongsToDefaultSchool($organizationalUnit);

        $organizationalUnit->update([
            ...$request->validated(),
            'parent_id' => null,
        ]);

        return redirect()
            ->route('settings.organizational-units.index')
            ->with('success', 'แก้ไขข้อมูลกลุ่มสาระ/งาน/ฝ่ายเรียบร้อยแล้ว');
    }

    public function toggleActive(OrganizationalUnit $organizationalUnit): RedirectResponse
    {
        $this->authorize('organizational-units.manage');
        $this->assertUnitBelongsToDefaultSchool($organizationalUnit);

        $organizationalUnit->update(['is_active' => ! $organizationalUnit->is_active]);
        $status = $organizationalUnit->is_active ? 'เปิดใช้งาน' : 'ปิดใช้งาน';

        return back()->with('success', "{$status}รายการเรียบร้อยแล้ว");
    }

    public function importCreate(): View|RedirectResponse
    {
        $this->authorize('organizational-units.manage');

        if (! $this->schoolContextService->getDefaultSchool()) {
            return $this->missingSchoolRedirect();
        }

        return view('settings.organizational-units.import.create');
    }

    public function importUpload(OrganizationalUnitImportUploadRequest $request): RedirectResponse
    {
        $school = $this->schoolContextService->getDefaultSchool();

        if (! $school) {
            return $this->missingSchoolRedirect();
        }

        try {
            $token = $this->importService->stage($request->file('file'), $request->user(), $school);
        } catch (InvalidArgumentException $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }

        return redirect()->route('settings.organizational-units.import.preview', $token);
    }

    public function importPreview(Request $request, string $token): View|RedirectResponse
    {
        $this->authorize('organizational-units.manage');
        $school = $this->schoolContextService->getDefaultSchool();

        if (! $school) {
            return $this->missingSchoolRedirect();
        }

        try {
            $preview = $this->importService->preview($token, $request->user(), $school);
        } catch (InvalidArgumentException $e) {
            return redirect()
                ->route('settings.organizational-units.import.create')
                ->with('error', $e->getMessage());
        }

        return view('settings.organizational-units.import.preview', compact('preview', 'token'));
    }

    public function importConfirm(Request $request, string $token): RedirectResponse
    {
        $this->authorize('organizational-units.manage');
        $school = $this->schoolContextService->getDefaultSchool();

        if (! $school) {
            return $this->missingSchoolRedirect();
        }

        try {
            $result = $this->importService->confirm($token, $request->user(), $school);
        } catch (InvalidArgumentException $e) {
            return back()->with('error', $e->getMessage());
        }

        $message = "นำเข้าสำเร็จ: เพิ่ม {$result['created']} รายการ, อัปเดต {$result['updated']} รายการ";

        if ($result['unchanged'] > 0) {
            $message .= ", ไม่เปลี่ยนแปลง {$result['unchanged']} รายการ";
        }

        return redirect()
            ->route('settings.organizational-units.index')
            ->with('success', $message);
    }

    public function importCancel(Request $request, string $token): RedirectResponse
    {
        $this->authorize('organizational-units.manage');
        $school = $this->schoolContextService->getDefaultSchool();

        if (! $school) {
            return $this->missingSchoolRedirect();
        }

        try {
            $this->importService->cancel($token, $request->user(), $school);
        } catch (InvalidArgumentException $e) {
            return redirect()
                ->route('settings.organizational-units.import.create')
                ->with('error', $e->getMessage());
        }

        return redirect()
            ->route('settings.organizational-units.import.create')
            ->with('success', 'ยกเลิกข้อมูลตัวอย่างเรียบร้อยแล้ว');
    }

    public function importTemplate(): StreamedResponse
    {
        $this->authorize('organizational-units.manage');
        $spreadsheet = $this->importService->template();

        return response()->streamDownload(function () use ($spreadsheet) {
            try {
                $this->importService->writeTemplate($spreadsheet, 'php://output');
            } finally {
                $spreadsheet->disconnectWorksheets();
            }
        }, 'organizational-units-import-template.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ]);
    }

    private function assertUnitBelongsToDefaultSchool(OrganizationalUnit $unit): School
    {
        $school = $this->schoolContextService->getDefaultSchool();

        abort_unless($school && (int) $unit->school_id === (int) $school->id, 404);

        return $school;
    }

    private function missingSchoolRedirect(): RedirectResponse
    {
        return redirect()
            ->route('settings.organizational-units.index')
            ->with('error', 'กรุณากำหนดสถานศึกษาหลักที่เปิดใช้งานก่อนจัดการกลุ่มสาระ/งาน/ฝ่าย');
    }
}
