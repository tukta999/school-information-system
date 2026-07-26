@extends('layouts.app')

@section('title', 'แก้ไขข้อมูลบุคลากร')

@section('content')
<div class="personnel-form-page">
    <header class="personnel-page-header mb-4">
        <div class="min-w-0">
            <nav aria-label="breadcrumb" class="mb-1">
                <ol class="breadcrumb mb-0 small">
                    <li class="breadcrumb-item">
                        <a href="{{ route('settings.personnel.index') }}">จัดการบุคลากร</a>
                    </li>
                    <li class="breadcrumb-item active" aria-current="page">แก้ไข</li>
                </ol>
            </nav>
            <h1 class="h4 fw-semibold mb-0">แก้ไขข้อมูลบุคลากร</h1>
            <div class="text-muted small mt-1 text-break">
                {{ $personnel->staff_code }} · {{ $personnel->prefix }}{{ $personnel->first_name_th }} {{ $personnel->last_name_th }}
            </div>
        </div>
        <a href="{{ route('settings.personnel.index') }}" class="btn btn-outline-secondary flex-shrink-0">
            <i class="bi bi-arrow-left me-1" aria-hidden="true"></i>กลับรายการ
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

    <form method="POST" action="{{ route('settings.personnel.update', $personnel) }}" enctype="multipart/form-data"
          data-submit-loading data-personnel-form data-today="{{ today()->toDateString() }}">
        @csrf
        @method('PUT')
        @include('settings.personnel._form')

        <div class="personnel-form-actions">
            <span class="text-muted small d-none d-md-inline">
                <i class="bi bi-shield-check me-1" aria-hidden="true"></i>การเปลี่ยนแปลงจะมีผลเมื่อบันทึก
            </span>
            <div class="d-flex gap-2 ms-auto">
                <a href="{{ route('settings.personnel.index') }}" class="btn btn-outline-secondary">ยกเลิก</a>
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
@endsection
