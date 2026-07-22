@extends('layouts.app')

@section('title', 'ข้อมูลสถานศึกษา')

@section('content')

    {{-- Header --}}
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4">
        <h1 class="h4 fw-semibold mb-0">ข้อมูลสถานศึกษา</h1>
        @can('schools.manage')
            <a href="{{ route('settings.schools.create') }}" class="btn btn-primary d-flex align-items-center gap-2">
                <i class="bi bi-plus-lg"></i>
                <span>เพิ่มสถานศึกษา</span>
            </a>
        @endcan
    </div>

    {{-- ตาราง --}}
    <div class="card shadow-sm overflow-hidden">
        @if ($schools->total() > 0)
            <div class="px-3 pt-3 pb-1 text-muted small">
                แสดง {{ number_format($schools->firstItem()) }}–{{ number_format($schools->lastItem()) }}
                จากทั้งหมด <strong>{{ number_format($schools->total()) }}</strong> รายการ
            </div>
        @endif

        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th style="width:3rem">ลำดับ</th>
                        <th>ชื่อสถานศึกษา</th>
                        <th class="d-none d-lg-table-cell" style="width:10rem">รหัสสถานศึกษา</th>
                        <th class="d-none d-md-table-cell" style="width:12rem">สังกัด</th>
                        <th style="width:8rem">สถานะ</th>
                        <th class="text-end" style="width:8rem">การดำเนินการ</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($schools as $school)
                        @php $offset = ($schools->currentPage() - 1) * $schools->perPage(); @endphp
                        <tr>
                            <td class="text-center text-muted small">{{ $offset + $loop->iteration }}</td>
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    @if ($school->logo_path)
                                        <img src="{{ $school->logo_url }}" alt="Logo" class="rounded" style="width:32px;height:32px;object-fit:cover;">
                                    @endif
                                    <div>
                                        <div class="fw-semibold">{{ $school->name_th }}</div>
                                        @if ($school->short_name)
                                            <div class="small text-muted">{{ $school->short_name }}</div>
                                        @endif
                                        @if ($school->is_default)
                                            <span class="badge text-bg-primary small mt-1">สถานศึกษาหลัก</span>
                                        @endif
                                    </div>
                                </div>
                                <div class="d-lg-none mt-1 small text-muted">
                                    {{ $school->school_code ?? '—' }}
                                </div>
                            </td>
                            <td class="d-none d-lg-table-cell text-muted small">
                                {{ $school->school_code ?? '—' }}
                            </td>
                            <td class="d-none d-md-table-cell text-muted small">
                                {{ $school->affiliation ?? '—' }}
                            </td>
                            <td>
                                @if ($school->is_active)
                                    <span class="badge text-bg-success">ใช้งาน</span>
                                @else
                                    <span class="badge text-bg-secondary">ปิดใช้งาน</span>
                                @endif
                            </td>
                            <td class="text-end">
                                <a href="{{ route('settings.schools.show', $school) }}"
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
                                ไม่พบข้อมูลสถานศึกษา
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($schools->hasPages())
            <div class="px-3 py-2">
                {{ $schools->links() }}
            </div>
        @endif
    </div>

@endsection
