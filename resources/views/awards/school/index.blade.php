@extends('layouts.app')

@section('title', 'รางวัลสถานศึกษา')

@section('content')
@php
    $statusLabels = [
        \App\Models\Award::STATUS_DRAFT    => 'ร่าง',
        \App\Models\Award::STATUS_PENDING  => 'รอการอนุมัติ',
        \App\Models\Award::STATUS_APPROVED => 'อนุมัติแล้ว',
        \App\Models\Award::STATUS_REJECTED => 'ถูกปฏิเสธ',
    ];
    $statusBadgeClass = [
        \App\Models\Award::STATUS_DRAFT    => 'text-bg-light border',
        \App\Models\Award::STATUS_PENDING  => 'text-bg-warning',
        \App\Models\Award::STATUS_APPROVED => 'text-bg-success',
        \App\Models\Award::STATUS_REJECTED => 'text-bg-danger',
    ];
@endphp

    {{-- Header --}}
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4">
        <h1 class="h4 fw-semibold mb-0">รางวัลสถานศึกษา</h1>
        @can('awards.school.manage-own')
            <a href="{{ route('awards.school.create') }}" class="btn btn-primary d-flex align-items-center gap-2">
                <i class="bi bi-plus-lg"></i>
                <span>เพิ่มรางวัลสถานศึกษา</span>
            </a>
        @endcan
    </div>

    {{-- แถบกรอง --}}
    <div class="card shadow-sm p-3 mb-3">
        <form method="GET" action="{{ route('awards.school.index') }}" class="row g-2 align-items-end">

            {{-- ปีการศึกษา --}}
            <div class="col-12 col-sm-6 col-md-2">
                <label class="form-label small text-muted mb-1">ปีการศึกษา</label>
                <select name="academic_year_id" class="form-select form-select-sm" onchange="this.form.submit()">
                    @foreach ($academicYears as $year)
                        <option value="{{ $year->id }}" @selected(optional($selectedYear)->id === $year->id)>
                            พ.ศ. {{ $year->year_be }} @if ($year->isClosed()) (ปิดแล้ว) @endif
                        </option>
                    @endforeach
                </select>
            </div>

            {{-- ค้นหา --}}
            <div class="col-12 col-sm-12 col-md-4">
                <label class="form-label small text-muted mb-1">ค้นหา</label>
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-white"><i class="bi bi-search text-muted"></i></span>
                    <input type="text" name="q" value="{{ $filters['q'] ?? '' }}"
                           class="form-control"
                           placeholder="ชื่อรางวัล การแข่งขัน หรือครูผู้รับผิดชอบ">
                </div>
            </div>

            {{-- ระดับรางวัล --}}
            <div class="col-12 col-sm-6 col-md-2">
                <label class="form-label small text-muted mb-1">ระดับรางวัล</label>
                <select name="award_level" class="form-select form-select-sm">
                    <option value="">ทั้งหมด</option>
                    @foreach (\App\Models\Award::ALLOWED_AWARD_LEVELS as $level)
                        <option value="{{ $level }}"
                            @selected(($filters['award_level'] ?? '') === $level)>
                            {{ \App\Models\Award::LEVEL_LABELS[$level] }}
                        </option>
                    @endforeach
                </select>
            </div>

            {{-- สถานะ --}}
            <div class="col-12 col-sm-6 col-md-2">
                <label class="form-label small text-muted mb-1">สถานะ</label>
                <select name="status" class="form-select form-select-sm">
                    <option value="">ทั้งหมด</option>
                    @foreach ($statusLabels as $value => $label)
                        <option value="{{ $value }}"
                            @selected(($filters['status'] ?? '') === $value)>
                            {{ $label }}
                        </option>
                    @endforeach
                </select>
            </div>

            {{-- ปุ่ม --}}
            <div class="col-auto d-flex gap-2">
                <button type="submit" class="btn btn-primary btn-sm">
                    <i class="bi bi-search me-1"></i>ค้นหา
                </button>
                <a href="{{ route('awards.school.index', ['academic_year_id' => optional($selectedYear)->id]) }}"
                   class="btn btn-outline-secondary btn-sm">
                    ล้างตัวกรอง
                </a>
            </div>
        </form>
    </div>

    {{-- ตารางผลลัพธ์ --}}
    <div class="card shadow-sm overflow-hidden">
        @if ($awards->total() > 0)
            <div class="px-3 pt-3 pb-1 text-muted small">
                แสดง {{ number_format($awards->firstItem()) }}–{{ number_format($awards->lastItem()) }}
                จากทั้งหมด <strong>{{ number_format($awards->total()) }}</strong> รายการ
            </div>
        @endif

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="text-center" style="width:3.5rem">ลำดับ</th>
                        <th>ชื่อรางวัล</th>
                        <th class="d-none d-lg-table-cell" style="width:9rem">ระดับ</th>
                        <th class="d-none d-md-table-cell" style="width:8rem">วันที่รับรางวัล</th>
                        <th style="width:8rem">สถานะ</th>
                        <th class="text-end" style="width:7rem">การดำเนินการ</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($awards as $award)
                        @php $offset = ($awards->currentPage() - 1) * $awards->perPage(); @endphp
                        <tr>
                            <td class="text-center text-muted small">{{ $offset + $loop->iteration }}</td>
                            <td>
                                <div class="fw-semibold">{{ $award->title }}</div>
                                @if ($award->competition_name)
                                    <div class="small text-muted">{{ $award->competition_name }}</div>
                                @endif
                                <div class="d-lg-none mt-1">
                                    <span class="badge text-bg-light border small">{{ $award->award_level_label }}</span>
                                </div>
                            </td>
                            <td class="d-none d-lg-table-cell">
                                <span class="badge text-bg-light border">{{ $award->award_level_label }}</span>
                            </td>
                            <td class="d-none d-md-table-cell text-muted small">
                                {{ $award->award_date
                                    ? $award->award_date->format('d/m/').($award->award_date->year + 543)
                                    : '—' }}
                            </td>
                            <td>
                                <span class="badge {{ $statusBadgeClass[$award->status] ?? 'text-bg-light border' }}">
                                    {{ $statusLabels[$award->status] ?? $award->status }}
                                </span>
                            </td>
                            <td class="text-end">
                                <a href="{{ route('awards.school.show', $award) }}"
                                   class="btn btn-sm btn-outline-primary"
                                   title="ดูรายละเอียด">
                                    <i class="bi bi-eye"></i>
                                    <span class="d-none d-xl-inline ms-1">ดูข้อมูล</span>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center text-muted py-5">
                                <i class="bi bi-inbox fs-2 d-block mb-2 opacity-50"></i>
                                ไม่พบข้อมูลรางวัลสถานศึกษา
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($awards->hasPages())
            <div class="px-3 py-2">
                {{ $awards->links() }}
            </div>
        @endif
    </div>

@endsection
