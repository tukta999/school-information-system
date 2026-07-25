@extends('layouts.app')

@section('title', 'รายละเอียดรางวัลสถานศึกษา')

@section('content')
@php
    $thaiMonths = [
        1 => 'มกราคม', 2 => 'กุมภาพันธ์', 3 => 'มีนาคม', 4 => 'เมษายน',
        5 => 'พฤษภาคม', 6 => 'มิถุนายน', 7 => 'กรกฎาคม', 8 => 'สิงหาคม',
        9 => 'กันยายน', 10 => 'ตุลาคม', 11 => 'พฤศจิกายน', 12 => 'ธันวาคม',
    ];
    $thaiDate = fn ($date) => $date
        ? "{$date->day} {$thaiMonths[$date->month]} ".($date->year + 543)
        : null;
    $canManage = auth()->user()->can('awards.school.manage-all');
@endphp

<div class="school-award-page">
    <header class="d-flex flex-wrap align-items-start justify-content-between gap-3 mb-4">
        <div class="min-w-0 flex-grow-1">
            <nav aria-label="breadcrumb" class="mb-1">
                <ol class="breadcrumb mb-0 small">
                    <li class="breadcrumb-item">
                        <a href="{{ route('awards.school.index') }}">รางวัลสถานศึกษา</a>
                    </li>
                    <li class="breadcrumb-item active" aria-current="page">รายละเอียด</li>
                </ol>
            </nav>
            <h1 class="h4 fw-semibold mb-2 text-break">{{ $award->title }}</h1>
            <div class="d-flex flex-wrap align-items-center gap-2">
                <span class="badge text-bg-light border">ปีการศึกษา {{ $award->academicYear->year_be }}</span>
                <span class="badge text-bg-light border">{{ $award->award_level_label }}</span>
                @if ($award->academicYear->isClosed())
                    <span class="badge text-bg-secondary">
                        <i class="bi bi-lock-fill me-1" aria-hidden="true"></i>ปีการศึกษาปิดแล้ว
                    </span>
                @endif
            </div>
        </div>

        <div class="d-flex align-items-center gap-2 flex-shrink-0">
            <a href="{{ route('awards.school.index') }}" class="btn btn-outline-secondary">
                <i class="bi bi-arrow-left me-1" aria-hidden="true"></i>กลับรายการ
            </a>
            @if ($canManage)
                <a href="{{ route('awards.school.edit', $award) }}" class="btn btn-primary">
                    <i class="bi bi-pencil-square me-1" aria-hidden="true"></i>แก้ไข
                </a>
                <div class="dropdown">
                    <button type="button"
                            class="btn btn-outline-secondary school-award-icon-button"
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
                                    data-confirm-message="ต้องการลบรางวัลสถานศึกษานี้หรือไม่"
                                    data-confirm-action="{{ route('awards.school.destroy', $award) }}"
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

    <section class="school-award-surface mb-4" aria-labelledby="schoolAwardDetailsHeading">
        <div class="school-award-section-header">
            <span class="school-award-section-icon" aria-hidden="true">
                <i class="bi bi-trophy-fill"></i>
            </span>
            <div>
                <h2 id="schoolAwardDetailsHeading" class="h6 fw-semibold mb-0">ข้อมูลรางวัล</h2>
                <span class="text-muted small">ข้อมูลที่บันทึกและอนุมัติแล้ว</span>
            </div>
        </div>

        <div class="school-award-section-body">
            <dl class="row g-0 school-award-detail-grid mb-0">
                <div class="col-12 col-md-6 col-xl-4 school-award-detail-item">
                    <dt>สถานศึกษา</dt>
                    <dd>
                        <i class="bi bi-building me-1 text-primary" aria-hidden="true"></i>
                        {{ $award->school_name_snapshot }}
                    </dd>
                </div>
                <div class="col-6 col-md-3 col-xl-2 school-award-detail-item">
                    <dt>ปีการศึกษา</dt>
                    <dd>{{ $award->academicYear->year_be }}</dd>
                </div>
                <div class="col-6 col-md-3 col-xl-2 school-award-detail-item">
                    <dt>ระดับรางวัล</dt>
                    <dd>{{ $award->award_level_label }}</dd>
                </div>
                <div class="col-12 col-md-6 col-xl-4 school-award-detail-item">
                    <dt>วันที่ได้รับรางวัล</dt>
                    <dd>{{ $thaiDate($award->award_date) ?: '-' }}</dd>
                </div>

                @if ($award->result)
                    <div class="col-12 col-md-6 col-xl-4 school-award-detail-item">
                        <dt>ผลรางวัล / อันดับ</dt>
                        <dd class="text-primary fw-semibold">{{ $award->result }}</dd>
                    </div>
                @endif
                @if ($award->category)
                    <div class="col-12 col-md-6 col-xl-4 school-award-detail-item">
                        <dt>หมวด / ประเภทรางวัล</dt>
                        <dd>{{ $award->category }}</dd>
                    </div>
                @endif
                @if ($award->competition_name)
                    <div class="col-12 col-md-6 col-xl-4 school-award-detail-item">
                        <dt>ชื่อการแข่งขัน / เวที</dt>
                        <dd>{{ $award->competition_name }}</dd>
                    </div>
                @endif
                @if ($award->organizer)
                    <div class="col-12 col-md-6 col-xl-4 school-award-detail-item">
                        <dt>หน่วยงานผู้จัด / ผู้มอบ</dt>
                        <dd>{{ $award->organizer }}</dd>
                    </div>
                @endif
                @if ($award->venue)
                    <div class="col-12 col-md-6 col-xl-4 school-award-detail-item">
                        <dt>สถานที่จัดงาน</dt>
                        <dd>{{ $award->venue }}</dd>
                    </div>
                @endif
                @if ($award->organizationalUnit)
                    <div class="col-12 col-md-6 col-xl-4 school-award-detail-item">
                        <dt>กลุ่มสาระ / งาน / ฝ่าย</dt>
                        <dd>{{ $award->organizationalUnit->name_th }}</dd>
                    </div>
                @endif
            </dl>

            @if ($award->description || $award->notes)
                <div class="school-award-long-text-grid">
                    @if ($award->description)
                        <div>
                            <h3 class="school-award-field-label">คำอธิบาย</h3>
                            <p class="mb-0 text-break">{{ $award->description }}</p>
                        </div>
                    @endif
                    @if ($award->notes)
                        <div>
                            <h3 class="school-award-field-label">หมายเหตุ</h3>
                            <p class="mb-0 text-break">{{ $award->notes }}</p>
                        </div>
                    @endif
                </div>
            @endif

            @if ($award->personnel->isNotEmpty())
                <div class="school-award-personnel-section">
                    <div class="d-flex align-items-center gap-2 mb-3">
                        <i class="bi bi-person-badge text-primary" aria-hidden="true"></i>
                        <h3 class="h6 fw-semibold mb-0">ครู/บุคลากรผู้รับผิดชอบ</h3>
                        <span class="badge text-bg-light border">{{ $award->personnel->count() }}</span>
                    </div>
                    <div class="school-award-personnel-list">
                        @foreach ($award->personnel as $person)
                            <div class="school-award-personnel-item">
                                <span class="school-award-personnel-avatar" aria-hidden="true">
                                    <i class="bi bi-person-fill"></i>
                                </span>
                                <span class="min-w-0">
                                    <span class="d-block fw-medium text-break">
                                        {{ $person->pivot->prefix }}{{ $person->pivot->first_name }} {{ $person->pivot->last_name }}
                                    </span>
                                    @if ($person->pivot->duty_role)
                                        <span class="d-block text-muted small text-break">{{ $person->pivot->duty_role }}</span>
                                    @endif
                                </span>
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>

        <footer class="school-award-record-meta">
            <i class="bi bi-clock-history" aria-hidden="true"></i>
            <span>
                บันทึกโดย {{ $award->createdByUser?->name ?: '-' }}
                @if ($award->created_at)
                    เมื่อ {{ $thaiDate($award->created_at) }}
                @endif
            </span>
        </footer>
    </section>

    @include('awards.partials._attachments', [
        'award' => $award,
        'downloadRouteName' => 'awards.school.attachments.download',
    ])
</div>
@endsection
