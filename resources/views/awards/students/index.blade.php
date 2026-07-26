@extends('layouts.app')

@section('title', 'รางวัลนักเรียน')

@section('content')
<div class="student-award-index-page">
    <header class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4">
        <h1 class="h4 fw-semibold mb-0">รางวัลนักเรียน</h1>
        @can('awards.students.manage-own')
            <a href="{{ route('awards.students.create') }}" class="btn btn-primary d-flex align-items-center gap-2">
                <i class="bi bi-plus-lg" aria-hidden="true"></i>
                <span>เพิ่มรางวัลนักเรียน</span>
            </a>
        @endcan
    </header>

    @if ($errors->any())
        <div class="alert alert-danger py-2 mb-3" role="alert">
            {{ $errors->first() }}
        </div>
    @endif

    <section class="student-award-filter card shadow-sm p-3 mb-3"
             id="studentAwardSearchRoot"
             data-search-url="{{ route('awards.students.index') }}"
             data-form-id="studentAwardFilterForm"
             data-results-id="awardsTableContainer"
             data-status-id="searchStatusMessage"
             data-query-id="filterQuery"
             data-clear-id="clearQueryBtn"
             data-field-map='{"q":"filterQuery","academic_year_id":"filterAcademicYear","organizational_unit_id":"filterOrgUnit","award_level":"filterAwardLevel","per_page":"filterPerPage"}'
             data-change-fields="filterAcademicYear,filterOrgUnit,filterAwardLevel,filterPerPage"
             aria-label="ตัวกรองรางวัลนักเรียน">
        <form method="GET"
              action="{{ route('awards.students.index') }}"
              id="studentAwardFilterForm"
              class="row g-3 align-items-end">
            <div class="col-12 col-sm-6 col-xl-2">
                <label for="filterAcademicYear" class="form-label small text-muted mb-1">ปีการศึกษา</label>
                <select name="academic_year_id" id="filterAcademicYear" class="form-select">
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

            <div class="col-12 col-lg-6 col-xl-4">
                <label for="filterQuery" class="form-label small text-muted mb-1">ค้นหา</label>
                <div class="input-group">
                    <span class="input-group-text bg-white" aria-hidden="true">
                        <i class="bi bi-search text-muted"></i>
                    </span>
                    <input type="search"
                           name="q"
                           id="filterQuery"
                           value="{{ $filters['q'] ?? '' }}"
                           class="form-control"
                           maxlength="255"
                           placeholder="ชื่อรางวัล การแข่งขัน นักเรียน หรือครู"
                           autocomplete="off">
                    <button type="button"
                            class="btn btn-outline-secondary d-none"
                            id="clearQueryBtn"
                            title="ล้างการค้นหา"
                            aria-label="ล้างการค้นหา">
                        <i class="bi bi-x-lg" aria-hidden="true"></i>
                    </button>
                </div>
            </div>

            <div class="col-12 col-sm-6 col-lg-4 col-xl-2">
                <label for="filterOrgUnit" class="form-label small text-muted mb-1">กลุ่มสาระ / งาน / ฝ่าย</label>
                <select name="organizational_unit_id" id="filterOrgUnit" class="form-select">
                    <option value="">ทั้งหมด</option>
                    @foreach ($organizationalUnits as $unit)
                        <option value="{{ $unit->id }}"
                                @selected((int) ($filters['organizational_unit_id'] ?? 0) === $unit->id)>
                            {{ $unit->name_th }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="col-12 col-sm-6 col-lg-4 col-xl-2">
                <label for="filterAwardLevel" class="form-label small text-muted mb-1">ระดับรางวัล</label>
                <select name="award_level" id="filterAwardLevel" class="form-select">
                    <option value="">ทุกระดับ</option>
                    @foreach (\App\Models\Award::ALLOWED_AWARD_LEVELS as $level)
                        <option value="{{ $level }}"
                                @selected(($filters['award_level'] ?? '') === $level)>
                            {{ \App\Models\Award::LEVEL_LABELS[$level] }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="col-8 col-sm-6 col-lg-3 col-xl-1">
                <label for="filterPerPage" class="form-label small text-muted mb-1">แสดง</label>
                <select name="per_page" id="filterPerPage" class="form-select">
                    @foreach ([10, 20, 50] as $n)
                        <option value="{{ $n }}" @selected($perPage === $n)>{{ $n }}</option>
                    @endforeach
                </select>
            </div>

            <div class="col-4 col-sm-6 col-lg-1 d-flex justify-content-end ms-lg-auto ms-xl-0">
                <a href="{{ route('awards.students.index') }}"
                   class="btn btn-outline-secondary student-award-filter-reset"
                   title="ล้างตัวกรอง"
                   aria-label="ล้างตัวกรอง">
                    <i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i>
                </a>
                <noscript>
                    <button type="submit" class="btn btn-primary ms-2">ค้นหา</button>
                </noscript>
            </div>
        </form>

        <div id="searchStatusMessage"
             class="student-award-search-status small text-muted d-none"
             role="status"
             aria-live="polite"
             aria-atomic="true"></div>
    </section>

    <section class="card shadow-sm overflow-hidden"
             id="awardsTableContainer"
             aria-live="polite">
        @include('awards.students._list', ['awards' => $awards, 'filters' => $filters])
    </section>
</div>
@endsection
