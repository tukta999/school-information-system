@extends('layouts.app')

@section('title', 'รางวัลนักเรียน')

@section('content')
    {{-- Header --}}
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4">
        <h1 class="h4 fw-semibold mb-0">รางวัลนักเรียน</h1>
        @can('awards.students.manage-own')
            <a href="{{ route('awards.students.create') }}" class="btn btn-primary d-flex align-items-center gap-2">
                <i class="bi bi-plus-lg"></i>
                <span>เพิ่มรางวัลนักเรียน</span>
            </a>
        @endcan
    </div>

    {{-- แถบกรอง (fallback GET form — ใช้งานได้แม้ JS ปิด) --}}
    <div class="card p-3 mb-3"
         id="studentAwardSearchRoot"
         data-search-url="{{ route('awards.students.index') }}">

        <form method="GET"
              action="{{ route('awards.students.index') }}"
              id="studentAwardFilterForm"
              class="row g-2 align-items-end">

            {{-- ปีการศึกษา --}}
            <div class="col-12 col-sm-6 col-md-3 col-lg-3">
                <label class="form-label small text-muted mb-1">ปีการศึกษา</label>
                <select name="academic_year_id" id="filterAcademicYear" class="form-select form-select-sm">
                    <option value="all" @selected($showAllYears)>ทุกปีการศึกษา</option>
                    @foreach ($academicYears as $year)
                        <option value="{{ $year->id }}"
                                @selected(optional($selectedYear)->id === $year->id)>
                            พ.ศ. {{ $year->year_be }}
                            @if ($year->isClosed()) (ปิดแล้ว) @endif
                        </option>
                    @endforeach
                </select>
            </div>

            {{-- ช่องค้นหาหลัก --}}
            <div class="col-12 col-sm-12 col-md-5 col-lg-4">
                <label class="form-label small text-muted mb-1">ค้นหา</label>
                <div class="input-group input-group-sm">
                    <span class="input-group-text bg-white"><i class="bi bi-search text-muted"></i></span>
                    <input type="text"
                           name="q"
                           id="filterQuery"
                           value="{{ $filters['q'] ?? '' }}"
                           class="form-control"
                           placeholder="ชื่อแข่งขัน รางวัล นักเรียน ครู หรือกลุ่มสาระ"
                           autocomplete="off">
                    <button type="button"
                            class="btn btn-outline-secondary d-none"
                            id="clearQueryBtn"
                            title="ล้างการค้นหา"
                            aria-label="ล้างการค้นหา">
                        <i class="bi bi-x"></i>
                    </button>
                </div>
            </div>

            {{-- กลุ่มสาระ / กลุ่มงาน / งาน --}}
            <div class="col-12 col-sm-6 col-md-4 col-lg-3">
                <label class="form-label small text-muted mb-1">กลุ่มสาระ / กลุ่มงาน</label>
                <select name="organizational_unit_id" id="filterOrgUnit" class="form-select form-select-sm">
                    <option value="">ทั้งหมด</option>
                    @foreach ($organizationalUnits as $unit)
                        <option value="{{ $unit->id }}"
                                @selected((int)($filters['organizational_unit_id'] ?? 0) === $unit->id)>
                            {{ $unit->name_th }}
                        </option>
                    @endforeach
                </select>
            </div>

            {{-- ระดับรางวัล --}}
            <div class="col-12 col-sm-6 col-md-3 col-lg-2">
                <label class="form-label small text-muted mb-1">ระดับรางวัล</label>
                <select name="award_level" id="filterAwardLevel" class="form-select form-select-sm">
                    <option value="">ทั้งหมด</option>
                    @foreach (\App\Models\Award::ALLOWED_AWARD_LEVELS as $level)
                        <option value="{{ $level }}"
                                @selected(($filters['award_level'] ?? '') === $level)>
                            {{ \App\Models\Award::LEVEL_LABELS[$level] }}
                        </option>
                    @endforeach
                </select>
            </div>

            {{-- จำนวนรายการต่อหน้า --}}
            <div class="col-auto">
                <label class="form-label small text-muted mb-1">แสดง</label>
                <select name="per_page" id="filterPerPage" class="form-select form-select-sm" style="width:auto">
                    @foreach ([10, 20, 50] as $n)
                        <option value="{{ $n }}" @selected($perPage === $n)>{{ $n }} รายการ</option>
                    @endforeach
                </select>
            </div>

            {{-- ปุ่มค้นหาและล้างตัวกรอง --}}
            <div class="col-auto d-flex gap-2 align-items-end ms-sm-auto">
                <button type="submit" class="btn btn-primary btn-sm">
                    <i class="bi bi-search me-1"></i>ค้นหา
                </button>
                <a href="{{ route('awards.students.index') }}"
                   class="btn btn-outline-secondary btn-sm">
                    ล้างตัวกรอง
                </a>
            </div>
        </form>

        {{-- สถานะการค้นหา (แสดงเฉพาะตอน JS ทำงาน) --}}
        <div id="searchStatusMessage"
             class="mt-2 small text-muted d-none"
             aria-live="polite"
             aria-atomic="true"></div>
    </div>

    {{-- ผลลัพธ์ — JS จะ replace innerHTML ทั้งก้อนนี้เมื่อค้นหา --}}
    <div class="card overflow-hidden" id="awardsTableContainer">
        @include('awards.students._list', ['awards' => $awards, 'filters' => $filters])
    </div>
@endsection
