@extends('layouts.app')

@section('title', 'เพิ่มรางวัลสถานศึกษา')

@section('content')

    {{-- Breadcrumb / Header --}}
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
        <a href="{{ route('awards.school.index') }}" class="btn btn-outline-secondary d-flex align-items-center gap-2">
            <i class="bi bi-arrow-left"></i> กลับรายการ
        </a>
    </div>

    {{-- Validation errors summary --}}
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

        @include('awards.partials._form_attachment_upload', [
            'award'             => null,
            'docFieldName'      => 'documents',
            'docLabel'          => 'เอกสาร / หลักฐาน',
            'maxDocs'           => 5,
            'downloadRouteName' => 'awards.school.attachments.download',
            'destroyRouteName'  => 'awards.school.attachments.destroy',
            'canManage'         => true,
        ])

        {{-- ปุ่มดำเนินการ --}}
        <div class="card shadow-sm">
            <div class="card-body px-4 py-3 d-flex flex-wrap justify-content-between align-items-center gap-3">
                <p class="mb-0 text-muted small">
                    <i class="bi bi-info-circle me-1"></i>
                    รางวัลจะถูกบันทึกเป็น <strong>ร่าง</strong> ก่อน สามารถส่งอนุมัติได้ภายหลัง
                </p>
                <div class="d-flex gap-2">
                    <a href="{{ route('awards.school.index') }}" class="btn btn-outline-secondary">ยกเลิก</a>
                    <button type="submit" class="btn btn-primary px-4" data-submit-button>
                        <span data-submit-label>
                            <i class="bi bi-floppy me-1"></i> บันทึกร่าง
                        </span>
                        <span class="d-none" data-submit-spinner>
                            <span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>
                            กำลังบันทึก...
                        </span>
                    </button>
                </div>
            </div>
        </div>
    </form>

    @include('awards.partials._personnel_picker_modal')
@endsection
