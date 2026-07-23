@extends('layouts.app')

@section('title', 'รายละเอียดรางวัลสถานศึกษา')

@section('content')
@php
    $statusLabels = [
        \App\Models\Award::STATUS_DRAFT    => 'ร่าง',
        \App\Models\Award::STATUS_PENDING  => 'รอการอนุมัติ',
        \App\Models\Award::STATUS_APPROVED => 'อนุมัติแล้ว',
        \App\Models\Award::STATUS_REJECTED => 'ถูกปฏิเสธ',
    ];
    $statusBadgeClass = [
        \App\Models\Award::STATUS_DRAFT    => 'text-bg-secondary',
        \App\Models\Award::STATUS_PENDING  => 'text-bg-warning',
        \App\Models\Award::STATUS_APPROVED => 'text-bg-success',
        \App\Models\Award::STATUS_REJECTED => 'text-bg-danger',
    ];
    $statusIcon = [
        \App\Models\Award::STATUS_DRAFT    => 'bi-pencil-square',
        \App\Models\Award::STATUS_PENDING  => 'bi-hourglass-split',
        \App\Models\Award::STATUS_APPROVED => 'bi-check-circle-fill',
        \App\Models\Award::STATUS_REJECTED => 'bi-x-circle-fill',
    ];
    $thaiMonths = [
        1=>'มกราคม',2=>'กุมภาพันธ์',3=>'มีนาคม',4=>'เมษายน',
        5=>'พฤษภาคม',6=>'มิถุนายน',7=>'กรกฎาคม',8=>'สิงหาคม',
        9=>'กันยายน',10=>'ตุลาคม',11=>'พฤศจิกายน',12=>'ธันวาคม',
    ];
    $thaiDate = fn($d) => $d ? "{$d->day} {$thaiMonths[$d->month]} ".($d->year+543) : null;

    $isOwnerOrManageAll = auth()->user()->can('awards.school.manage-all')
        || ($award->created_by === auth()->id() && auth()->user()->can('awards.school.manage-own'));
    $canEditNow  = $isOwnerOrManageAll && (auth()->user()->can('awards.school.manage-all')
        || in_array($award->status, [\App\Models\Award::STATUS_DRAFT, \App\Models\Award::STATUS_REJECTED]));
    $canSubmit   = $isOwnerOrManageAll && in_array($award->status, [\App\Models\Award::STATUS_DRAFT, \App\Models\Award::STATUS_REJECTED]);
    $canReview   = auth()->user()->can('awards.school.approve') && $award->status === \App\Models\Award::STATUS_PENDING;
    $canDelete   = $isOwnerOrManageAll && in_array($award->status, [\App\Models\Award::STATUS_DRAFT, \App\Models\Award::STATUS_REJECTED]);
@endphp

    {{-- ── Header ── --}}
    <div class="d-flex flex-wrap align-items-start justify-content-between gap-3 mb-4">
        <div class="min-w-0">
            <nav aria-label="breadcrumb" class="mb-1">
                <ol class="breadcrumb mb-0 small">
                    <li class="breadcrumb-item">
                        <a href="{{ route('awards.school.index') }}" class="text-decoration-none">รางวัลสถานศึกษา</a>
                    </li>
                    <li class="breadcrumb-item active" aria-current="page">รายละเอียด</li>
                </ol>
            </nav>
            <h1 class="h4 fw-semibold mb-2 text-truncate">{{ $award->title }}</h1>
            <div class="d-flex flex-wrap align-items-center gap-2">
                <span class="badge d-flex align-items-center gap-1 {{ $statusBadgeClass[$award->status] ?? 'text-bg-secondary' }}">
                    <i class="bi {{ $statusIcon[$award->status] ?? 'bi-circle' }}"></i>
                    {{ $statusLabels[$award->status] ?? $award->status }}
                </span>
                <span class="badge text-bg-light border">{{ $award->award_level_label }}</span>
                @if ($award->academicYear->isClosed())
                    <span class="badge text-bg-secondary">
                        <i class="bi bi-lock me-1"></i>ปีการศึกษาปิดแล้ว
                    </span>
                @endif
            </div>
        </div>
        <div class="d-flex flex-wrap gap-2 flex-shrink-0">
            <a href="{{ route('awards.school.index') }}" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left me-1"></i>กลับรายการ
            </a>
            @if ($canEditNow)
                <a href="{{ route('awards.school.edit', $award) }}" class="btn btn-primary">
                    <i class="bi bi-pencil me-1"></i>แก้ไข
                </a>
            @endif
            @if ($canDelete)
                <button type="button" class="btn btn-outline-danger"
                    data-confirm-modal
                    data-confirm-title="ยืนยันการลบรางวัล"
                    data-confirm-message="ต้องการลบรางวัลสถานศึกษานี้หรือไม่"
                    data-confirm-action="{{ route('awards.school.destroy', $award) }}"
                    data-confirm-method="DELETE">
                    <i class="bi bi-trash me-1"></i>ลบ
                </button>
            @endif
        </div>
    </div>

    {{-- ── แจ้งเตือนสถานะ ── --}}
    @if ($award->status === \App\Models\Award::STATUS_REJECTED && $award->rejection_reason)
        <div class="alert alert-danger d-flex align-items-start gap-2 mb-4">
            <i class="bi bi-x-circle-fill flex-shrink-0 mt-1"></i>
            <div>
                <div class="fw-semibold mb-1">เหตุผลที่ถูกปฏิเสธ</div>
                <div>{{ $award->rejection_reason }}</div>
            </div>
        </div>
    @endif

    {{-- ── แถบดำเนินการ Workflow ── --}}
    @if ($canSubmit || $canReview)
        <div class="card shadow-sm border-primary border-opacity-25 mb-4">
            <div class="card-body px-4 py-3 d-flex flex-wrap align-items-center justify-content-between gap-3">
                <div class="text-muted small">
                    @if ($canSubmit)
                        <i class="bi bi-send me-1 text-primary"></i>พร้อมส่งให้ผู้มีอำนาจพิจารณาอนุมัติ
                    @elseif ($canReview)
                        <i class="bi bi-hourglass-split me-1 text-warning"></i>รอการพิจารณาจากท่าน
                    @endif
                </div>
                <div class="d-flex flex-wrap gap-2">
                    @if ($canSubmit)
                        <button type="button" class="btn btn-primary"
                            data-confirm-modal
                            data-confirm-title="ยืนยันการส่งอนุมัติ"
                            data-confirm-message="ต้องการส่งรางวัลสถานศึกษานี้เพื่อรออนุมัติหรือไม่"
                            data-confirm-action="{{ route('awards.school.submit', $award) }}"
                            data-confirm-method="POST">
                            <i class="bi bi-send me-1"></i>ส่งอนุมัติ
                        </button>
                    @endif
                    @if ($canReview)
                        <button type="button" class="btn btn-success"
                            data-confirm-modal
                            data-confirm-title="ยืนยันการอนุมัติ"
                            data-confirm-message="ต้องการอนุมัติรางวัลสถานศึกษานี้หรือไม่"
                            data-confirm-action="{{ route('awards.school.approve', $award) }}"
                            data-confirm-method="POST">
                            <i class="bi bi-check-lg me-1"></i>อนุมัติ
                        </button>
                        <button type="button" class="btn btn-outline-danger"
                            data-bs-toggle="modal" data-bs-target="#rejectAwardModal">
                            <i class="bi bi-x-lg me-1"></i>ปฏิเสธ
                        </button>
                    @endif
                </div>
            </div>
        </div>
    @endif

    {{-- ── ข้อมูลรางวัล ── --}}
    <div class="card shadow-sm mb-4">
        <div class="card-header bg-white border-bottom py-3 px-4 d-flex align-items-center gap-2">
            <span class="d-flex align-items-center justify-content-center bg-primary bg-opacity-10 rounded-2"
                  style="width:2rem;height:2rem">
                <i class="bi bi-trophy-fill text-primary small"></i>
            </span>
            <span class="fw-semibold">ข้อมูลรางวัล</span>
        </div>
        <div class="card-body px-4 py-4">
            <div class="row g-4">
                <div class="col-12 col-sm-6 col-lg-4">
                    <div class="text-muted small mb-1">สถานศึกษา</div>
                    <div class="fw-semibold d-flex align-items-center gap-1">
                        <i class="bi bi-building text-primary"></i>
                        {{ $award->school_name_snapshot }}
                    </div>
                </div>
                <div class="col-12 col-sm-6 col-lg-4">
                    <div class="text-muted small mb-1">ปีการศึกษา</div>
                    <div class="fw-semibold">พ.ศ. {{ $award->academicYear->year_be }}</div>
                </div>
                <div class="col-12 col-sm-6 col-lg-4">
                    <div class="text-muted small mb-1">ระดับรางวัล</div>
                    <div class="fw-semibold">{{ $award->award_level_label }}</div>
                </div>
                @if ($award->result)
                    <div class="col-12 col-sm-6 col-lg-4">
                        <div class="text-muted small mb-1">ผลรางวัล / อันดับ</div>
                        <div class="fw-semibold">{{ $award->result }}</div>
                    </div>
                @endif
                @if ($award->category)
                    <div class="col-12 col-sm-6 col-lg-4">
                        <div class="text-muted small mb-1">หมวด/ประเภทรางวัล</div>
                        <div class="fw-semibold">{{ $award->category }}</div>
                    </div>
                @endif
                @if ($award->competition_name)
                    <div class="col-12 col-sm-6 col-lg-4">
                        <div class="text-muted small mb-1">ชื่อการแข่งขัน/เวที</div>
                        <div class="fw-semibold">{{ $award->competition_name }}</div>
                    </div>
                @endif
                <div class="col-12 col-sm-6 col-lg-4">
                    <div class="text-muted small mb-1">วันที่ได้รับรางวัล</div>
                    <div class="fw-semibold">{{ $thaiDate($award->award_date) ?: '—' }}</div>
                </div>
                @if ($award->venue)
                    <div class="col-12 col-sm-6 col-lg-4">
                        <div class="text-muted small mb-1">สถานที่จัดงาน</div>
                        <div class="fw-semibold">{{ $award->venue }}</div>
                    </div>
                @endif
                @if ($award->organizer)
                    <div class="col-12 col-sm-6 col-lg-4">
                        <div class="text-muted small mb-1">หน่วยงานผู้จัด/ผู้มอบ</div>
                        <div class="fw-semibold">{{ $award->organizer }}</div>
                    </div>
                @endif
                @if ($award->organizationalUnit)
                    <div class="col-12 col-sm-6 col-lg-4">
                        <div class="text-muted small mb-1">กลุ่มสาระ/กลุ่มงาน</div>
                        <div class="fw-semibold">{{ $award->organizationalUnit->name_th }}</div>
                    </div>
                @endif
                @if ($award->description)
                    <div class="col-12">
                        <div class="text-muted small mb-1">คำอธิบาย</div>
                        <div class="text-break">{{ $award->description }}</div>
                    </div>
                @endif
                @if ($award->notes)
                    <div class="col-12">
                        <div class="text-muted small mb-1">หมายเหตุ</div>
                        <div class="text-break">{{ $award->notes }}</div>
                    </div>
                @endif
            </div>
        </div>
    </div>

    {{-- ── ครู/บุคลากรผู้รับผิดชอบ ── --}}
    <div class="card shadow-sm mb-4">
        <div class="card-header bg-white border-bottom py-3 px-4 d-flex align-items-center gap-2">
            <span class="d-flex align-items-center justify-content-center bg-primary bg-opacity-10 rounded-2"
                  style="width:2rem;height:2rem">
                <i class="bi bi-person-badge-fill text-primary small"></i>
            </span>
            <span class="fw-semibold">ครู/บุคลากรผู้รับผิดชอบ</span>
            <span class="badge text-bg-light border ms-1">{{ $award->personnel->count() }}</span>
        </div>
        <div class="card-body px-4 py-3">
            @if ($award->personnel->isEmpty())
                <p class="text-muted mb-0 small"><i class="bi bi-dash-circle me-1"></i>ไม่มีข้อมูล</p>
            @else
                <ul class="list-group list-group-flush">
                    @foreach ($award->personnel as $person)
                        <li class="list-group-item d-flex flex-wrap justify-content-between align-items-center gap-2 px-0">
                            <div class="d-flex align-items-center gap-2">
                                <span class="d-flex align-items-center justify-content-center bg-light rounded-circle flex-shrink-0"
                                      style="width:2rem;height:2rem">
                                    <i class="bi bi-person-fill text-muted small"></i>
                                </span>
                                <span class="fw-medium">{{ $person->pivot->prefix }}{{ $person->pivot->first_name }} {{ $person->pivot->last_name }}</span>
                            </div>
                            @if ($person->pivot->duty_role)
                                <span class="badge text-bg-light border text-muted">{{ $person->pivot->duty_role }}</span>
                            @endif
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    </div>

    {{-- ── ไฟล์แนบ ── --}}
    @include('awards.partials._attachments', [
        'award'             => $award,
        'downloadRouteName' => 'awards.school.attachments.download',
        'storeRouteName'    => 'awards.school.attachments.store',
        'destroyRouteName'  => 'awards.school.attachments.destroy',
        'canManage'         => $canEditNow,
    ])

    {{-- ── ประวัติ Workflow ── --}}
    <div class="card shadow-sm">
        <div class="card-header bg-white border-bottom py-3 px-4 d-flex align-items-center gap-2">
            <span class="d-flex align-items-center justify-content-center bg-primary bg-opacity-10 rounded-2"
                  style="width:2rem;height:2rem">
                <i class="bi bi-clock-history text-primary small"></i>
            </span>
            <span class="fw-semibold">ประวัติ</span>
        </div>
        <div class="card-body px-4 py-3">
            <div class="row g-3">
                <div class="col-12 col-md-6">
                    <div class="text-muted small mb-1">ผู้สร้างร่าง</div>
                    <div>{{ $award->createdByUser?->name }}
                        @if ($award->created_at)
                            <span class="text-muted small ms-1">({{ $thaiDate($award->created_at) }})</span>
                        @endif
                    </div>
                </div>
                @if ($award->submittedByUser)
                    <div class="col-12 col-md-6">
                        <div class="text-muted small mb-1">ผู้ส่งอนุมัติ</div>
                        <div>{{ $award->submittedByUser->name }}
                            <span class="text-muted small ms-1">({{ $thaiDate($award->submitted_at) }})</span>
                        </div>
                    </div>
                @endif
                @if ($award->approvedByUser)
                    <div class="col-12 col-md-6">
                        <div class="text-muted small mb-1">ผู้อนุมัติ</div>
                        <div class="text-success fw-medium">{{ $award->approvedByUser->name }}
                            <span class="text-muted fw-normal small ms-1">({{ $thaiDate($award->approved_at) }})</span>
                        </div>
                    </div>
                @endif
                @if ($award->rejectedByUser)
                    <div class="col-12 col-md-6">
                        <div class="text-muted small mb-1">ผู้ปฏิเสธ</div>
                        <div class="text-danger fw-medium">{{ $award->rejectedByUser->name }}
                            <span class="text-muted fw-normal small ms-1">({{ $thaiDate($award->rejected_at) }})</span>
                        </div>
                    </div>
                @endif
            </div>
        </div>
    </div>

    {{-- ── Modal ปฏิเสธ ── --}}
    @if ($canReview)
        <div class="modal fade" id="rejectAwardModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content shadow">
                    <form method="POST" action="{{ route('awards.school.reject', $award) }}">
                        @csrf
                        <div class="modal-header border-0 pb-0">
                            <h5 class="modal-title d-flex align-items-center gap-2">
                                <i class="bi bi-x-circle-fill text-danger"></i>
                                ปฏิเสธรางวัลสถานศึกษา
                            </h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="ปิด"></button>
                        </div>
                        <div class="modal-body pt-3">
                            <label class="form-label fw-medium">
                                เหตุผลที่ปฏิเสธ <span class="text-danger">*</span>
                            </label>
                            <textarea name="rejection_reason"
                                      class="form-control"
                                      rows="4"
                                      placeholder="ระบุเหตุผลที่ปฏิเสธ..."
                                      required></textarea>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">ยกเลิก</button>
                            <button type="submit" class="btn btn-danger">
                                <i class="bi bi-x-lg me-1"></i>ยืนยันการปฏิเสธ
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif

@endsection
