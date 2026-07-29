@extends('layouts.app')

@section('title', 'แก้ไขรางวัลนักเรียน')

@section('content')
<div class="student-award-form-page">
    <header class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4">
        <div>
            <nav aria-label="breadcrumb" class="mb-1">
                <ol class="breadcrumb mb-0 small">
                    <li class="breadcrumb-item">
                        <a href="{{ route('awards.students.index') }}" class="text-decoration-none">รางวัลนักเรียน</a>
                    </li>
                    <li class="breadcrumb-item">
                        <a href="{{ route('awards.students.show', $award) }}" class="text-decoration-none">
                            {{ Str::limit($award->title, 30) }}
                        </a>
                    </li>
                    <li class="breadcrumb-item active" aria-current="page">แก้ไข</li>
                </ol>
            </nav>
            <h1 class="h4 fw-semibold mb-0">แก้ไขรางวัลนักเรียน</h1>
        </div>
        <a href="{{ route('awards.students.show', $award) }}" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left me-1" aria-hidden="true"></i>กลับรายละเอียด
        </a>
    </header>

    @if ($errors->any())
        <div class="alert alert-danger d-flex align-items-start gap-2 mb-4" role="alert">
            <i class="bi bi-exclamation-triangle-fill flex-shrink-0 mt-1" aria-hidden="true"></i>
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
          action="{{ route('awards.students.update', $award) }}"
          id="studentAwardForm"
          enctype="multipart/form-data"
          data-submit-loading>
        @csrf
        @method('PUT')

        @include('awards.students._fields')

        @include('awards.partials._form_attachment_upload', [
            'award' => $award,
            'docFieldName' => 'certificates',
            'docLabel' => 'เกียรติบัตร / หลักฐาน',
            'maxDocs' => 10,
            'downloadRouteName' => 'awards.students.attachments.download',
            'destroyRouteName' => 'awards.students.attachments.destroy',
            'canManage' => true,
            'showClosedYearReason' => true,
        ])

        <div class="student-award-form-actions">
            <div class="d-flex gap-2 ms-auto">
                <a href="{{ route('awards.students.show', $award) }}" class="btn btn-outline-secondary">ยกเลิก</a>
                <button type="submit" class="btn btn-primary px-4" data-submit-button>
                    <span data-submit-label>
                        <i class="bi bi-check-lg me-1" aria-hidden="true"></i>บันทึกการแก้ไข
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

@include('awards.partials._student_picker_modal')
@include('awards.partials._personnel_picker_modal')
@endsection
