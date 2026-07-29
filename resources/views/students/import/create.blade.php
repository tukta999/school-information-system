@extends('layouts.app')

@section('title', 'นำเข้าข้อมูลนักเรียน')

@section('content')
    @php($hasWritableYears = ! empty($writableYearIds))

    <div class="d-flex align-items-center justify-content-between mb-4">
        <h1 class="h4 fw-semibold mb-0">นำเข้าข้อมูลนักเรียน</h1>
        <a href="{{ route('students.import-history.index') }}" class="btn btn-outline-secondary">
            <i class="bi bi-clock-history" aria-hidden="true"></i> ประวัติการนำเข้า
        </a>
    </div>

    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
        <h2 class="h6 fw-semibold mb-0">แม่แบบข้อมูลนักเรียน</h2>
        <div class="d-flex flex-wrap gap-2">
            <a href="{{ route('students.import.template', 'xlsx') }}" class="btn btn-outline-primary">
                <i class="bi bi-file-earmark-excel"></i> แม่แบบ .xlsx
            </a>
            <a href="{{ route('students.import.template', 'csv') }}" class="btn btn-outline-primary">
                <i class="bi bi-file-earmark-text"></i> แม่แบบ .csv
            </a>
        </div>
    </div>

    @unless ($hasWritableYears)
        <div class="alert alert-warning" role="alert">
            ไม่มีปีการศึกษาที่เปิดให้บันทึกข้อมูลในขณะนี้
        </div>
    @endunless

    <div class="card p-4">
        <form method="POST" action="{{ route('students.import.store') }}" enctype="multipart/form-data">
            @csrf
            <fieldset @disabled(! $hasWritableYears)>
                <div class="row g-3">
                    <div class="col-12 col-md-4">
                        <label class="form-label" for="import_academic_year_id">ปีการศึกษา</label>
                        <select id="import_academic_year_id" name="academic_year_id"
                            class="form-select @error('academic_year_id') is-invalid @enderror" required>
                            <option value="">-- เลือกปีการศึกษา --</option>
                            @foreach ($academicYears as $year)
                                @php($isWritable = in_array((int) $year->id, $writableYearIds, true))
                                <option value="{{ $year->id }}" @selected((int) $selectedYearId === (int) $year->id) @disabled(! $isWritable)>
                                    พ.ศ. {{ $year->year_be }} @if (! $isWritable) (ปิดรับข้อมูล) @endif
                                </option>
                            @endforeach
                        </select>
                        @error('academic_year_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-12 col-md-8">
                        <label class="form-label d-block">วิธีนำเข้า</label>
                        <div class="btn-group w-100" role="group" aria-label="วิธีนำเข้าข้อมูลนักเรียน">
                            @foreach (\App\Models\StudentImportBatch::IMPORT_MODE_LABELS as $mode => $label)
                                <input type="radio" class="btn-check" name="import_mode" id="import_mode_{{ $mode }}"
                                    value="{{ $mode }}" @checked(old('import_mode', \App\Models\StudentImportBatch::MODE_UPSERT) === $mode) required>
                                <label class="btn btn-outline-primary" for="import_mode_{{ $mode }}">{{ $label }}</label>
                            @endforeach
                        </div>
                        @error('import_mode') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                    </div>
                    <div class="col-12">
                        <label class="form-label" for="student_import_file">ไฟล์ .xlsx หรือ .csv</label>
                        <input type="file" id="student_import_file" name="file" accept=".xlsx,.csv"
                            class="form-control @error('file') is-invalid @enderror" required>
                        <div class="form-text">รองรับไฟล์ .xlsx หรือ .csv ขนาดไม่เกิน {{ config('uploads.max_size_mb.document', 5) }} MB</div>
                        @error('file') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                </div>
            </fieldset>

            <div class="d-flex justify-content-end mt-4">
                <button type="submit" class="btn btn-primary" @disabled(! $hasWritableYears)>
                    <i class="bi bi-upload" aria-hidden="true"></i> อัปโหลดและตรวจสอบ
                </button>
            </div>
        </form>
    </div>
@endsection
