@extends('layouts.app')

@section('title', 'จัดการบุคลากร')

@section('content')
    @php
        $formatThaiDate = static fn ($date) => $date
            ? $date->format('d/m/').($date->year + 543)
            : '—';
        $formatDuration = static function ($duration): string {
            if (! $duration) {
                return '—';
            }

            $parts = array_filter([
                $duration->y ? $duration->y.' ปี' : null,
                $duration->m ? $duration->m.' เดือน' : null,
                $duration->d || (! $duration->y && ! $duration->m) ? $duration->d.' วัน' : null,
            ]);

            return implode(' ', $parts);
        };
        $employmentStatusIcons = [
            'normal' => 'bi-person-check',
            'retired' => 'bi-calendar2-check',
            'transferred' => 'bi-arrow-left-right',
            'resigned' => 'bi-box-arrow-right',
            'deceased' => 'bi-person-x',
        ];
    @endphp

    <div class="personnel-index-page" data-personnel-index>
        <header class="personnel-index-header mb-4">
            <div class="min-w-0">
                <h1 class="h4 fw-semibold mb-1">จัดการบุคลากร</h1>
                @if ($school)
                    <div class="text-muted small text-break">
                        <i class="bi bi-building me-1" aria-hidden="true"></i>{{ $school->name_th }}
                    </div>
                @endif
            </div>
            @if ($school)
                <a href="{{ route('settings.personnel.create') }}" class="btn btn-primary flex-shrink-0">
                    <i class="bi bi-person-plus" aria-hidden="true"></i>
                    <span>เพิ่มบุคลากร</span>
                </a>
            @endif
        </header>

        @if (! $school)
            <div class="alert alert-warning" role="alert">
                ยังไม่มีสถานศึกษาหลักที่เปิดใช้งาน กรุณาตั้งค่าสถานศึกษาก่อน
            </div>
        @else
            <section class="personnel-summary-strip mb-3" aria-label="สรุปข้อมูลบุคลากร">
                <div class="personnel-summary-item is-total">
                    <span class="personnel-summary-icon" aria-hidden="true"><i class="bi bi-people"></i></span>
                    <div>
                        <div class="personnel-summary-label">บุคลากรทั้งหมด</div>
                        <div class="personnel-summary-value">{{ number_format($personnelSummary['total']) }}</div>
                    </div>
                </div>
                <div class="personnel-summary-item is-active">
                    <span class="personnel-summary-icon" aria-hidden="true"><i class="bi bi-person-check"></i></span>
                    <div>
                        <div class="personnel-summary-label">เปิดใช้งาน</div>
                        <div class="personnel-summary-value">{{ number_format($personnelSummary['active']) }}</div>
                    </div>
                </div>
                <div class="personnel-summary-item is-male">
                    <span class="personnel-summary-icon" aria-hidden="true"><i class="bi bi-gender-male"></i></span>
                    <div>
                        <div class="personnel-summary-label">ชาย</div>
                        <div class="personnel-summary-value">{{ number_format($personnelSummary['male']) }}</div>
                    </div>
                </div>
                <div class="personnel-summary-item is-female">
                    <span class="personnel-summary-icon" aria-hidden="true"><i class="bi bi-gender-female"></i></span>
                    <div>
                        <div class="personnel-summary-label">หญิง</div>
                        <div class="personnel-summary-value">{{ number_format($personnelSummary['female']) }}</div>
                    </div>
                </div>
            </section>

            <section class="personnel-summary-strip personnel-category-summary mb-3"
                     aria-label="สรุปบุคลากรปัจจุบันตามกลุ่ม">
                <div class="personnel-summary-item is-administration">
                    <span class="personnel-summary-icon" aria-hidden="true"><i class="bi bi-building-gear"></i></span>
                    <div>
                        <div class="personnel-summary-label">ฝ่ายบริหาร</div>
                        <div class="personnel-summary-value">{{ number_format($personnelSummary['administration']) }}</div>
                    </div>
                </div>
                <div class="personnel-summary-item is-subject-group">
                    <span class="personnel-summary-icon" aria-hidden="true"><i class="bi bi-journal-bookmark"></i></span>
                    <div>
                        <div class="personnel-summary-label">กลุ่มสาระ</div>
                        <div class="personnel-summary-value">{{ number_format($personnelSummary['subject_group']) }}</div>
                    </div>
                </div>
                <div class="personnel-summary-item is-foreign-teacher">
                    <span class="personnel-summary-icon" aria-hidden="true"><i class="bi bi-globe2"></i></span>
                    <div>
                        <div class="personnel-summary-label">ครูต่างชาติ</div>
                        <div class="personnel-summary-value">{{ number_format($personnelSummary['foreign_teacher']) }}</div>
                    </div>
                </div>
            </section>

            <form method="GET" action="{{ route('settings.personnel.index') }}"
                  class="personnel-filter-bar mb-3" role="search" data-personnel-filter-form>
                <div class="personnel-filter-search">
                    <label for="personnel-search" class="form-label">ค้นหา</label>
                    <div class="personnel-search-control">
                        <i class="bi bi-search" aria-hidden="true"></i>
                        <input type="search" id="personnel-search" name="q" value="{{ $search }}"
                               class="form-control" autocomplete="off" maxlength="100"
                               placeholder="รหัส ชื่อ เลขที่ตำแหน่ง กลุ่มสาระ หรืออีเมล"
                               data-personnel-search-input>
                        <button type="button"
                                class="personnel-search-clear {{ $search === '' ? 'd-none' : '' }}"
                                title="ล้างคำค้นหา" aria-label="ล้างคำค้นหา"
                                data-clear-personnel-search>
                            <i class="bi bi-x-lg" aria-hidden="true"></i>
                        </button>
                    </div>
                </div>

                <div class="personnel-filter-status">
                    <label for="personnel-employment-status-filter" class="form-label">สถานะบุคลากร</label>
                    <select id="personnel-employment-status-filter" name="employment_status" class="form-select"
                            data-personnel-filter-select data-personnel-employment-status-filter>
                        <option value="">ทั้งหมด</option>
                        @foreach ($employmentStatuses as $value => $label)
                            <option value="{{ $value }}" @selected($employmentStatus === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>

                <div class="personnel-filter-status">
                    <label for="personnel-status-filter" class="form-label">การใช้งานข้อมูล</label>
                    <select id="personnel-status-filter" name="status" class="form-select"
                            data-personnel-filter-select data-personnel-status-filter>
                        <option value="">ทั้งหมด</option>
                        <option value="active" @selected($status === 'active')>เปิดใช้งาน</option>
                        <option value="inactive" @selected($status === 'inactive')>ปิดใช้งาน</option>
                    </select>
                </div>

                <div class="personnel-filter-actions">
                    <button type="button"
                            class="btn btn-outline-secondary {{ $search === '' && $status === '' && $employmentStatus === '' ? 'd-none' : '' }}"
                            title="ล้างตัวกรองทั้งหมด" aria-label="ล้างตัวกรองทั้งหมด"
                            data-clear-personnel-filters>
                        <i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i>
                    </button>
                    <noscript>
                        <button type="submit" class="btn btn-primary">ค้นหา</button>
                    </noscript>
                </div>

                <div class="personnel-search-status" role="status" aria-live="polite"
                     data-personnel-search-status>
                    พบ {{ number_format($personnel->total()) }} รายการ
                </div>
            </form>

            <section data-personnel-results data-result-count="{{ $personnel->total() }}" aria-live="polite">
                <div class="personnel-results-heading">
                    <div>
                        <h2 class="h6 fw-semibold mb-1">รายชื่อบุคลากร</h2>
                        <div class="text-muted small">
                            @if ($personnel->total() > 0)
                                แสดง {{ number_format($personnel->firstItem()) }}-{{ number_format($personnel->lastItem()) }}
                                จาก {{ number_format($personnel->total()) }} รายการ
                            @else
                                ไม่พบรายการที่ตรงกับตัวกรอง
                            @endif
                        </div>
                    </div>
                    <span class="personnel-results-spinner" aria-hidden="true" data-personnel-results-spinner></span>
                </div>

                <div class="personnel-table-shell">
                    <div class="table-responsive">
                        <table class="table personnel-table align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>บุคลากร</th>
                                    <th>ตำแหน่ง / วิทยฐานะ</th>
                                    <th>กลุ่มสาระ/ฝ่าย/งาน</th>
                                    <th>อายุราชการ / เกษียณ</th>
                                    <th class="text-center">สถานะบุคลากร / ระบบ</th>
                                    <th class="text-end">จัดการ</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($personnel as $person)
                                    @php
                                        $serviceDuration = $person->governmentServiceDuration();
                                        $retirementDate = $person->retirementDate();
                                        $employmentStatusValue = array_key_exists($person->employment_status, $employmentStatuses)
                                            ? $person->employment_status
                                            : 'unknown';
                                        $employmentStatusLabel = $employmentStatuses[$person->employment_status] ?? 'ไม่ระบุ';
                                        $employmentStatusIcon = $employmentStatusIcons[$person->employment_status] ?? 'bi-question-circle';
                                    @endphp
                                    <tr>
                                        <td data-label="บุคลากร">
                                            <div class="personnel-identity">
                                                <div class="personnel-list-avatar">
                                                    @if ($person->profilePhoto?->file)
                                                        <img src="{{ route('settings.personnel.photo', $person) }}"
                                                             alt="" loading="lazy" width="48" height="60">
                                                    @else
                                                        <i class="bi bi-person" aria-hidden="true"></i>
                                                    @endif
                                                </div>
                                                <div class="min-w-0">
                                                    <div class="personnel-list-name text-break">
                                                        {{ $person->prefix }}{{ $person->first_name_th }} {{ $person->last_name_th }}
                                                    </div>
                                                    <div class="personnel-list-meta">
                                                        <span class="personnel-code">{{ $person->staff_code }}</span>
                                                        @if ($person->gender === 'male')
                                                            <span class="personnel-gender is-male">
                                                                <i class="bi bi-gender-male" aria-hidden="true"></i>ชาย
                                                            </span>
                                                        @elseif ($person->gender === 'female')
                                                            <span class="personnel-gender is-female">
                                                                <i class="bi bi-gender-female" aria-hidden="true"></i>หญิง
                                                            </span>
                                                        @endif
                                                    </div>
                                                    <div class="small text-muted text-break">
                                                        {{ $person->employmentType?->name_th ?? 'ไม่ระบุประเภทการจ้างงาน' }}
                                                    </div>
                                                    @if ($person->official_email)
                                                        <div class="personnel-detail-line text-break">
                                                            <i class="bi bi-envelope" aria-hidden="true"></i>
                                                            {{ $person->official_email }}
                                                        </div>
                                                    @endif
                                                    @if ($person->user?->email)
                                                        <div class="personnel-detail-line text-break">
                                                            <i class="bi bi-person-circle" aria-hidden="true"></i>
                                                            {{ $person->user->email }}
                                                        </div>
                                                    @endif
                                                </div>
                                            </div>
                                        </td>
                                        <td data-label="ตำแหน่ง / วิทยฐานะ">
                                            <div class="personnel-cell-primary">
                                                {{ $person->currentPosition?->position?->name_th ?? '—' }}
                                            </div>
                                            @if ($person->currentPosition?->position_number)
                                                <div class="personnel-detail-line">
                                                    <i class="bi bi-hash" aria-hidden="true"></i>
                                                    เลขที่ {{ $person->currentPosition->position_number }}
                                                </div>
                                            @endif
                                            @if ($person->currentAcademicRank?->academicRank)
                                                <div class="personnel-detail-line">
                                                    <i class="bi bi-award" aria-hidden="true"></i>
                                                    {{ $person->currentAcademicRank->academicRank->name_th }}
                                                </div>
                                            @endif
                                        </td>
                                        <td data-label="กลุ่มสาระ/ฝ่าย/งาน">
                                            @if ($person->currentPrimaryUnitAssignment?->organizationalUnit)
                                                <div class="personnel-cell-primary text-break">
                                                    {{ $person->currentPrimaryUnitAssignment->organizationalUnit->name_th }}
                                                </div>
                                                <div class="personnel-detail-line">
                                                    <i class="bi bi-diagram-3" aria-hidden="true"></i>
                                                    {{ $person->currentPrimaryUnitAssignment->organizationalUnit->unit_type_label }}
                                                </div>
                                            @else
                                                <span class="text-muted">—</span>
                                            @endif
                                        </td>
                                        <td data-label="อายุราชการ / เกษียณ">
                                            <div class="personnel-cell-primary">
                                                <i class="bi bi-hourglass-split text-success me-1" aria-hidden="true"></i>
                                                {{ $formatDuration($serviceDuration) }}
                                            </div>
                                            @if ($retirementDate)
                                                <div class="personnel-detail-line">
                                                    <i class="bi bi-calendar2-check" aria-hidden="true"></i>
                                                    เกษียณ {{ $formatThaiDate($retirementDate) }}
                                                </div>
                                            @endif
                                            @if ($person->government_service_end_date)
                                                <div class="personnel-detail-line">
                                                    <i class="bi bi-calendar2-x" aria-hidden="true"></i>
                                                    สิ้นสุด {{ $formatThaiDate($person->government_service_end_date) }}
                                                </div>
                                            @endif
                                        </td>
                                        <td class="text-center" data-label="สถานะบุคลากร / ระบบ">
                                            <div class="personnel-status-stack">
                                                <span class="personnel-employment-badge is-{{ $employmentStatusValue }}">
                                                    <i class="bi {{ $employmentStatusIcon }}" aria-hidden="true"></i>
                                                    {{ $employmentStatusLabel }}
                                                </span>
                                                @if ($person->status === 'active')
                                                    <span class="personnel-status-badge is-active">
                                                        <span aria-hidden="true"></span>เปิดใช้งาน
                                                    </span>
                                                @else
                                                    <span class="personnel-status-badge is-inactive">
                                                        <span aria-hidden="true"></span>ปิดใช้งาน
                                                    </span>
                                                @endif
                                            </div>
                                        </td>
                                        <td class="text-end" data-label="จัดการ">
                                            <div class="personnel-row-actions">
                                                <a href="{{ route('settings.personnel.edit', $person) }}"
                                                   class="btn btn-sm btn-outline-primary" title="แก้ไข"
                                                   aria-label="แก้ไข {{ $person->first_name_th }} {{ $person->last_name_th }}">
                                                    <i class="bi bi-pencil-square" aria-hidden="true"></i>
                                                </a>
                                                <button type="button"
                                                        class="btn btn-sm {{ $person->status === 'active' ? 'btn-outline-secondary' : 'btn-outline-success' }}"
                                                        title="{{ $person->status === 'active' ? 'ปิดใช้งาน' : 'เปิดใช้งาน' }}"
                                                        aria-label="{{ $person->status === 'active' ? 'ปิดใช้งาน' : 'เปิดใช้งาน' }} {{ $person->first_name_th }}"
                                                        data-confirm-modal
                                                        data-confirm-title="{{ $person->status === 'active' ? 'ปิดใช้งานบุคลากร' : 'เปิดใช้งานบุคลากร' }}"
                                                        data-confirm-message="ยืนยันการ{{ $person->status === 'active' ? 'ปิดใช้งาน' : 'เปิดใช้งาน' }} {{ $person->prefix }}{{ $person->first_name_th }} {{ $person->last_name_th }} หรือไม่"
                                                        data-confirm-action="{{ route('settings.personnel.toggle-active', $person) }}"
                                                        data-confirm-method="PATCH">
                                                    <i class="bi {{ $person->status === 'active' ? 'bi-toggle-on' : 'bi-toggle-off' }}" aria-hidden="true"></i>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr class="personnel-empty-row">
                                        <td colspan="6">
                                            <div class="personnel-empty-state">
                                                <i class="bi bi-person-x" aria-hidden="true"></i>
                                                <div class="fw-semibold">ไม่พบข้อมูลบุคลากร</div>
                                                <div class="small text-muted">ลองเปลี่ยนคำค้นหาหรือสถานะ</div>
                                            </div>
                                        </td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    @if ($personnel->hasPages())
                        <div class="personnel-pagination" data-personnel-pagination>
                            {{ $personnel->links() }}
                        </div>
                    @endif
                </div>
            </section>
        @endif
    </div>
@endsection
