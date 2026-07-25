@extends('layouts.app')

@section('title', 'เพิ่มรางวัลสถานศึกษา')

@section('content')
<div class="school-award-form-page">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4">
        <div>
            <nav aria-label="breadcrumb" class="mb-1">
                <ol class="breadcrumb mb-0 small">
                    <li class="breadcrumb-item">
                        <a href="{{ route('awards.school.index') }}" class="text-decoration-none">รางวัลสถานศึกษา</a>
                    </li>
                    <li class="breadcrumb-item active" aria-current="page">เพิ่มรางวัลใหม่</li>
                </ol>
            </nav>
            <h1 class="h4 fw-semibold mb-0">เพิ่มรางวัลสถานศึกษา</h1>
        </div>
        <a href="{{ route('awards.school.index') }}" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left me-1" aria-hidden="true"></i>กลับรายการ
        </a>
    </div>

    @if ($errors->any())
        <div class="alert alert-danger d-flex align-items-start gap-2 mb-4">
            <i class="bi bi-exclamation-triangle-fill flex-shrink-0 mt-1"></i>
            <div>
                <div class="fw-semibold mb-1">กรุณาตรวจสอบข้อมูลที่กรอก</div>
                <ul class="mb-0 ps-3">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        </div>
    @endif

    <form method="POST"
          action="{{ route('awards.school.store') }}"
          id="schoolAwardForm"
          enctype="multipart/form-data"
          data-submit-loading>
        @csrf

        @include('awards.school._fields', ['award' => null])

        @include('awards.school._attachment_fields', ['award' => null])

        <div class="school-award-form-actions">
            <span class="text-muted small d-none d-md-inline">
                <i class="bi bi-check-circle me-1" aria-hidden="true"></i>บันทึกแล้วใช้งานได้ทันที
            </span>
            <div class="d-flex gap-2 ms-auto">
                <a href="{{ route('awards.school.index') }}" class="btn btn-outline-secondary">ยกเลิก</a>
                <button type="submit" class="btn btn-primary px-4" data-submit-button>
                    <span data-submit-label>
                        <i class="bi bi-floppy me-1" aria-hidden="true"></i>บันทึกข้อมูล
                    </span>
                    <span class="d-none" data-submit-spinner>
                        <span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>
                        กำลังบันทึก...
                    </span>
                </button>
            </div>
        </div>
    </form>
</div>

@include('awards.partials._personnel_picker_modal')
@endsection
