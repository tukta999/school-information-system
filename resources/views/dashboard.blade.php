@extends('layouts.app')

@section('title', 'แดชบอร์ด')

@section('content')
    <div class="d-flex flex-wrap align-items-end justify-content-between gap-3 mb-4">
        <div>
            <h1 class="h4 fw-semibold mb-1">สรุปข้อมูลนักเรียน</h1>
            @if ($selectedYear)
                <div class="text-muted">ปีการศึกษา พ.ศ. {{ $selectedYear->year_be }}</div>
            @endif
        </div>

        @if ($academicYears->isNotEmpty())
            <form method="GET" action="{{ route('dashboard') }}" class="dashboard-year-filter">
                <label for="dashboard_academic_year_id" class="form-label small text-muted mb-1">ปีการศึกษา</label>
                <select id="dashboard_academic_year_id" name="academic_year_id" class="form-select" onchange="this.form.submit()">
                    @foreach ($academicYears as $year)
                        <option value="{{ $year->id }}" @selected($selectedYear?->id === $year->id)>
                            พ.ศ. {{ $year->year_be }} @if ($year->isClosed()) (ปิดแล้ว) @endif
                        </option>
                    @endforeach
                </select>
            </form>
        @endif
    </div>

    @if (! $selectedYear)
        <div class="alert alert-warning" role="alert">ยังไม่มีปีการศึกษาที่ระบบรองรับ</div>
    @else
        @php
            $summaryCards = [
                ['label' => 'นักเรียนทั้งหมด', 'value' => $totalStudents, 'icon' => 'bi-people-fill', 'tone' => 'total'],
                ['label' => 'ชาย', 'value' => $genderCounts[\App\Models\Student::GENDER_MALE], 'icon' => 'bi-gender-male', 'tone' => 'male'],
                ['label' => 'หญิง', 'value' => $genderCounts[\App\Models\Student::GENDER_FEMALE], 'icon' => 'bi-gender-female', 'tone' => 'female'],
                ['label' => 'ไม่ระบุ', 'value' => $genderCounts[\App\Models\Student::GENDER_UNSPECIFIED], 'icon' => 'bi-question-lg', 'tone' => 'unspecified'],
            ];
            $studentGenderChartData = [
                'labels' => ['ชาย', 'หญิง', 'ไม่ระบุ'],
                'values' => [
                    $genderCounts[\App\Models\Student::GENDER_MALE],
                    $genderCounts[\App\Models\Student::GENDER_FEMALE],
                    $genderCounts[\App\Models\Student::GENDER_UNSPECIFIED],
                ],
            ];
        @endphp

        <div class="row g-3 mb-4">
            @foreach ($summaryCards as $card)
                <div class="col-6 col-xl-3">
                    <div class="card dashboard-metric h-100 p-3" data-tone="{{ $card['tone'] }}">
                        <div class="d-flex align-items-center gap-3">
                            <div class="dashboard-metric-icon" aria-hidden="true">
                                <i class="bi {{ $card['icon'] }}"></i>
                            </div>
                            <div class="min-w-0">
                                <div class="text-muted small">{{ $card['label'] }}</div>
                                <div class="dashboard-metric-value">{{ number_format($card['value']) }}</div>
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="card p-3 p-md-4">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-3">
                <div>
                    <h2 class="h6 fw-semibold mb-1">สัดส่วนนักเรียนแยกตามเพศ</h2>
                    <div class="text-muted small">ปีการศึกษา พ.ศ. {{ $selectedYear->year_be }}</div>
                </div>
                @can('students.view')
                    <a href="{{ route('students.index', ['academic_year_id' => $selectedYear->id]) }}" class="btn btn-sm btn-outline-primary d-flex align-items-center gap-2">
                        <i class="bi bi-list-ul" aria-hidden="true"></i>
                        <span>ดูรายชื่อ</span>
                    </a>
                @endcan
            </div>

            <div class="dashboard-chart-wrap">
                <canvas id="studentGenderChart" role="img" aria-label="กราฟสัดส่วนนักเรียนแยกตามเพศ"></canvas>
                <div class="dashboard-chart-empty text-center" data-student-chart-empty hidden>
                    <i class="bi bi-bar-chart fs-2 text-muted" aria-hidden="true"></i>
                    <div class="text-muted mt-2">ยังไม่มีข้อมูลนักเรียนในปีการศึกษานี้</div>
                </div>
            </div>

            <script type="application/json" id="studentGenderChartData">@json($studentGenderChartData)</script>

            <ul class="visually-hidden">
                <li>ชาย {{ number_format($genderCounts[\App\Models\Student::GENDER_MALE]) }} คน</li>
                <li>หญิง {{ number_format($genderCounts[\App\Models\Student::GENDER_FEMALE]) }} คน</li>
                <li>ไม่ระบุ {{ number_format($genderCounts[\App\Models\Student::GENDER_UNSPECIFIED]) }} คน</li>
            </ul>
        </div>

        <div class="card dashboard-report-card mt-4">
            <div class="d-flex flex-wrap align-items-center justify-content-between gap-3 p-3 p-md-4 border-bottom">
                <div>
                    <h2 class="h6 fw-semibold mb-1">จำนวนนักเรียนแยกตามห้องและเพศ</h2>
                    <div class="text-muted small">
                        ปีการศึกษา พ.ศ. {{ $selectedYear->year_be }} · {{ number_format($classReport['room_count']) }} ห้อง
                    </div>
                </div>
                @can('students.export')
                    <a href="{{ route('students.reports.summary.export', ['academic_year_id' => $selectedYear->id]) }}"
                        class="btn btn-sm btn-outline-primary d-flex align-items-center gap-2">
                        <i class="bi bi-file-earmark-excel" aria-hidden="true"></i>
                        <span>ส่งออก Excel</span>
                    </a>
                @endcan
            </div>

            <div class="table-responsive">
                <table class="table dashboard-report-table align-middle mb-0">
                    <thead>
                        <tr>
                            <th scope="col" class="report-room-heading">ห้องเรียน</th>
                            <th scope="col" class="report-gender-count report-column-male">ชาย</th>
                            <th scope="col" class="report-gender-count report-column-female">หญิง</th>
                            <th scope="col" class="report-gender-count report-column-unspecified">ไม่ระบุ</th>
                            <th scope="col" class="text-end report-column-total">รวม</th>
                        </tr>
                    </thead>
                    <tbody>
                        @if ($classReport['room_count'] === 0)
                            <tr>
                                <td colspan="5" class="text-center text-muted py-5">
                                    <i class="bi bi-door-open d-block fs-3 mb-2" aria-hidden="true"></i>
                                    ยังไม่มีข้อมูลห้องเรียนในปีการศึกษานี้
                                </td>
                            </tr>
                        @else
                            @foreach ($classReport['grades'] as $grade)
                                @continue(empty($grade['rows']))

                                @foreach ($grade['rows'] as $row)
                                    <tr>
                                        <td class="report-room-cell">
                                            @can('students.view')
                                                <a href="{{ route('students.index', ['academic_year_id' => $selectedYear->id, 'class_code' => $row['class_code']]) }}"
                                                    class="fw-semibold text-decoration-none">{{ $row['display_name'] }}</a>
                                            @else
                                                <span class="fw-semibold">{{ $row['display_name'] }}</span>
                                            @endcan
                                        </td>
                                        <td class="report-count report-gender-count report-column-male">{{ number_format($row['gender_counts'][\App\Models\Student::GENDER_MALE]) }}</td>
                                        <td class="report-count report-gender-count report-column-female">{{ number_format($row['gender_counts'][\App\Models\Student::GENDER_FEMALE]) }}</td>
                                        <td class="report-count report-gender-count report-column-unspecified">{{ number_format($row['gender_counts'][\App\Models\Student::GENDER_UNSPECIFIED]) }}</td>
                                        <td class="report-count report-column-total fw-semibold">{{ number_format($row['total']) }}</td>
                                    </tr>
                                @endforeach

                                <tr class="report-grade-total-row">
                                    <th scope="row">รวมระดับชั้น ม.{{ $grade['grade_level'] }}</th>
                                    <td class="report-count report-gender-count">{{ number_format($grade['gender_counts'][\App\Models\Student::GENDER_MALE]) }}</td>
                                    <td class="report-count report-gender-count">{{ number_format($grade['gender_counts'][\App\Models\Student::GENDER_FEMALE]) }}</td>
                                    <td class="report-count report-gender-count">{{ number_format($grade['gender_counts'][\App\Models\Student::GENDER_UNSPECIFIED]) }}</td>
                                    <td class="report-count">{{ number_format($grade['total']) }}</td>
                                </tr>
                            @endforeach
                        @endif
                    </tbody>
                    <tfoot>
                        <tr>
                            <th scope="row">รวมทั้งปีการศึกษา</th>
                            <td class="report-count report-gender-count">{{ number_format($classReport['gender_totals'][\App\Models\Student::GENDER_MALE]) }}</td>
                            <td class="report-count report-gender-count">{{ number_format($classReport['gender_totals'][\App\Models\Student::GENDER_FEMALE]) }}</td>
                            <td class="report-count report-gender-count">{{ number_format($classReport['gender_totals'][\App\Models\Student::GENDER_UNSPECIFIED]) }}</td>
                            <td class="report-count">{{ number_format($classReport['total']) }}</td>
                        </tr>
                    </tfoot>
                </table>
            </div>
        </div>
    @endif
@endsection
