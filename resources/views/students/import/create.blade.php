@extends('layouts.app')

@section('title', 'นำเข้าข้อมูลนักเรียน')

@section('content')
    <div class="d-flex align-items-center justify-content-between mb-4">
        <h1 class="h4 fw-semibold mb-0">นำเข้าข้อมูลนักเรียนจากไฟล์ Excel/CSV</h1>
        <a href="{{ route('students.import-history.index') }}" class="btn btn-outline-secondary">ประวัติการนำเข้า</a>
    </div>

    <div class="card p-4 mb-3">
        <h2 class="h6 fw-semibold mb-3">ขั้นตอนการนำเข้า</h2>
        <ol class="mb-0">
            <li>อัปโหลดไฟล์ (ขั้นตอนนี้)</li>
            <li>ตรวจสอบข้อมูลก่อนบันทึกจริง (Preview)</li>
            <li>ยืนยันการนำเข้า (Confirm)</li>
        </ol>
    </div>

    <div class="card p-4 mb-3">
        <h2 class="h6 fw-semibold mb-3">ดาวน์โหลดแม่แบบ</h2>
        <div class="d-flex gap-2">
            <a href="{{ route('students.import.template', 'xlsx') }}" class="btn btn-outline-primary">
                <i class="bi bi-file-earmark-excel"></i> แม่แบบ .xlsx
            </a>
            <a href="{{ route('students.import.template', 'csv') }}" class="btn btn-outline-primary">
                <i class="bi bi-file-earmark-text"></i> แม่แบบ .csv
            </a>
        </div>
    </div>

    <div class="card p-4">
        <form method="POST" action="{{ route('students.import.store') }}" enctype="multipart/form-data">
            @csrf
            <div class="row g-3">
                <div class="col-12 col-md-4">
                    <label class="form-label">ปีการศึกษา</label>
                    <select name="academic_year_id" class="form-select @error('academic_year_id') is-invalid @enderror" required>
                        @foreach ($academicYears as $year)
                            <option value="{{ $year->id }}" @selected(old('academic_year_id') == $year->id)>
                                พ.ศ. {{ $year->year_be }} @if ($year->isClosed()) (ปิดแล้ว) @endif
                            </option>
                        @endforeach
                    </select>
                    @error('academic_year_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-12 col-md-8">
                    <label class="form-label">ไฟล์ (.xlsx หรือ .csv ขนาดไม่เกิน 10 MB)</label>
                    <input type="file" name="file" accept=".xlsx,.csv" class="form-control @error('file') is-invalid @enderror" required>
                    @error('file') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
            </div>
            <button type="submit" class="btn btn-primary mt-3">
                <i class="bi bi-upload"></i> อัปโหลดและตรวจสอบ
            </button>
        </form>
    </div>
@endsection
