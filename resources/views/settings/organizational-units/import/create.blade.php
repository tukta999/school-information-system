@extends('layouts.app')

@section('title', 'นำเข้ากลุ่มสาระ/งาน/ฝ่าย')

@section('content')
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4">
        <div class="d-flex align-items-center gap-2">
            <a href="{{ route('settings.organizational-units.index') }}" class="btn btn-link text-decoration-none p-0"
               title="กลับ" aria-label="กลับ">
                <i class="bi bi-arrow-left" aria-hidden="true"></i>
            </a>
            <h1 class="h4 fw-semibold mb-0">นำเข้ากลุ่มสาระ/งาน/ฝ่าย</h1>
        </div>
        <a href="{{ route('settings.organizational-units.import.template') }}" class="btn btn-outline-primary">
            <i class="bi bi-file-earmark-excel" aria-hidden="true"></i>
            <span>ดาวน์โหลดแม่แบบ Excel</span>
        </a>
    </div>

    <div class="card p-4">
        <form method="POST" action="{{ route('settings.organizational-units.import.upload') }}" enctype="multipart/form-data">
            @csrf
            <label for="organizational-unit-import-file" class="form-label">ไฟล์ Excel</label>
            <input type="file" id="organizational-unit-import-file" name="file" accept=".xlsx"
                   class="form-control @error('file') is-invalid @enderror" required>
            <div class="form-text">รองรับไฟล์ .xlsx ขนาดไม่เกิน {{ config('uploads.max_size_mb.document', 5) }} MB และไม่เกิน 1,000 รายการต่อครั้ง</div>
            @error('file') <div class="invalid-feedback">{{ $message }}</div> @enderror

            <div class="d-flex flex-wrap gap-2 mt-4">
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-upload" aria-hidden="true"></i>
                    <span>อัปโหลดและตรวจสอบ</span>
                </button>
                <a href="{{ route('settings.organizational-units.index') }}" class="btn btn-outline-secondary">ยกเลิก</a>
            </div>
        </form>
    </div>
@endsection
