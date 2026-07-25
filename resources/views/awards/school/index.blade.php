@extends('layouts.app')

@section('title', 'รางวัลสถานศึกษา')

@section('content')
<div class="school-award-index-page">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4">
        <h1 class="h4 fw-semibold mb-0">รางวัลสถานศึกษา</h1>
        @can('awards.school.manage-all')
            <a href="{{ route('awards.school.create') }}" class="btn btn-primary d-flex align-items-center gap-2">
                <i class="bi bi-plus-lg" aria-hidden="true"></i>
                <span>เพิ่มรางวัลสถานศึกษา</span>
            </a>
        @endcan
    </div>

    @if ($errors->any())
        <div class="alert alert-danger py-2 mb-3" role="alert">
            {{ $errors->first() }}
        </div>
    @endif

    <section class="school-award-filter card shadow-sm p-3 mb-3"
             id="schoolAwardSearchRoot"
             data-search-url="{{ route('awards.school.index') }}"
             data-form-id="schoolAwardFilterForm"
             data-results-id="schoolAwardTableContainer"
             data-status-id="schoolAwardSearchStatus"
             data-query-id="schoolAwardFilterQuery"
             data-clear-id="schoolAwardClearQuery"
             data-field-map='{"q":"schoolAwardFilterQuery","academic_year_id":"schoolAwardAcademicYear","award_level":"schoolAwardLevel"}'
             data-change-fields="schoolAwardAcademicYear,schoolAwardLevel"
             aria-label="ตัวกรองรางวัลสถานศึกษา">
        <form method="GET"
              action="{{ route('awards.school.index') }}"
              id="schoolAwardFilterForm"
              class="row g-3 align-items-end">
            <div class="col-12 col-sm-6 col-lg-3">
                <label for="schoolAwardAcademicYear" class="form-label small text-muted mb-1">ปีการศึกษา</label>
                <select name="academic_year_id"
                        id="schoolAwardAcademicYear"
                        class="form-select">
                    @foreach ($academicYears as $year)
                        <option value="{{ $year->id }}" @selected(optional($selectedYear)->id === $year->id)>
                            พ.ศ. {{ $year->year_be }} @if ($year->isClosed()) (ปิดแล้ว) @endif
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="col-12 col-lg-5">
                <label for="schoolAwardFilterQuery" class="form-label small text-muted mb-1">ชื่อรางวัล</label>
                <div class="input-group">
                    <span class="input-group-text bg-white" aria-hidden="true">
                        <i class="bi bi-search text-muted"></i>
                    </span>
                    <input type="search"
                           name="q"
                           id="schoolAwardFilterQuery"
                           value="{{ $filters['q'] ?? '' }}"
                           class="form-control"
                           maxlength="255"
                           placeholder="ค้นหาจากชื่อรางวัล"
                           autocomplete="off">
                    <button type="button"
                            class="btn btn-outline-secondary d-none"
                            id="schoolAwardClearQuery"
                            title="ล้างชื่อรางวัล"
                            aria-label="ล้างชื่อรางวัล">
                        <i class="bi bi-x-lg" aria-hidden="true"></i>
                    </button>
                </div>
            </div>

            <div class="col-12 col-sm-6 col-lg-3">
                <label for="schoolAwardLevel" class="form-label small text-muted mb-1">ระดับรางวัล</label>
                <select name="award_level"
                        id="schoolAwardLevel"
                        class="form-select">
                    <option value="">ทุกระดับ</option>
                    @foreach (\App\Models\Award::ALLOWED_AWARD_LEVELS as $level)
                        <option value="{{ $level }}" @selected(($filters['award_level'] ?? '') === $level)>
                            {{ \App\Models\Award::LEVEL_LABELS[$level] }}
                        </option>
                    @endforeach
                </select>
            </div>

            <div class="col-12 col-lg-1 d-flex justify-content-end">
                <a href="{{ route('awards.school.index', ['academic_year_id' => optional($selectedYear)->id]) }}"
                   class="btn btn-outline-secondary school-award-filter-reset"
                   title="ล้างตัวกรอง"
                   aria-label="ล้างตัวกรอง">
                    <i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i>
                </a>
                <noscript>
                    <button type="submit" class="btn btn-primary ms-2">ค้นหา</button>
                </noscript>
            </div>
        </form>

        <div id="schoolAwardSearchStatus"
             class="school-award-search-status small text-muted d-none"
             role="status"
             aria-live="polite"
             aria-atomic="true"></div>
    </section>

    <section class="card shadow-sm overflow-hidden"
             id="schoolAwardTableContainer"
             aria-live="polite">
        @include('awards.school._list', ['awards' => $awards])
    </section>
</div>
@endsection
