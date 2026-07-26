@extends('layouts.app')

@section('title', 'รายละเอียดรางวัลนักเรียน')

@section('content')
@php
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
    $thaiDate = fn ($date) => $date
        ? "{$date->day} {$thaiMonths[$date->month]} ".($date->year + 543)
        : null;
    $canManageThisAward = auth()->user()->can('awards.students.manage-all')
        || ($award->created_by === auth()->id() && auth()->user()->can('awards.students.manage-own'));
@endphp

<div class="student-award-page">
    <header class="d-flex flex-wrap align-items-start justify-content-between gap-3 mb-4">
        <div class="min-w-0 flex-grow-1">
            <nav aria-label="breadcrumb" class="mb-1">
                <ol class="breadcrumb mb-0 small">
                    <li class="breadcrumb-item">
                        <a href="{{ route('awards.students.index') }}" class="text-decoration-none">รางวัลนักเรียน</a>
                    </li>
                    <li class="breadcrumb-item active" aria-current="page">รายละเอียด</li>
                </ol>
            </nav>
            <h1 class="h4 fw-semibold mb-2 text-break">{{ $award->title }}</h1>
            <div class="d-flex flex-wrap align-items-center gap-2">
                <span class="badge text-bg-light border">ปีการศึกษา {{ $award->academicYear->year_be }}</span>
                <span class="badge text-bg-light border">{{ $award->award_level_label }}</span>
                <span class="badge {{ $statusBadgeClass[$award->status] ?? 'text-bg-light border' }}">
                    {{ $statusLabels[$award->status] ?? $award->status }}
                </span>
                @if ($award->academicYear->isClosed())
                    <span class="badge text-bg-secondary">
                        <i class="bi bi-lock-fill me-1" aria-hidden="true"></i>ปีการศึกษาปิดแล้ว
                    </span>
                @endif
            </div>
        </div>

        <div class="d-flex align-items-center gap-2 flex-shrink-0">
            <a href="{{ route('awards.students.index') }}" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left me-1" aria-hidden="true"></i>กลับรายการ
            </a>
            @if ($canManageThisAward)
                <a href="{{ route('awards.students.edit', $award) }}" class="btn btn-primary">
                    <i class="bi bi-pencil-square me-1" aria-hidden="true"></i>แก้ไข
                </a>
                <div class="dropdown">
                    <button type="button"
                            class="btn btn-outline-secondary student-award-icon-button"
                            data-bs-toggle="dropdown"
                            aria-expanded="false"
                            aria-label="คำสั่งเพิ่มเติม"
                            title="คำสั่งเพิ่มเติม">
                        <i class="bi bi-three-dots-vertical" aria-hidden="true"></i>
                    </button>
                    <ul class="dropdown-menu dropdown-menu-end">
                        <li>
                            <button type="button"
                                    class="dropdown-item text-danger d-flex align-items-center gap-2"
                                    data-confirm-modal
                                    data-confirm-title="ยืนยันการลบรางวัล"
                                    data-confirm-message="ต้องการลบรางวัลนักเรียนนี้หรือไม่"
                                    data-confirm-action="{{ route('awards.students.destroy', $award) }}"
                                    data-confirm-method="DELETE">
                                <i class="bi bi-trash" aria-hidden="true"></i>
                                <span>ลบรางวัล</span>
                            </button>
                        </li>
                    </ul>
                </div>
            @endif
        </div>
    </header>

    <section class="student-award-surface mb-4" aria-labelledby="studentAwardDetailsHeading">
        <div class="student-award-section-header">
            <span class="student-award-section-icon" aria-hidden="true">
                <i class="bi bi-trophy-fill"></i>
            </span>
            <h2 id="studentAwardDetailsHeading" class="h6 fw-semibold mb-0">ข้อมูลรางวัล</h2>
        </div>

        <div class="student-award-section-body">
            <dl class="row g-0 student-award-detail-grid mb-0">
                <div class="col-6 col-md-3 col-xl-2 student-award-detail-item">
                    <dt>ปีการศึกษา</dt>
                    <dd>{{ $award->academicYear->year_be }}</dd>
                </div>
                <div class="col-6 col-md-3 col-xl-2 student-award-detail-item">
                    <dt>ระดับรางวัล</dt>
                    <dd>{{ $award->award_level_label }}</dd>
                </div>
                <div class="col-12 col-md-6 col-xl-4 student-award-detail-item">
                    <dt>วันที่ได้รับรางวัล</dt>
                    <dd>{{ $thaiDate($award->award_date) ?: '-' }}</dd>
                </div>
                <div class="col-12 col-md-6 col-xl-4 student-award-detail-item">
                    <dt>ผลรางวัล / อันดับ</dt>
                    <dd class="{{ $award->result ? 'text-primary' : '' }}">{{ $award->result ?: '-' }}</dd>
                </div>
                @if ($award->competition_name)
                    <div class="col-12 col-md-6 col-xl-4 student-award-detail-item">
                        <dt>ชื่อการแข่งขัน / เวที</dt>
                        <dd>{{ $award->competition_name }}</dd>
                    </div>
                @endif
                @if ($award->organizer)
                    <div class="col-12 col-md-6 col-xl-4 student-award-detail-item">
                        <dt>หน่วยงานผู้จัด / ผู้มอบ</dt>
                        <dd>{{ $award->organizer }}</dd>
                    </div>
                @endif
                @if ($award->venue)
                    <div class="col-12 col-md-6 col-xl-4 student-award-detail-item">
                        <dt>สถานที่</dt>
                        <dd>{{ $award->venue }}</dd>
                    </div>
                @endif
                @if ($award->organizationalUnit)
                    <div class="col-12 col-md-6 col-xl-4 student-award-detail-item">
                        <dt>กลุ่มสาระ / งาน / ฝ่าย</dt>
                        <dd>{{ $award->organizationalUnit->name_th }}</dd>
                    </div>
                @endif
            </dl>

            @if ($award->description || $award->notes)
                <div class="student-award-long-text-grid">
                    @if ($award->description)
                        <div>
                            <h3 class="student-award-field-label">คำอธิบาย</h3>
                            <p class="mb-0 text-break">{{ $award->description }}</p>
                        </div>
                    @endif
                    @if ($award->notes)
                        <div>
                            <h3 class="student-award-field-label">หมายเหตุ</h3>
                            <p class="mb-0 text-break">{{ $award->notes }}</p>
                        </div>
                    @endif
                </div>
            @endif
        </div>

        <footer class="student-award-record-meta">
            <i class="bi bi-clock-history" aria-hidden="true"></i>
            <span>
                บันทึกโดย {{ $award->createdByUser?->name ?: '-' }}
                @if ($award->created_at)
                    เมื่อ {{ $thaiDate($award->created_at) }}
                @endif
                @if ($award->updatedByUser && $award->updated_at && ! $award->updated_at->equalTo($award->created_at))
                    · แก้ไขล่าสุดโดย {{ $award->updatedByUser->name }} เมื่อ {{ $thaiDate($award->updated_at) }}
                @endif
            </span>
        </footer>
    </section>

    <section class="student-award-surface mb-4" aria-labelledby="studentAwardStudentsHeading">
        <div class="student-award-section-header student-award-section-header-with-count">
            <span class="student-award-section-icon is-recipient" aria-hidden="true">
                <i class="bi bi-people-fill"></i>
            </span>
            <h2 id="studentAwardStudentsHeading" class="h6 fw-semibold mb-0">นักเรียนผู้ได้รับรางวัล</h2>
            <span class="badge text-bg-light border">{{ $award->studentRecipients->count() }}</span>
        </div>
        <div class="student-award-section-body">
            @if ($award->studentRecipients->isEmpty())
                <div class="student-award-empty-state">
                    <i class="bi bi-people student-award-empty-icon" aria-hidden="true"></i>
                    <span>ไม่มีข้อมูลนักเรียนผู้ได้รับรางวัล</span>
                </div>
            @else
                <div class="table-responsive d-none d-md-block">
                    <table class="table align-middle mb-0 student-award-recipient-table">
                        <thead>
                            <tr>
                                <th scope="col">รหัสนักเรียน</th>
                                <th scope="col">ชื่อ-นามสกุล</th>
                                <th scope="col" class="text-center">ชั้น/ห้อง</th>
                                <th scope="col" class="text-center">เลขที่</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($award->studentRecipients as $recipient)
                                <tr>
                                    <td class="student-award-student-code">{{ $recipient->student_code }}</td>
                                    <td class="fw-medium">
                                        {{ $recipient->prefix }}{{ $recipient->first_name }} {{ $recipient->last_name }}
                                    </td>
                                    <td class="text-center">{{ $recipient->class_code }}</td>
                                    <td class="text-center">{{ $recipient->student_number ?? '-' }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                <div class="d-md-none student-award-recipient-mobile-list">
                    @foreach ($award->studentRecipients as $recipient)
                        <article class="student-award-recipient-mobile-row">
                            <span class="student-award-person-avatar" aria-hidden="true">
                                <i class="bi bi-person-fill"></i>
                            </span>
                            <span class="min-w-0">
                                <span class="d-block fw-semibold text-break">
                                    {{ $recipient->prefix }}{{ $recipient->first_name }} {{ $recipient->last_name }}
                                </span>
                                <span class="d-block text-muted small">
                                    {{ $recipient->student_code }} · {{ $recipient->class_code }}
                                    · เลขที่ {{ $recipient->student_number ?? '-' }}
                                </span>
                            </span>
                        </article>
                    @endforeach
                </div>
            @endif
        </div>
    </section>

    <section class="student-award-surface mb-4" aria-labelledby="studentAwardPersonnelHeading">
        <div class="student-award-section-header student-award-section-header-with-count">
            <span class="student-award-section-icon is-personnel" aria-hidden="true">
                <i class="bi bi-person-badge-fill"></i>
            </span>
            <h2 id="studentAwardPersonnelHeading" class="h6 fw-semibold mb-0">ครูผู้ฝึกสอน / ผู้รับผิดชอบ</h2>
            <span class="badge text-bg-light border">{{ $award->personnel->count() }}</span>
        </div>
        <div class="student-award-section-body">
            @if ($award->personnel->isEmpty())
                <div class="student-award-empty-state">
                    <i class="bi bi-person-badge student-award-empty-icon" aria-hidden="true"></i>
                    <span>ไม่มีข้อมูลครูหรือบุคลากรผู้รับผิดชอบ</span>
                </div>
            @else
                <div class="student-award-personnel-list">
                    @foreach ($award->personnel as $person)
                        <div class="student-award-personnel-item">
                            <span class="student-award-person-avatar" aria-hidden="true">
                                <i class="bi bi-person-fill"></i>
                            </span>
                            <span class="min-w-0">
                                <span class="d-block fw-medium text-break">
                                    {{ $person->pivot->prefix }}{{ $person->pivot->first_name }}
                                    {{ $person->pivot->last_name }}
                                </span>
                                @if ($person->pivot->duty_role)
                                    <span class="d-block text-muted small text-break">{{ $person->pivot->duty_role }}</span>
                                @endif
                            </span>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </section>

    @include('awards.partials._student_award_attachments', [
        'award' => $award,
        'downloadRouteName' => 'awards.students.attachments.download',
        'storeRouteName' => 'awards.students.attachments.store',
        'destroyRouteName' => 'awards.students.attachments.destroy',
        'canManage' => $canManageThisAward,
    ])
</div>
@endsection
