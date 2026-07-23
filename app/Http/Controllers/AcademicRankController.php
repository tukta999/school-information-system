<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreAcademicRankRequest;
use App\Http\Requests\UpdateAcademicRankRequest;
use App\Models\AcademicRank;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AcademicRankController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('academic-ranks.manage');

        $search = trim((string) $request->query('q'));
        $status = (string) $request->query('status');

        $academicRanks = AcademicRank::query()
            ->withCount('personnelRankHistories')
            ->when($search !== '', fn ($query) => $query->where(function ($nested) use ($search) {
                $nested->where('code', 'like', "%{$search}%")
                    ->orWhere('name_th', 'like', "%{$search}%");
            }))
            ->when($status === 'active', fn ($query) => $query->where('is_active', true))
            ->when($status === 'inactive', fn ($query) => $query->where('is_active', false))
            ->ordered()
            ->paginate(20)
            ->withQueryString();

        return view('settings.academic-ranks.index', compact('academicRanks', 'search', 'status'));
    }

    public function create(): View
    {
        $this->authorize('academic-ranks.manage');

        return view('settings.academic-ranks.create');
    }

    public function store(StoreAcademicRankRequest $request): RedirectResponse
    {
        AcademicRank::create($request->validated());

        return redirect()
            ->route('settings.academic-ranks.index')
            ->with('success', 'เพิ่มข้อมูลวิทยฐานะเรียบร้อยแล้ว');
    }

    public function edit(AcademicRank $academicRank): View
    {
        $this->authorize('academic-ranks.manage');

        return view('settings.academic-ranks.edit', [
            'academicRank' => $academicRank,
            'hasReferences' => $academicRank->hasReferences(),
        ]);
    }

    public function update(UpdateAcademicRankRequest $request, AcademicRank $academicRank): RedirectResponse
    {
        $academicRank->update($request->validated());

        return redirect()
            ->route('settings.academic-ranks.index')
            ->with('success', 'แก้ไขข้อมูลวิทยฐานะเรียบร้อยแล้ว');
    }

    public function toggleActive(AcademicRank $academicRank): RedirectResponse
    {
        $this->authorize('academic-ranks.manage');

        $academicRank->update(['is_active' => ! $academicRank->is_active]);
        $status = $academicRank->is_active ? 'เปิดใช้งาน' : 'ปิดใช้งาน';

        return back()->with('success', "{$status}วิทยฐานะเรียบร้อยแล้ว");
    }
}
