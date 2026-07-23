@extends('layouts.app')

@section('title', 'แก้ไขรางวัลนักเรียน')

@section('content')
    <div class="d-flex align-items-center justify-content-between mb-4">
        <h1 class="h4 fw-semibold mb-0">แก้ไขรางวัลนักเรียน</h1>
        <a href="{{ route('awards.students.show', $award) }}" class="btn btn-outline-secondary">ย้อนกลับ</a>
    </div>

    <form method="POST" action="{{ route('awards.students.update', $award) }}"
          id="studentAwardForm" enctype="multipart/form-data" data-submit-loading>
        @csrf
        @method('PUT')

        @include('awards.students._fields')

        @include('awards.partials._form_attachment_upload', [
            'award'            => $award,
            'docFieldName'     => 'certificates',
            'docLabel'         => 'เกียรติบัตร / หลักฐาน',
            'maxDocs'          => 10,
            'downloadRouteName' => 'awards.students.attachments.download',
            'destroyRouteName'  => 'awards.students.attachments.destroy',
            'canManage'         => true,
        ])

        {{-- ปุ่มดำเนินการ --}}
        <div class="card">
            <div class="card-body d-flex justify-content-end gap-2">
                <a href="{{ route('awards.students.show', $award) }}" class="btn btn-outline-secondary">ยกเลิก</a>
                <button type="submit" class="btn btn-primary" data-submit-button>
                    <span data-submit-label><i class="bi bi-check-lg"></i> บันทึกการแก้ไข</span>
                    <span class="d-none" data-submit-spinner>
                        <span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>
                        กำลังบันทึก...
                    </span>
                </button>
            </div>
        </div>
    </form>

    @include('awards.partials._student_picker_modal')
    @include('awards.partials._personnel_picker_modal')
@endsection
