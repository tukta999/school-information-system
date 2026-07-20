@extends('layouts.app')

@section('title', 'รายละเอียดรางวัลนักเรียน')

@section('content')
    @php
        $awardLevelLabels = [
            \App\Models\Award::LEVEL_SCHOOL => 'ระดับโรงเรียน',
            \App\Models\Award::LEVEL_NETWORK => 'ระดับกลุ่มโรงเรียน',
            \App\Models\Award::LEVEL_DISTRICT => 'ระดับเขตพื้นที่การศึกษา',
            \App\Models\Award::LEVEL_PROVINCE => 'ระดับจังหวัด',
            \App\Models\Award::LEVEL_REGION => 'ระดับภาค',
            \App\Models\Award::LEVEL_NATIONAL => 'ระดับประเทศ',
            \App\Models\Award::LEVEL_INTERNATIONAL => 'ระดับนานาชาติ',
            \App\Models\Award::LEVEL_OTHER => 'อื่น ๆ',
        ];
        $statusLabels = [
            \App\Models\Award::STATUS_DRAFT => 'ร่าง',
            \App\Models\Award::STATUS_PENDING => 'รออนุมัติ',
            \App\Models\Award::STATUS_APPROVED => 'อนุมัติแล้ว',
            \App\Models\Award::STATUS_REJECTED => 'ปฏิเสธ',
            \App\Models\Award::STATUS_PUBLISHED => 'เผยแพร่แล้ว',
        ];
        $statusBadgeClass = [
            \App\Models\Award::STATUS_DRAFT => 'text-bg-light border',
            \App\Models\Award::STATUS_PENDING => 'text-bg-warning',
            \App\Models\Award::STATUS_APPROVED => 'text-bg-success',
            \App\Models\Award::STATUS_REJECTED => 'text-bg-danger',
            \App\Models\Award::STATUS_PUBLISHED => 'text-bg-primary',
        ];
        $thaiMonths = [
            1 => 'มกราคม', 2 => 'กุมภาพันธ์', 3 => 'มีนาคม', 4 => 'เมษายน',
            5 => 'พฤษภาคม', 6 => 'มิถุนายน', 7 => 'กรกฎาคม', 8 => 'สิงหาคม',
            9 => 'กันยายน', 10 => 'ตุลาคม', 11 => 'พฤศจิกายน', 12 => 'ธันวาคม',
        ];
        $thaiDate = fn ($date) => $date ? "{$date->day} {$thaiMonths[$date->month]} " . ($date->year + 543) : null;

        $canManageThisAward = auth()->user()->can('awards.students.manage-all')
            || ($award->created_by === auth()->id() && auth()->user()->can('awards.students.manage-own'));
        $awardLevelDisplay = $award->award_level === \App\Models\Award::LEVEL_OTHER
            ? ($award->award_level_other ?: ($awardLevelLabels[\App\Models\Award::LEVEL_OTHER]))
            : ($awardLevelLabels[$award->award_level] ?? $award->award_level);
    @endphp

    <div class="d-flex flex-wrap align-items-start justify-content-between gap-3 mb-4">
        <div>
            <h1 class="h4 fw-semibold mb-2">{{ $award->title }}</h1>
            <div class="d-flex flex-wrap align-items-center gap-2">
                <span class="badge fs-6 {{ $statusBadgeClass[$award->status] ?? 'text-bg-light border' }}">
                    {{ $statusLabels[$award->status] ?? $award->status }}
                </span>
                <span class="badge fs-6 text-bg-light border">{{ $awardLevelDisplay }}</span>
                @if ($award->academicYear->isClosed())
                    <span class="badge fs-6 text-bg-secondary">ปีการศึกษาปิดแล้ว (อ่านอย่างเดียว)</span>
                @endif
            </div>
        </div>
        <div class="d-flex gap-2 flex-shrink-0">
            <a href="{{ route('awards.students.index') }}" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left"></i> กลับรายการ
            </a>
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
                    <div class="fw-semibold">{{ $awardLevelDisplay }}</div>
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

    {{-- ======================== นักเรียนผู้ได้รับรางวัล ======================== --}}
    <div class="card mb-4">
        <div class="card-header bg-white d-flex align-items-center gap-2 py-3">
            <i class="bi bi-people-fill text-primary"></i>
            <span class="fw-semibold">นักเรียนผู้ได้รับรางวัล</span>
        </div>
        <div class="card-body">
            @if ($award->studentRecipients->isEmpty())
                <p class="text-muted mb-0">ไม่มีข้อมูลนักเรียนผู้ได้รับรางวัล</p>
            @else
                {{-- Desktop/tablet: table --}}
                <div class="table-responsive d-none d-md-block">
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
                                    <td>{{ $recipient->student_number ?? '-' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                {{-- Mobile: stacked cards --}}
                <div class="d-md-none d-flex flex-column gap-2">
                    @foreach ($award->studentRecipients as $recipient)
                        <div class="border rounded p-3">
                            <div class="fw-semibold">{{ $recipient->prefix }}{{ $recipient->first_name }} {{ $recipient->last_name }}</div>
                            <div class="text-muted small mt-1">รหัสนักเรียน: {{ $recipient->student_code }}</div>
                            <div class="text-muted small">ชั้น/ห้อง: {{ $recipient->class_code }} · เลขที่: {{ $recipient->student_number ?? '-' }}</div>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>

    {{-- ======================== ครูผู้ฝึกสอน/ผู้รับผิดชอบ ======================== --}}
    <div class="card mb-4">
        <div class="card-header bg-white d-flex align-items-center gap-2 py-3">
            <i class="bi bi-person-badge-fill text-primary"></i>
            <span class="fw-semibold">ครูผู้ฝึกสอน/ผู้รับผิดชอบ</span>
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

    @include('awards.partials._student_award_attachments', [
        'award' => $award,
        'downloadRouteName' => 'awards.students.attachments.download',
        'storeRouteName' => 'awards.students.attachments.store',
        'destroyRouteName' => 'awards.students.attachments.destroy',
        'canManage' => $canManageThisAward,
    ])

    <div class="card">
        <div class="card-body">
            <div class="row g-3">
                <div class="col-12 col-md-6">
                    <div class="text-muted small mb-1">ผู้บันทึก</div>
                    <div>{{ $award->createdByUser?->name }} ({{ $thaiDate($award->created_at) }})</div>
                </div>
                @if ($award->updatedByUser && $award->updated_at && ! $award->updated_at->equalTo($award->created_at))
                    <div class="col-12 col-md-6">
                        <div class="text-muted small mb-1">แก้ไขล่าสุดโดย</div>
                        <div>{{ $award->updatedByUser->name }} ({{ $thaiDate($award->updated_at) }})</div>
                    </div>
                @endif
            </div>
        </div>
    </div>
@endsection
