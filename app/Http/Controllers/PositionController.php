<?php

namespace App\Http\Controllers;

use App\Http\Requests\StorePositionRequest;
use App\Http\Requests\UpdatePositionRequest;
use App\Models\Position;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PositionController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorize('positions.manage');

        $search = trim((string) $request->query('q'));
        $type = (string) $request->query('type');
        $status = (string) $request->query('status');

        $positions = Position::query()
            ->withCount('personnelPositionHistories')
            ->when($search !== '', fn ($query) => $query->where(function ($nested) use ($search) {
                $nested->where('code', 'like', "%{$search}%")
                    ->orWhere('name_th', 'like', "%{$search}%");
            }))
            ->when(in_array($type, Position::ALLOWED_TYPES, true), fn ($query) => $query->where('position_type', $type))
            ->when($status === 'active', fn ($query) => $query->where('is_active', true))
            ->when($status === 'inactive', fn ($query) => $query->where('is_active', false))
            ->ordered()
            ->paginate(20)
            ->withQueryString();

        return view('settings.positions.index', compact('positions', 'search', 'type', 'status'));
    }

    public function create(): View
    {
        $this->authorize('positions.manage');

        return view('settings.positions.create');
    }

    public function store(StorePositionRequest $request): RedirectResponse
    {
        Position::create($request->validated());

        return redirect()
            ->route('settings.positions.index')
            ->with('success', 'เพิ่มข้อมูลตำแหน่งเรียบร้อยแล้ว');
    }

    public function edit(Position $position): View
    {
        $this->authorize('positions.manage');

        return view('settings.positions.edit', [
            'position' => $position,
            'hasReferences' => $position->hasReferences(),
        ]);
    }

    public function update(UpdatePositionRequest $request, Position $position): RedirectResponse
    {
        $position->update($request->validated());

        return redirect()
            ->route('settings.positions.index')
            ->with('success', 'แก้ไขข้อมูลตำแหน่งเรียบร้อยแล้ว');
    }

    public function toggleActive(Position $position): RedirectResponse
    {
        $this->authorize('positions.manage');

        $position->update(['is_active' => ! $position->is_active]);
        $status = $position->is_active ? 'เปิดใช้งาน' : 'ปิดใช้งาน';

        return back()->with('success', "{$status}ตำแหน่งเรียบร้อยแล้ว");
    }
}
