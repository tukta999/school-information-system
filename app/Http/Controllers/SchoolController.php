<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreSchoolRequest;
use App\Http\Requests\UpdateSchoolRequest;
use App\Models\School;
use App\Services\SchoolContextService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class SchoolController extends Controller
{
    public function __construct(
        private SchoolContextService $schoolContextService
    ) {}

    public function index(Request $request)
    {
        $this->authorize('schools.view');

        $search = mb_substr(trim((string) $request->query('q')), 0, 100);
        $status = (string) $request->query('status');

        $schools = School::with(['creator', 'updater'])
            ->when($search !== '', function ($query) use ($search) {
                $pattern = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $search).'%';

                $query->where(function ($nested) use ($pattern) {
                    $nested->where('name_th', 'like', $pattern)
                        ->orWhere('name_en', 'like', $pattern)
                        ->orWhere('short_name', 'like', $pattern)
                        ->orWhere('school_code', 'like', $pattern)
                        ->orWhere('affiliation', 'like', $pattern);
                });
            })
            ->when($status === 'active', fn ($query) => $query->where('is_active', true))
            ->when($status === 'inactive', fn ($query) => $query->where('is_active', false))
            ->orderBy('is_default', 'desc')
            ->orderBy('is_active', 'desc')
            ->orderBy('name_th')
            ->paginate(20)
            ->withQueryString();

        return view('settings.schools.index', compact('schools', 'search', 'status'));
    }

    public function create()
    {
        $this->authorize('schools.manage');

        return view('settings.schools.create');
    }

    public function store(StoreSchoolRequest $request)
    {
        $data = $request->validated();
        $data['created_by'] = auth()->id();
        $data['updated_by'] = auth()->id();

        // จัดการ logo
        if ($request->hasFile('logo')) {
            $file = $request->file('logo');
            $filename = time().'_'.$file->getClientOriginalName();
            $path = $file->storeAs('schools/logos', $filename, 'local');
            $data['logo_path'] = $path;
        }

        $school = School::create($data);

        // ถ้ากำหนดเป็น default
        if ($school->is_default) {
            $school->setAsDefault(auth()->user());
            $this->schoolContextService->clearCache();
        }

        return redirect()
            ->route('settings.schools.show', $school)
            ->with('success', 'บันทึกข้อมูลสถานศึกษาเรียบร้อยแล้ว');
    }

    public function show(School $school)
    {
        $this->authorize('schools.view');

        $school->load(['creator', 'updater', 'defaultSetBy']);

        return view('settings.schools.show', compact('school'));
    }

    public function edit(School $school)
    {
        $this->authorize('schools.manage');

        return view('settings.schools.edit', compact('school'));
    }

    public function update(UpdateSchoolRequest $request, School $school)
    {
        $data = $request->validated();
        $data['updated_by'] = auth()->id();

        // จัดการ logo ใหม่
        if ($request->hasFile('logo')) {
            // ลบ logo เดิม
            if ($school->logo_path && Storage::disk('local')->exists($school->logo_path)) {
                Storage::disk('local')->delete($school->logo_path);
            }

            $file = $request->file('logo');
            $filename = time().'_'.$file->getClientOriginalName();
            $path = $file->storeAs('schools/logos', $filename, 'local');
            $data['logo_path'] = $path;
        }

        $school->update($data);

        // ถ้ากำหนดเป็น default
        if ($school->is_default && $school->wasChanged('is_default')) {
            $school->setAsDefault(auth()->user());
            $this->schoolContextService->clearCache();
        }

        return redirect()
            ->route('settings.schools.show', $school)
            ->with('success', 'อัปเดตข้อมูลสถานศึกษาเรียบร้อยแล้ว');
    }

    public function destroy(School $school)
    {
        $this->authorize('schools.manage');

        if (! $school->isDeletable()) {
            return back()->with('error', 'ไม่สามารถลบสถานศึกษานี้ได้ เนื่องจากมีข้อมูลอ้างอิงหรือเป็นสถานศึกษาหลัก');
        }

        // ลบ logo
        $school->deleteLogo();

        $school->delete();

        return redirect()
            ->route('settings.schools.index')
            ->with('success', 'ลบข้อมูลสถานศึกษาเรียบร้อยแล้ว');
    }

    /**
     * ดาวน์โหลด logo
     */
    public function logo(School $school)
    {
        if (! $school->logo_path || ! Storage::disk('local')->exists($school->logo_path)) {
            abort(404);
        }

        return Storage::disk('local')->response($school->logo_path);
    }

    /**
     * ลบ logo
     */
    public function deleteLogo(School $school)
    {
        $this->authorize('schools.manage');

        $school->deleteLogo();

        return back()->with('success', 'ลบโลโก้เรียบร้อยแล้ว');
    }

    /**
     * กำหนดเป็นสถานศึกษาหลัก
     */
    public function setDefault(School $school)
    {
        $this->authorize('schools.manage');

        $school->setAsDefault(auth()->user());
        $this->schoolContextService->clearCache();

        return back()->with('success', 'กำหนดเป็นสถานศึกษาหลักเรียบร้อยแล้ว');
    }

    /**
     * เปิด/ปิดใช้งาน
     */
    public function toggleActive(School $school)
    {
        $this->authorize('schools.manage');

        if ($school->is_active && ! $school->isDeactivatable()) {
            return back()->with('error', 'ไม่สามารถปิดใช้งานสถานศึกษาหลักที่เป็นรายการเดียวได้');
        }

        $school->update([
            'is_active' => ! $school->is_active,
            'updated_by' => auth()->id(),
        ]);

        $status = $school->is_active ? 'เปิดใช้งาน' : 'ปิดใช้งาน';

        return back()->with('success', "{$status}สถานศึกษาเรียบร้อยแล้ว");
    }
}
