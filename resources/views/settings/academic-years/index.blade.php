@extends('layouts.app')

@section('title', 'ปีการศึกษา')

@section('content')
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4">
        <div>
            <h1 class="h4 fw-semibold mb-1">ปีการศึกษา</h1>
            <div class="text-muted small">จัดการปี พ.ศ. {{ \App\Models\AcademicYear::MIN_VALID_YEAR_BE }}–{{ \App\Models\AcademicYear::maxValidYearBe() }}</div>
        </div>
    </div>

    @if ($currentYear)
        <div class="alert alert-success d-flex align-items-center gap-2" role="status">
            <i class="bi bi-calendar-check fs-5" aria-hidden="true"></i>
            <div>ปีที่ใช้งานปัจจุบัน: <strong>พ.ศ. {{ $currentYear->year_be }}</strong></div>
        </div>
    @else
        <div class="alert alert-warning d-flex align-items-center gap-2" role="alert">
            <i class="bi bi-exclamation-triangle fs-5" aria-hidden="true"></i>
            <div>ยังไม่ได้กำหนดปีการศึกษาปัจจุบัน กรุณาเปิดปีที่ต้องการหรือเลือกปีที่เปิดอยู่</div>
        </div>
    @endif

    <div class="card overflow-hidden">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>ปีการศึกษา</th>
                        <th>ช่วงวันที่</th>
                        <th>สถานะ</th>
                        <th class="text-center">ห้องเรียน</th>
                        <th class="text-center">ทะเบียนนักเรียน</th>
                        <th class="text-end">การจัดการ</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($academicYears as $year)
                        @php
                            $statusClass = match ($year->status) {
                                \App\Models\AcademicYear::STATUS_OPEN => 'text-bg-success',
                                \App\Models\AcademicYear::STATUS_CLOSED => 'text-bg-secondary',
                                default => 'text-bg-warning',
                            };
                        @endphp
                        <tr>
                            <td>
                                <div class="fw-semibold">พ.ศ. {{ $year->year_be }}</div>
                                <div class="small text-muted">ค.ศ. {{ $year->year_ce }}</div>
                            </td>
                            <td class="small">
                                @if ($year->start_date && $year->end_date)
                                    {{ $year->start_date->format('d/m/Y') }}–{{ $year->end_date->format('d/m/Y') }}
                                @else
                                    <span class="text-muted">ยังไม่กำหนด</span>
                                @endif
                            </td>
                            <td>
                                <span class="badge {{ $statusClass }}">{{ \App\Models\AcademicYear::statusLabel($year->status) }}</span>
                                @if ($currentYear?->id === $year->id)
                                    <span class="badge text-bg-primary">ปีปัจจุบัน</span>
                                @endif
                            </td>
                            <td class="text-center">{{ number_format($year->class_groups_count) }}</td>
                            <td class="text-center">{{ number_format($year->student_enrollments_count) }}</td>
                            <td class="text-end">
                                <a href="{{ route('settings.academic-years.show', $year) }}"
                                   class="btn btn-sm btn-outline-primary" title="จัดการปีการศึกษา">
                                    <i class="bi bi-gear" aria-hidden="true"></i>
                                    <span class="d-none d-lg-inline ms-1">จัดการ</span>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center text-muted py-5">ยังไม่มีข้อมูลปีการศึกษา</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endsection
