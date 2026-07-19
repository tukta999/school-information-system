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
        $isOwnerOrManageAll = auth()->user()->can('awards.school.manage-all')
            || ($award->created_by === auth()->id() && auth()->user()->can('awards.school.manage-own'));
        $canEditNow = $isOwnerOrManageAll && (auth()->user()->can('awards.school.manage-all') || in_array($award->status, [\App\Models\Award::STATUS_DRAFT, \App\Models\Award::STATUS_REJECTED]));
        $canSubmit = $isOwnerOrManageAll && in_array($award->status, [\App\Models\Award::STATUS_DRAFT, \App\Models\Award::STATUS_REJECTED]);
        $canReview = auth()->user()->can('awards.school.approve') && $award->status === \App\Models\Award::STATUS_PENDING;
    @endphp

    <div class="d-flex align-items-center justify-content-between mb-4">
        <h1 class="h4 fw-semibold mb-0">{{ $award->title }}</h1>
        <div class="d-flex gap-2">
            <a href="{{ route('awards.school.index') }}" class="btn btn-outline-secondary">ย้อนกลับ</a>
            @if ($canEditNow)
                <a href="{{ route('awards.school.edit', $award) }}" class="btn btn-primary">
                    <i class="bi bi-pencil"></i> แก้ไข
                </a>
            @endif
            @if ($isOwnerOrManageAll && in_array($award->status, [\App\Models\Award::STATUS_DRAFT, \App\Models\Award::STATUS_REJECTED]))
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

    <div class="mb-3">
        <span class="badge fs-6 {{ $statusBadgeClass[$award->status] ?? 'text-bg-light border' }}">{{ $statusLabels[$award->status] ?? $award->status }}</span>
        @if ($award->academicYear->isClosed())
            <span class="badge text-bg-secondary">ปีการศึกษาปิดแล้ว (อ่านอย่างเดียว)</span>
        @endif
    </div>

    @if ($award->status === \App\Models\Award::STATUS_REJECTED && $award->rejection_reason)
        <div class="alert alert-danger">
            <strong>เหตุผลที่ถูกปฏิเสธ:</strong> {{ $award->rejection_reason }}
        </div>
    @endif

    @if ($canSubmit)
        <div class="mb-3">
            <button type="button" class="btn btn-primary" data-confirm-modal
                data-confirm-title="ยืนยันการส่งอนุมัติ"
                data-confirm-message="ต้องการส่งรางวัลสถานศึกษานี้เพื่อรออนุมัติหรือไม่"
                data-confirm-action="{{ route('awards.school.submit', $award) }}"
                data-confirm-method="POST">
                <i class="bi bi-send"></i> ส่งอนุมัติ
            </button>
        </div>
    @endif

    @if ($canReview)
        <div class="mb-3 d-flex gap-2">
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
        </div>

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

    <div class="card p-4 mb-3">
        <div class="row g-3">
            <div class="col-12 col-md-6">
                <div class="text-muted small">ปีการศึกษา</div>
                <div class="fw-semibold">พ.ศ. {{ $award->academicYear->year_be }}</div>
            </div>
            <div class="col-12 col-md-6">
                <div class="text-muted small">ชื่อสถานศึกษา</div>
                <div class="fw-semibold">{{ $award->school_name_snapshot }}</div>
            </div>
            <div class="col-12 col-md-6">
                <div class="text-muted small">ระดับรางวัล</div>
                <div class="fw-semibold">{{ $award->award_level === \App\Models\Award::LEVEL_OTHER ? $award->award_level_other : $award->award_level }}</div>
            </div>
            <div class="col-12 col-md-6">
                <div class="text-muted small">หมวด/ประเภทรางวัล</div>
                <div class="fw-semibold">{{ $award->category ?: '-' }}</div>
            </div>
            <div class="col-12 col-md-6">
                <div class="text-muted small">ชื่อการแข่งขัน/เวที</div>
                <div class="fw-semibold">{{ $award->competition_name ?: '-' }}</div>
            </div>
            <div class="col-12 col-md-6">
                <div class="text-muted small">ผลรางวัล/อันดับ</div>
                <div class="fw-semibold">{{ $award->result ?: '-' }}</div>
            </div>
            <div class="col-12 col-md-6">
                <div class="text-muted small">หน่วยงานผู้จัด/ผู้มอบ</div>
                <div class="fw-semibold">{{ $award->organizer ?: '-' }}</div>
            </div>
            <div class="col-12 col-md-6">
                <div class="text-muted small">วันที่ได้รับรางวัล</div>
                <div class="fw-semibold">{{ $award->award_date ? $award->award_date->format('d/m/').($award->award_date->year + 543) : '-' }}</div>
            </div>
            @if ($award->description)
                <div class="col-12">
                    <div class="text-muted small">คำอธิบาย</div>
                    <div>{{ $award->description }}</div>
                </div>
            @endif
            @if ($award->notes)
                <div class="col-12">
                    <div class="text-muted small">หมายเหตุ</div>
                    <div>{{ $award->notes }}</div>
                </div>
            @endif
        </div>
    </div>

    <div class="card p-4 mb-3">
        <h2 class="h6 fw-semibold mb-3">ครู/บุคลากรผู้รับผิดชอบ</h2>
        @if ($award->personnel->isEmpty())
            <p class="text-muted mb-0">ไม่มีข้อมูล</p>
        @else
            <ul class="list-group">
                @foreach ($award->personnel as $person)
                    <li class="list-group-item d-flex justify-content-between">
                        <span>{{ $person->pivot->prefix }}{{ $person->pivot->first_name }} {{ $person->pivot->last_name }}</span>
                        <span class="text-muted">{{ $person->pivot->duty_role ?: '-' }}</span>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>

    @include('awards.partials._attachments', [
        'award' => $award,
        'downloadRouteName' => 'awards.school.attachments.download',
        'storeRouteName' => 'awards.school.attachments.store',
        'destroyRouteName' => 'awards.school.attachments.destroy',
        'canManage' => $canEditNow,
    ])

    <div class="card p-4">
        <div class="row g-3">
            <div class="col-12 col-md-6">
                <div class="text-muted small">ผู้สร้างร่าง</div>
                <div>{{ $award->createdByUser?->name }} ({{ $award->created_at?->format('d/m/').($award->created_at->year + 543) }})</div>
            </div>
            @if ($award->submittedByUser)
                <div class="col-12 col-md-6">
                    <div class="text-muted small">ผู้ส่งอนุมัติ</div>
                    <div>{{ $award->submittedByUser->name }} ({{ $award->submitted_at->format('d/m/').($award->submitted_at->year + 543) }})</div>
                </div>
            @endif
            @if ($award->approvedByUser)
                <div class="col-12 col-md-6">
                    <div class="text-muted small">ผู้อนุมัติ</div>
                    <div>{{ $award->approvedByUser->name }} ({{ $award->approved_at->format('d/m/').($award->approved_at->year + 543) }})</div>
                </div>
            @endif
            @if ($award->rejectedByUser)
                <div class="col-12 col-md-6">
                    <div class="text-muted small">ผู้ปฏิเสธ</div>
                    <div>{{ $award->rejectedByUser->name }} ({{ $award->rejected_at->format('d/m/').($award->rejected_at->year + 543) }})</div>
                </div>
            @endif
        </div>
    </div>
@endsection
