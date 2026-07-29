@extends('layouts.app')

@section('title', 'ข้อมูลสถานศึกษา')

@section('content')
    <div data-live-filter data-live-filter-results="schoolResults">
        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4">
            <h1 class="h4 fw-semibold mb-0">ข้อมูลสถานศึกษา</h1>
            @can('schools.manage')
                <a href="{{ route('settings.schools.create') }}" class="btn btn-primary d-flex align-items-center gap-2">
                    <i class="bi bi-plus-lg" aria-hidden="true"></i>
                    <span>เพิ่มสถานศึกษา</span>
                </a>
            @endcan
        </div>

        <form method="GET" action="{{ route('settings.schools.index') }}" class="live-filter-bar mb-3"
              role="search" data-live-filter-form>
            <div class="row g-2 align-items-end">
                <div class="col-12 col-lg-7">
                    <label for="school-search" class="form-label">ค้นหาสถานศึกษา</label>
                    <div class="live-filter-search-control">
                        <i class="bi bi-search" aria-hidden="true"></i>
                        <input type="search" id="school-search" name="q" value="{{ $search }}"
                               class="form-control" maxlength="100" autocomplete="off"
                               placeholder="ชื่อ รหัส ชื่อย่อ หรือสังกัด"
                               data-live-filter-query data-live-filter-primary-query>
                        <button type="button" class="live-filter-clear-query {{ $search === '' ? 'd-none' : '' }}"
                                data-live-filter-clear-query title="ล้างคำค้นหา" aria-label="ล้างคำค้นหา">
                            <i class="bi bi-x-lg" aria-hidden="true"></i>
                        </button>
                    </div>
                </div>
                <div class="col-6 col-lg-3">
                    <label for="school-status-filter" class="form-label">สถานะ</label>
                    <select id="school-status-filter" name="status" class="form-select" data-live-filter-control>
                        <option value="">ทั้งหมด</option>
                        <option value="active" @selected($status === 'active')>เปิดใช้งาน</option>
                        <option value="inactive" @selected($status === 'inactive')>ปิดใช้งาน</option>
                    </select>
                </div>
                <div class="col-6 col-lg-2 live-filter-actions">
                    <button type="button"
                            class="btn btn-outline-secondary {{ $search === '' && $status === '' ? 'd-none' : '' }}"
                            data-live-filter-clear>
                        <i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i>
                        <span>ล้างตัวกรอง</span>
                    </button>
                    <noscript>
                        <button type="submit" class="btn btn-primary">ค้นหา</button>
                    </noscript>
                </div>
            </div>
            <div class="live-filter-feedback">
                <span data-live-filter-status role="status" aria-live="polite" aria-atomic="true">
                    {{ $schools->total() > 0 ? 'พบ '.number_format($schools->total()).' รายการ' : 'ไม่พบรายการที่ตรงกับตัวกรอง' }}
                </span>
            </div>
        </form>

        <section id="schoolResults" class="card overflow-hidden" data-live-filter-results
                 data-result-count="{{ $schools->total() }}" aria-live="polite">
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="text-center" style="width:3rem">ลำดับ</th>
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
                                            <img src="{{ $school->logo_url }}" alt="โลโก้ {{ $school->name_th }}"
                                                 class="rounded" style="width:32px;height:32px;object-fit:cover;">
                                        @endif
                                        <div class="min-w-0">
                                            <div class="fw-semibold text-break">{{ $school->name_th }}</div>
                                            @if ($school->short_name)
                                                <div class="small text-muted text-break">{{ $school->short_name }}</div>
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
                                       title="ดูรายละเอียด" aria-label="ดูรายละเอียด {{ $school->name_th }}">
                                        <i class="bi bi-eye" aria-hidden="true"></i>
                                        <span class="d-none d-xl-inline ms-1">ดูข้อมูล</span>
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center text-muted py-5">
                                    <i class="bi bi-building-x fs-2 d-block mb-2 opacity-50" aria-hidden="true"></i>
                                    ไม่พบข้อมูลสถานศึกษา
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($schools->hasPages())
                <div class="px-3 py-2 border-top">
                    {{ $schools->links() }}
                </div>
            @endif
        </section>
    </div>
@endsection
