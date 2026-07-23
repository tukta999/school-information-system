@extends('layouts.app')

@section('title', 'กลุ่มสาระ/งาน/ฝ่าย')

@section('content')
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4">
        <div>
            <h1 class="h4 fw-semibold mb-1">กลุ่มสาระ/งาน/ฝ่าย</h1>
            @if ($school)
                <div class="small text-muted">{{ $school->display_name }}</div>
            @endif
        </div>
        @if ($school)
            <div class="d-flex flex-wrap gap-2">
                <a href="{{ route('settings.organizational-units.import.create') }}" class="btn btn-outline-primary">
                    <i class="bi bi-file-earmark-arrow-up" aria-hidden="true"></i>
                    <span>นำเข้า Excel</span>
                </a>
                <a href="{{ route('settings.organizational-units.create') }}" class="btn btn-primary">
                    <i class="bi bi-plus-lg" aria-hidden="true"></i>
                    <span>เพิ่มรายการ</span>
                </a>
            </div>
        @endif
    </div>

    @unless ($school)
        <div class="alert alert-warning" role="alert">
            ไม่พบสถานศึกษาหลักที่เปิดใช้งาน กรุณากำหนดข้อมูลสถานศึกษาก่อนเพิ่มกลุ่มสาระ/งาน/ฝ่าย
        </div>
    @endunless

    <form method="GET" action="{{ route('settings.organizational-units.index') }}" class="card p-3 mb-3">
        <div class="row g-2 align-items-end">
            <div class="col-12 col-lg-5">
                <label for="unit-search" class="form-label">ค้นหา</label>
                <div class="input-group">
                    <span class="input-group-text"><i class="bi bi-search" aria-hidden="true"></i></span>
                    <input type="search" id="unit-search" name="q" value="{{ $search }}" class="form-control"
                           placeholder="ค้นหาจากรหัสหรือชื่อ">
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <label for="unit-type-filter" class="form-label">ประเภท</label>
                <select id="unit-type-filter" name="type" class="form-select">
                    <option value="">ทั้งหมด</option>
                    @foreach (\App\Models\OrganizationalUnit::TYPE_LABELS as $typeValue => $label)
                        <option value="{{ $typeValue }}" @selected($type === $typeValue)>{{ $label }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-lg-2">
                <label for="unit-status-filter" class="form-label">สถานะ</label>
                <select id="unit-status-filter" name="status" class="form-select">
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
                    <a href="{{ route('settings.organizational-units.index') }}" class="btn btn-outline-secondary"
                       title="ล้างตัวกรอง" aria-label="ล้างตัวกรอง">
                        <i class="bi bi-x-lg" aria-hidden="true"></i>
                    </a>
                @endif
            </div>
        </div>
    </form>

    <div class="card overflow-hidden">
        @if ($units->total() > 0)
            <div class="px-3 pt-3 pb-1 text-muted small">
                แสดง {{ number_format($units->firstItem()) }}-{{ number_format($units->lastItem()) }}
                จากทั้งหมด <strong>{{ number_format($units->total()) }}</strong> รายการ
            </div>
        @endif

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th style="width:9rem">รหัส</th>
                        <th style="width:8rem">ประเภท</th>
                        <th>ชื่อกลุ่มสาระ/งาน/ฝ่าย</th>
                        <th class="text-center" style="width:6rem">ลำดับ</th>
                        <th class="text-center" style="width:9rem">รายการอ้างอิง</th>
                        <th class="text-center" style="width:8rem">สถานะ</th>
                        <th class="text-end" style="width:7rem">จัดการ</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($units as $unit)
                        @php
                            $typeBadge = match ($unit->unit_type) {
                                \App\Models\OrganizationalUnit::TYPE_ADMINISTRATION_GROUP => 'text-bg-primary',
                                \App\Models\OrganizationalUnit::TYPE_SUBJECT_GROUP => 'text-bg-success',
                                default => 'text-bg-warning',
                            };
                        @endphp
                        <tr>
                            <td><span class="font-monospace fw-semibold">{{ $unit->code }}</span></td>
                            <td><span class="badge {{ $typeBadge }}">{{ $unit->unit_type_label }}</span></td>
                            <td class="fw-semibold">{{ $unit->name_th }}</td>
                            <td class="text-center">{{ number_format($unit->sort_order) }}</td>
                            <td class="text-center">
                                <span class="badge rounded-pill {{ $unit->reference_count > 0 ? 'text-bg-info' : 'text-bg-light' }}">
                                    {{ number_format($unit->reference_count) }}
                                </span>
                            </td>
                            <td class="text-center">
                                @if ($unit->is_active)
                                    <span class="badge text-bg-success">เปิดใช้งาน</span>
                                @else
                                    <span class="badge text-bg-secondary">ปิดใช้งาน</span>
                                @endif
                            </td>
                            <td class="text-end text-nowrap">
                                <a href="{{ route('settings.organizational-units.edit', $unit) }}"
                                   class="btn btn-sm btn-outline-primary" title="แก้ไข" aria-label="แก้ไข {{ $unit->name_th }}">
                                    <i class="bi bi-pencil-square" aria-hidden="true"></i>
                                </a>
                                <button type="button"
                                        class="btn btn-sm {{ $unit->is_active ? 'btn-outline-secondary' : 'btn-outline-success' }}"
                                        title="{{ $unit->is_active ? 'ปิดใช้งาน' : 'เปิดใช้งาน' }}"
                                        aria-label="{{ $unit->is_active ? 'ปิดใช้งาน' : 'เปิดใช้งาน' }} {{ $unit->name_th }}"
                                        data-confirm-modal
                                        data-confirm-title="{{ $unit->is_active ? 'ปิดใช้งานรายการ' : 'เปิดใช้งานรายการ' }}"
                                        data-confirm-message="ยืนยันการ{{ $unit->is_active ? 'ปิดใช้งาน' : 'เปิดใช้งาน' }} {{ $unit->name_th }} หรือไม่"
                                        data-confirm-action="{{ route('settings.organizational-units.toggle-active', $unit) }}"
                                        data-confirm-method="PATCH">
                                    <i class="bi {{ $unit->is_active ? 'bi-toggle-on' : 'bi-toggle-off' }}" aria-hidden="true"></i>
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="text-center text-muted py-5">
                                <i class="bi bi-inbox fs-2 d-block mb-2 opacity-50" aria-hidden="true"></i>
                                ไม่พบข้อมูลกลุ่มสาระ/งาน/ฝ่าย
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($units->hasPages())
            <div class="px-3 py-2">{{ $units->links() }}</div>
        @endif
    </div>
@endsection
