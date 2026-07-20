@extends('layouts.app')

@section('title', 'รายละเอียดรางวัลสถานศึกษา')

@section('content')
    @php
        $statusLabels = [
            \App\Models\Award::STATUS_DRAFT => 'ร่าง',
            \App\Models\Award::STATUS_PENDING => 'รอการอนุมัติ',
            \App\Models\Award::STATUS_APPROVED => 'อนุมัติแล้ว',
            \App\Models\Award::STATUS_REJECTED => 'ถูกปฏิเสธ',
        ];
        $statusBadgeClass = [
            \App\Models\Award::STATUS_DRAFT => 'text-bg-light border',
            \App\Models\Award::STATUS_PENDING => 'text-bg-warning',
            \App\Models\Award::STATUS_APPROVED => 'text-bg-success',
            \App\Models\Award::STATUS_REJECTED => 'text-bg-danger',
        ];
        $thaiMonths = [
            1 => 'มกราคม', 2 => 'กุมภาพันธ์', 3 => 'มีนาคม', 4 => 'เมษายน',
            5 => 'พฤษภาคม', 6 => 'มิถุนายน', 7 => 'กรกฎาคม', 8 => 'สิงหาคม',
            9 => 'กันยายน', 10 => 'ตุลาคม', 11 => 'พฤศจิกายน', 12 => 'ธันวาคม',
        ];
        $thaiDate = fn ($date) => $date ? "{$date->day} {$thaiMonths[$date->month]} " . ($date->year + 543) : null;

        $isOwnerOrManageAll = auth()->user()->can('awards.school.manage-all')
            || ($award->created_by === auth()->id() && auth()->user()->can('awards.school.manage-own'));
        $canEditNow = $isOwnerOrManageAll && (auth()->user()->can('awards.school.manage-all') || in_array($award->status, [\App\Models\Award::STATUS_DRAFT, \App\Models\Award::STATUS_REJECTED]));
        $canSubmit = $isOwnerOrManageAll && in_array($award->status, [\App\Models\Award::STATUS_DRAFT, \App\Models\Award::STATUS_REJECTED]);
        $canReview = auth()->user()->can('awards.school.approve') && $award->status === \App\Models\Award::STATUS_PENDING;
        $canDelete = $isOwnerOrManageAll && in_array($award->status, [\App\Models\Award::STATUS_DRAFT, \App\Models\Award::STATUS_REJECTED]);
    @endphp

    <div class="d-flex flex-wrap align-items-start justify-content-between gap-3 mb-4">
        <div>
            <h1 class="h4 fw-semibold mb-2">{{ $award->title }}</h1>
            <div class="d-flex flex-wrap align-items-center gap-2">
                <span class="badge fs-6 {{ $statusBadgeClass[$award->status] ?? 'text-bg-light border' }}">
                    {{ $statusLabels[$award->status] ?? $award->status }}
                </span>
                <span class="badge fs-6 text-bg-light border">{{ $award->award_level_label }}</span>
                @if ($award->academicYear->isClosed())
                    <span class="badge fs-6 text-bg-secondary">ปีการศึกษาปิดแล้ว (อ่านอย่างเดียว)</span>
                @endif
            </div>
        </div>
        <div class="d-flex gap-2 flex-shrink-0">
            <a href="{{ route('awards.school.index') }}" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left"></i> กลับรายการ
            </a>
            @if ($canEditNow)
                <a href="{{ route('awards.school.edit', $award) }}" class="btn btn-primary">
                    <i class="bi bi-pencil"></i> แก้ไข
                </a>
            @endif
            @if ($canDelete)
                <button type="button" class="btn btn-outline-danger" data-confirm-modal
                    data-confirm-title="ยืนยันการลบรางวัล"
                    data-confirm-message="ต้องการลบรางวัลสถานศึกษานี้หรือไม่"
                    data-confirm-action="{{ route('awards.school.destroy', $award) }}"
                    data-confirm-method="DELETE">
                    <i class="bi bi-trash"></i> ลบ
                </button>
            @endif
        </div>
    </div>

    @if ($award->status === \App\Models\Award::STATUS_REJECTED && $award->rejection_reason)
        <div class="alert alert-danger">
            <strong>เหตุผลที่ถูกปฏิเสธ:</strong> {{ $award->rejection_reason }}
        </div>
    @endif

    @if ($canSubmit || $canReview)
        <div class="mb-4 d-flex flex-wrap gap-2">
            @if ($canSubmit)
                <button type="button" class="btn btn-primary" data-confirm-modal
                    data-confirm-title="ยืนยันการส่งอนุมัติ"
                    data-confirm-message="ต้องการส่งรางวัลสถานศึกษานี้เพื่อรออนุมัติหรือไม่"
                    data-confirm-action="{{ route('awards.school.submit', $award) }}"
                    data-confirm-method="POST">
                    <i class="bi bi-send"></i> ส่งอนุมัติ
                </button>
            @endif
            @if ($canReview)
                <button type="button" class="btn btn-success" data-confirm-modal
                    data-confirm-title="ยืนยันการอนุมัติ"
                    data-confirm-message="ต้องการอนุมัติรางวัลสถานศึกษานี้หรือไม่"
                    data-confirm-action="{{ route('awards.school.approve', $award) }}"
                    data-confirm-method="POST">
                    <i class="bi bi-check-lg"></i> อนุมัติ
                </button>
                <button type="button" class="btn btn-danger" data-bs-toggle="modal" data-bs-target="#rejectAwardModal">
                    <i class="bi bi-x-lg"></i> ปฏิเสธ
                </button>
            @endif
        </div>
    @endif

    @if ($canReview)
        <div class="modal fade" id="rejectAwardModal" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog">
                <div class="modal-content">
                    <form method="POST" action="{{ route('awards.school.reject', $award) }}">
                        @csrf
                        <div class="modal-header">
                            <h5 class="modal-title">ปฏิเสธรางวัลสถานศึกษา</h5>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="ปิด"></button>
                        </div>
                        <div class="modal-body">
                            <label class="form-label">เหตุผลที่ปฏิเสธ</label>
                            <textarea name="rejection_reason" class="form-control" rows="3" required></textarea>
                        </div>
                        <div class="modal-footer">
                            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">ยกเลิก</button>
                            <button type="submit" class="btn btn-danger">ยืนยันการปฏิเสธ</button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif

    {{-- ======================== ข้อมูลรางวัล ======================== --}}
    <div class="card mb-4">
        <div class="card-header bg-white d-flex align-items-center gap-2 py-3">
            <i class="bi bi-trophy-fill text-primary"></i>
            <span class="fw-semibold">ข้อมูลรางวัล</span>
        </div>
        <div class="card-body">
            <div class="row g-4">
                <div class="col-12 col-sm-6 col-lg-3">
                    <div class="text-muted small mb-1">ปีการศึกษา</div>
                    <div class="fw-semibold">พ.ศ. {{ $award->academicYear->year_be }}</div>
                </div>
                <div class="col-12 col-sm-6 col-lg-3">
                    <div class="text-muted small mb-1">ระดับรางวัล</div>
                    <div class="fw-semibold">{{ $award->award_level_label }}</div>
                </div>
                <div class="col-12 col-sm-6 col-lg-3">
                    <div class="text-muted small mb-1">วันที่ได้รับรางวัล</div>
                    <div class="fw-semibold">{{ $thaiDate($award->award_date) ?: '-' }}</div>
                </div>
                <div class="col-12 col-sm-6 col-lg-3">
                    <div class="text-muted small mb-1">สถานที่</div>
                    <div class="fw-semibold">{{ $award->venue ?: '-' }}</div>
                </div>
                <div class="col-12 col-sm-6 col-lg-4">
                    <div class="text-muted small mb-1">ชื่อสถานศึกษา</div>
                    <div class="fw-semibold">{{ $award->school_name_snapshot }}</div>
                </div>
                <div class="col-12 col-sm-6 col-lg-4">
                    <div class="text-muted small mb-1">หมวด/ประเภทรางวัล</div>
                    <div class="fw-semibold">{{ $award->category ?: '-' }}</div>
                </div>
                <div class="col-12 col-sm-6 col-lg-4">
                    <div class="text-muted small mb-1">ชื่อการแข่งขัน/เวที</div>
                    <div class="fw-semibold">{{ $award->competition_name ?: '-' }}</div>
                </div>
                <div class="col-12 col-sm-6 col-lg-4">
                    <div class="text-muted small mb-1">ผลรางวัล/อันดับ</div>
                    <div class="fw-semibold">{{ $award->result ?: '-' }}</div>
                </div>
                <div class="col-12 col-sm-6 col-lg-4">
                    <div class="text-muted small mb-1">หน่วยงานผู้จัด/ผู้มอบ</div>
                    <div class="fw-semibold">{{ $award->organizer ?: '-' }}</div>
                </div>
                @if ($award->description)
                    <div class="col-12">
                        <div class="text-muted small mb-1">คำอธิบาย</div>
                        <div>{{ $award->description }}</div>
                    </div>
                @endif
                @if ($award->notes)
                    <div class="col-12">
                        <div class="text-muted small mb-1">หมายเหตุ</div>
                        <div>{{ $award->notes }}</div>
                    </div>
                @endif
            </div>
        </div>
    </div>

    {{-- ======================== ครู/บุคลากรผู้รับผิดชอบ ======================== --}}
    <div class="card mb-4">
        <div class="card-header bg-white d-flex align-items-center gap-2 py-3">
            <i class="bi bi-person-badge-fill text-primary"></i>
            <span class="fw-semibold">ครู/บุคลากรผู้รับผิดชอบ</span>
        </div>
        <div class="card-body">
            @if ($award->personnel->isEmpty())
                <p class="text-muted mb-0">ไม่มีข้อมูล</p>
            @else
                <ul class="list-group list-group-flush">
                    @foreach ($award->personnel as $person)
                        <li class="list-group-item d-flex flex-wrap justify-content-between gap-2 px-0">
                            <span>{{ $person->pivot->prefix }}{{ $person->pivot->first_name }} {{ $person->pivot->last_name }}</span>
                            <span class="text-muted">{{ $person->pivot->duty_role ?: '-' }}</span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    </div>

    @include('awards.partials._attachments', [
        'award' => $award,
        'downloadRouteName' => 'awards.school.attachments.download',
        'storeRouteName' => 'awards.school.attachments.store',
        'destroyRouteName' => 'awards.school.attachments.destroy',
        'canManage' => $canEditNow,
    ])

    <div class="card">
        <div class="card-body">
            <div class="row g-3">
                <div class="col-12 col-md-6">
                    <div class="text-muted small mb-1">ผู้สร้างร่าง</div>
                    <div>{{ $award->createdByUser?->name }} ({{ $thaiDate($award->created_at) }})</div>
                </div>
                @if ($award->submittedByUser)
                    <div class="col-12 col-md-6">
                        <div class="text-muted small mb-1">ผู้ส่งอนุมัติ</div>
                        <div>{{ $award->submittedByUser->name }} ({{ $thaiDate($award->submitted_at) }})</div>
                    </div>
                @endif
                @if ($award->approvedByUser)
                    <div class="col-12 col-md-6">
                        <div class="text-muted small mb-1">ผู้อนุมัติ</div>
                        <div>{{ $award->approvedByUser->name }} ({{ $thaiDate($award->approved_at) }})</div>
                    </div>
                @endif
                @if ($award->rejectedByUser)
                    <div class="col-12 col-md-6">
                        <div class="text-muted small mb-1">ผู้ปฏิเสธ</div>
                        <div>{{ $award->rejectedByUser->name }} ({{ $thaiDate($award->rejected_at) }})</div>
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection
