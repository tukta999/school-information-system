@extends('layouts.app')

@section('title', 'ข้อมูลตำแหน่ง')

@section('content')
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4">
        <h1 class="h4 fw-semibold mb-0">ข้อมูลตำแหน่ง</h1>
        <a href="{{ route('settings.positions.create') }}" class="btn btn-primary">
            <i class="bi bi-plus-lg" aria-hidden="true"></i>
            <span>เพิ่มตำแหน่ง</span>
        </a>
    </div>

    <form method="GET" action="{{ route('settings.positions.index') }}" class="card p-3 mb-3">
        <div class="row g-2 align-items-end">
            <div class="col-12 col-lg-5">
                <label for="position-search" class="form-label">ค้นหา</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-search" aria-hidden="true"></i></span>
                    <input type="search" id="position-search" name="q" value="{{ $search }}" class="form-control"
                           placeholder="ค้นหาจากรหัสหรือชื่อตำแหน่ง">
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <label for="position-type-filter" class="form-label">กลุ่มตำแหน่ง</label>
                <select id="position-type-filter" name="type" class="form-select">
                    <option value="">ทั้งหมด</option>
                    @foreach (\App\Models\Position::TYPE_LABELS as $typeValue => $label)
                        <option value="{{ $typeValue }}" @selected($type === $typeValue)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-lg-2">
                <label for="position-status-filter" class="form-label">สถานะ</label>
                <select id="position-status-filter" name="status" class="form-select">
                    <option value="">ทั้งหมด</option>
                    <option value="active" @selected($status === 'active')>เปิดใช้งาน</option>
                    <option value="inactive" @selected($status === 'inactive')>ปิดใช้งาน</option>
                </select>
            </div>
            <div class="col-12 col-lg-2 d-flex gap-2">
                <button type="submit" class="btn btn-primary flex-grow-1">
                    <i class="bi bi-funnel" aria-hidden="true"></i>
                    <span>กรอง</span>
                </button>
                @if ($search !== '' || $type !== '' || $status !== '')
                    <a href="{{ route('settings.positions.index') }}" class="btn btn-outline-secondary"
                       title="ล้างตัวกรอง" aria-label="ล้างตัวกรอง">
                        <i class="bi bi-x-lg" aria-hidden="true"></i>
                    </a>
                @endif
            </div>
        </div>
    </form>

    <div class="card overflow-hidden">
        @if ($positions->total() > 0)
            <div class="px-3 pt-3 pb-1 text-muted small">
                แสดง {{ number_format($positions->firstItem()) }}-{{ number_format($positions->lastItem()) }}
                จากทั้งหมด <strong>{{ number_format($positions->total()) }}</strong> รายการ
            </div>
        @endif

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th style="width:9rem">รหัส</th>
                        <th>ชื่อตำแหน่ง</th>
                        <th style="width:9rem">กลุ่มตำแหน่ง</th>
                        <th class="text-center" style="width:7rem">ตำแหน่งบริหาร</th>
                        <th class="text-center" style="width:6rem">ลำดับ</th>
                        <th class="text-center" style="width:8rem">รายการอ้างอิง</th>
                        <th class="text-center" style="width:8rem">สถานะ</th>
                        <th class="text-end" style="width:7rem">จัดการ</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($positions as $position)
                        @php
                            $typeBadge = match ($position->position_type) {
                                \App\Models\Position::TYPE_TEACHER => 'text-bg-success',
                                \App\Models\Position::TYPE_ADMINISTRATOR => 'text-bg-primary',
                                default => 'text-bg-secondary',
                            };
                        @endphp
                        <tr>
                            <td><span class="font-monospace fw-semibold">{{ $position->code }}</span></td>
                            <td class="fw-semibold">{{ $position->name_th }}</td>
                            <td><span class="badge {{ $typeBadge }}">{{ $position->position_type_label }}</span></td>
                            <td class="text-center">
                                @if ($position->is_management)
                                    <i class="bi bi-check-circle-fill text-primary" aria-hidden="true"></i>
                                    <span class="visually-hidden">เป็นตำแหน่งบริหาร</span>
                                @else
                                    <span class="text-muted" aria-label="ไม่เป็นตำแหน่งบริหาร">-</span>
                                @endif
                            </td>
                            <td class="text-center">{{ number_format($position->sort_order) }}</td>
                            <td class="text-center">
                                <span class="badge rounded-pill {{ $position->reference_count > 0 ? 'text-bg-info' : 'text-bg-light' }}">
                                    {{ number_format($position->reference_count) }}
                                </span>
                            </td>
                            <td class="text-center">
                                @if ($position->is_active)
                                    <span class="badge text-bg-success">เปิดใช้งาน</span>
                                @else
                                    <span class="badge text-bg-secondary">ปิดใช้งาน</span>
                                @endif
                            </td>
                            <td class="text-end text-nowrap">
                                <a href="{{ route('settings.positions.edit', $position) }}"
                                   class="btn btn-sm btn-outline-primary" title="แก้ไข"
                                   aria-label="แก้ไข {{ $position->name_th }}">
                                    <i class="bi bi-pencil-square" aria-hidden="true"></i>
                                </a>
                                <button type="button"
                                        class="btn btn-sm {{ $position->is_active ? 'btn-outline-secondary' : 'btn-outline-success' }}"
                                        title="{{ $position->is_active ? 'ปิดใช้งาน' : 'เปิดใช้งาน' }}"
                                        aria-label="{{ $position->is_active ? 'ปิดใช้งาน' : 'เปิดใช้งาน' }} {{ $position->name_th }}"
                                        data-confirm-modal
                                        data-confirm-title="{{ $position->is_active ? 'ปิดใช้งานตำแหน่ง' : 'เปิดใช้งานตำแหน่ง' }}"
                                        data-confirm-message="ยืนยันการ{{ $position->is_active ? 'ปิดใช้งาน' : 'เปิดใช้งาน' }} {{ $position->name_th }} หรือไม่"
                                        data-confirm-action="{{ route('settings.positions.toggle-active', $position) }}"
                                        data-confirm-method="PATCH">
                                    <i class="bi {{ $position->is_active ? 'bi-toggle-on' : 'bi-toggle-off' }}" aria-hidden="true"></i>
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center text-muted py-5">
                                <i class="bi bi-inbox fs-2 d-block mb-2 opacity-50" aria-hidden="true"></i>
                                ไม่พบข้อมูลตำแหน่ง
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($positions->hasPages())
            <div class="px-3 py-2">{{ $positions->links() }}</div>
        @endif
    </div>
@endsection
