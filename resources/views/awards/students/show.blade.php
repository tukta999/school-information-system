@extends('layouts.app')

@section('title', 'รายละเอียดรางวัลนักเรียน')

@section('content')
    <div class="d-flex align-items-center justify-content-between mb-4">
        <h1 class="h4 fw-semibold mb-0">{{ $award->title }}</h1>
        <div class="d-flex gap-2">
            <a href="{{ route('awards.students.index') }}" class="btn btn-outline-secondary">ย้อนกลับ</a>
            @php
                $canManageThisAward = auth()->user()->can('awards.students.manage-all')
                    || ($award->created_by === auth()->id() && auth()->user()->can('awards.students.manage-own'));
            @endphp
            @if ($canManageThisAward)
                <a href="{{ route('awards.students.edit', $award) }}" class="btn btn-primary">
                    <i class="bi bi-pencil"></i> แก้ไข
                </a>
                <button type="button" class="btn btn-outline-danger" data-confirm-modal
                    data-confirm-title="ยืนยันการลบรางวัล"
                    data-confirm-message="ต้องการลบรางวัลนักเรียนนี้หรือไม่"
                    data-confirm-action="{{ route('awards.students.destroy', $award) }}"
                    data-confirm-method="DELETE">
                    <i class="bi bi-trash"></i> ลบ
                </button>
            @endif
        </div>
    </div>

    @if ($award->academicYear->isClosed())
        <div class="alert alert-secondary">ปีการศึกษานี้ปิดแล้ว ข้อมูลเป็นแบบอ่านอย่างเดียว</div>
    @endif

    <div class="card p-4 mb-3">
        <div class="row g-3">
            <div class="col-12 col-md-6">
                <div class="text-muted small">ปีการศึกษา</div>
                <div class="fw-semibold">พ.ศ. {{ $award->academicYear->year_be }}</div>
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
            <div class="col-12 col-md-6">
                <div class="text-muted small">สถานที่</div>
                <div class="fw-semibold">{{ $award->venue ?: '-' }}</div>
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
        <h2 class="h6 fw-semibold mb-3">นักเรียนผู้ได้รับรางวัล</h2>
        <div class="table-responsive">
            <table class="table table-sm align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>รหัสนักเรียน</th>
                        <th>ชื่อ-นามสกุล</th>
                        <th>ชั้น/ห้อง</th>
                        <th>เลขที่</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($award->studentRecipients as $recipient)
                        <tr>
                            <td>{{ $recipient->student_code }}</td>
                            <td>{{ $recipient->prefix }}{{ $recipient->first_name }} {{ $recipient->last_name }}</td>
                            <td>{{ $recipient->class_code }}</td>
                            <td>{{ $recipient->student_number }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <div class="card p-4 mb-3">
        <h2 class="h6 fw-semibold mb-3">ครูผู้ฝึกสอน/ผู้รับผิดชอบ</h2>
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
        'downloadRouteName' => 'awards.students.attachments.download',
        'storeRouteName' => 'awards.students.attachments.store',
        'destroyRouteName' => 'awards.students.attachments.destroy',
        'canManage' => $canManageThisAward,
    ])

    <div class="card p-4">
        <div class="row g-3">
            <div class="col-12 col-md-6">
                <div class="text-muted small">ผู้บันทึก</div>
                <div>{{ $award->createdByUser?->name }} ({{ $award->created_at?->format('d/m/').($award->created_at->year + 543) }})</div>
            </div>
            @if ($award->updatedByUser && $award->updated_at && ! $award->updated_at->equalTo($award->created_at))
                <div class="col-12 col-md-6">
                    <div class="text-muted small">แก้ไขล่าสุดโดย</div>
                    <div>{{ $award->updatedByUser->name }} ({{ $award->updated_at->format('d/m/').($award->updated_at->year + 543) }})</div>
                </div>
            @endif
        </div>
    </div>
@endsection
