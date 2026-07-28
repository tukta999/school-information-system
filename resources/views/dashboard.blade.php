@extends('layouts.app')

@section('title', 'แดชบอร์ด')

@section('content')
    @php
        $today = now();
        $dashboardDate = $today->format('d/m/').($today->year + 543);
        $selectedYearLabel = $selectedYear ? 'พ.ศ. '.$selectedYear->year_be : 'ยังไม่กำหนด';
        $summaryCards = [
            [
                'label' => 'นักเรียน',
                'value' => $totalStudents,
                'unit' => 'คน',
                'meta' => $selectedYear ? 'ปีการศึกษา '.$selectedYearLabel : 'ยังไม่มีปีการศึกษา',
                'icon' => 'bi-mortarboard-fill',
                'tone' => 'students',
            ],
            [
                'label' => 'ครู',
                'value' => $personnelCounts['teachers'],
                'unit' => 'คน',
                'meta' => 'บุคลากรปัจจุบัน',
                'icon' => 'bi-person-fill',
                'tone' => 'teachers',
            ],
            [
                'label' => 'ผู้บริหาร',
                'value' => $personnelCounts['administrators'],
                'unit' => 'คน',
                'meta' => 'ตำแหน่งบริหารปัจจุบัน',
                'icon' => 'bi-person-badge-fill',
                'tone' => 'administrators',
            ],
            [
                'label' => 'ครูต่างชาติ',
                'value' => $personnelCounts['foreign_teachers'],
                'unit' => 'คน',
                'meta' => 'บุคลากรปัจจุบัน',
                'icon' => 'bi-globe2',
                'tone' => 'foreign-teachers',
            ],
        ];
        $studentGenderChartData = [
            'labels' => ['ชาย', 'หญิง'],
            'values' => [
                $genderCounts[\App\Models\Student::GENDER_MALE],
                $genderCounts[\App\Models\Student::GENDER_FEMALE],
            ],
        ];
        $studentGradeChartData = [
            'labels' => collect($classReport['grades'])->map(
                fn (array $grade) => 'ม.'.$grade['grade_level'],
            )->values(),
            'values' => collect($classReport['grades'])->pluck('total')->values(),
        ];
    @endphp

    <div class="dashboard-page" data-dashboard-page>
        <header class="dashboard-overview-header">
            <div class="dashboard-heading">
                <span class="dashboard-heading-icon" aria-hidden="true">
                    <i class="bi bi-building" aria-hidden="true"></i>
                </span>
                <div class="min-w-0">
                    <h1 class="dashboard-title">
                        {{ $school?->name_th ?? config('school.name', config('app.name')) }}
                    </h1>
                    <div class="dashboard-header-meta">
                        <span>
                            <i class="bi bi-clock" aria-hidden="true"></i>
                            ข้อมูล ณ วันที่ {{ $dashboardDate }}
                        </span>
                    </div>
                </div>
            </div>

            @if ($academicYears->isNotEmpty())
                <form method="GET" action="{{ url()->current() }}" class="dashboard-year-filter">
                    <label for="dashboard_academic_year_id" class="form-label">ปีการศึกษา</label>
                    <select id="dashboard_academic_year_id" name="academic_year_id" class="form-select"
                            onchange="this.form.submit()">
                        @foreach ($academicYears as $year)
                            <option value="{{ $year->id }}" @selected($selectedYear?->id === $year->id)>
                                พ.ศ. {{ $year->year_be }}
                            </option>
                        @endforeach
                    </select>
                </form>
            @endif
        </header>

        <section class="dashboard-kpi-grid" aria-label="ข้อมูลสรุปโรงเรียน">
            @foreach ($summaryCards as $card)
                <article class="dashboard-kpi" data-tone="{{ $card['tone'] }}">
                    <div class="dashboard-kpi-icon" aria-hidden="true">
                        <i class="bi {{ $card['icon'] }}"></i>
                    </div>
                    <div class="dashboard-kpi-content">
                        <div class="dashboard-kpi-label">{{ $card['label'] }}</div>
                        <div class="dashboard-kpi-number-row">
                            <strong class="dashboard-kpi-value">{{ number_format($card['value']) }}</strong>
                            <span class="dashboard-kpi-unit">{{ $card['unit'] }}</span>
                        </div>
                        <div class="dashboard-kpi-meta">{{ $card['meta'] }}</div>
                    </div>
                </article>
            @endforeach
        </section>

        @if (! $selectedYear)
            <div class="alert alert-warning dashboard-empty-year" role="alert">
                ยังไม่มีปีการศึกษาที่ระบบรองรับ
            </div>
        @else
            <section class="dashboard-insights-grid" aria-label="กราฟสรุปนักเรียน">
                <article class="dashboard-panel dashboard-gender-panel">
                    <header class="dashboard-panel-header">
                        <div>
                            <h2>สัดส่วนนักเรียนแยกตามเพศ</h2>
                            <div class="dashboard-panel-meta">ปีการศึกษา {{ $selectedYearLabel }}</div>
                        </div>
                        @can('students.view')
                            <a href="{{ route('students.index', ['academic_year_id' => $selectedYear->id]) }}"
                               class="btn btn-sm btn-outline-primary d-flex align-items-center gap-2">
                                <i class="bi bi-list-ul" aria-hidden="true"></i>
                                <span>ดูรายชื่อ</span>
                            </a>
                        @endcan
                    </header>

                    <div class="dashboard-donut-wrap">
                        <canvas id="studentGenderChart" role="img"
                                aria-label="กราฟสัดส่วนนักเรียนแยกตามเพศ"></canvas>
                        @if ($totalStudents > 0)
                            <div class="dashboard-donut-center" aria-hidden="true">
                                <strong>{{ number_format($totalStudents) }}</strong>
                                <span>นักเรียน</span>
                            </div>
                        @endif
                        <div class="dashboard-chart-empty" data-student-gender-chart-empty hidden>
                            <i class="bi bi-pie-chart" aria-hidden="true"></i>
                            <span>ยังไม่มีข้อมูลนักเรียน</span>
                        </div>
                    </div>

                    <div class="dashboard-gender-breakdown" aria-label="จำนวนนักเรียนแยกตามเพศ">
                        <div class="is-male">
                            <span class="dashboard-legend-dot" aria-hidden="true"></span>
                            <span>ชาย</span>
                            <strong>{{ number_format($genderCounts[\App\Models\Student::GENDER_MALE]) }}</strong>
                        </div>
                        <div class="is-female">
                            <span class="dashboard-legend-dot" aria-hidden="true"></span>
                            <span>หญิง</span>
                            <strong>{{ number_format($genderCounts[\App\Models\Student::GENDER_FEMALE]) }}</strong>
                        </div>
                    </div>
                </article>

                <article class="dashboard-panel dashboard-grade-panel">
                    <header class="dashboard-panel-header">
                        <div>
                            <h2>นักเรียนแยกตามระดับชั้น</h2>
                            <div class="dashboard-panel-meta">
                                {{ number_format($classReport['room_count']) }} ห้องเรียน · ปีการศึกษา {{ $selectedYearLabel }}
                            </div>
                        </div>
                        <span class="dashboard-panel-icon" aria-hidden="true">
                            <i class="bi bi-bar-chart-fill"></i>
                        </span>
                    </header>

                    <div class="dashboard-grade-chart-wrap">
                        <canvas id="studentGradeChart" role="img"
                                aria-label="กราฟจำนวนนักเรียนแยกตามระดับชั้น"></canvas>
                        <div class="dashboard-chart-empty" data-student-grade-chart-empty hidden>
                            <i class="bi bi-bar-chart" aria-hidden="true"></i>
                            <span>ยังไม่มีข้อมูลนักเรียน</span>
                        </div>
                    </div>
                </article>

                <script type="application/json" id="studentGenderChartData">@json($studentGenderChartData)</script>
                <script type="application/json" id="studentGradeChartData">@json($studentGradeChartData)</script>

                <ul class="visually-hidden">
                    <li>ชาย {{ number_format($genderCounts[\App\Models\Student::GENDER_MALE]) }} คน</li>
                    <li>หญิง {{ number_format($genderCounts[\App\Models\Student::GENDER_FEMALE]) }} คน</li>
                    @foreach ($classReport['grades'] as $grade)
                        <li>มัธยมศึกษาปีที่ {{ $grade['grade_level'] }} จำนวน {{ number_format($grade['total']) }} คน</li>
                    @endforeach
                </ul>
            </section>

            @if (request()->routeIs('public.dashboard') || auth()->user()?->can('reports.view'))
                <section class="card dashboard-report-card">
                    <header class="dashboard-report-header">
                        <div>
                            <h2>จำนวนนักเรียนแยกตามห้องและเพศ</h2>
                            <div class="dashboard-panel-meta">
                                ปีการศึกษา {{ $selectedYearLabel }}
                            </div>
                        </div>
                        @can('reports.export')
                            <a href="{{ route('students.reports.summary.export', ['academic_year_id' => $selectedYear->id]) }}"
                               class="btn btn-sm btn-outline-primary d-flex align-items-center gap-2">
                                <i class="bi bi-file-earmark-excel" aria-hidden="true"></i>
                                <span>ส่งออก Excel</span>
                            </a>
                        @endcan
                    </header>

                    <div class="dashboard-report-summary" role="list" aria-label="สรุปจำนวนนักเรียนรายห้อง">
                        <div class="dashboard-report-summary-item" data-tone="rooms" role="listitem">
                            <span class="dashboard-report-summary-icon" aria-hidden="true">
                                <i class="bi bi-door-open-fill"></i>
                            </span>
                            <span class="dashboard-report-summary-copy">
                                <span class="dashboard-report-summary-label">จำนวนห้อง</span>
                                <span class="dashboard-report-summary-number">
                                    <strong>{{ number_format($classReport['room_count']) }}</strong>
                                    <small>ห้อง</small>
                                </span>
                            </span>
                        </div>
                        <div class="dashboard-report-summary-item" data-tone="male" role="listitem">
                            <span class="dashboard-report-summary-icon" aria-hidden="true">
                                <i class="bi bi-gender-male"></i>
                            </span>
                            <span class="dashboard-report-summary-copy">
                                <span class="dashboard-report-summary-label">ชายทั้งหมด</span>
                                <span class="dashboard-report-summary-number">
                                    <strong>{{ number_format($classReport['gender_totals'][\App\Models\Student::GENDER_MALE]) }}</strong>
                                    <small>คน</small>
                                </span>
                            </span>
                        </div>
                        <div class="dashboard-report-summary-item" data-tone="female" role="listitem">
                            <span class="dashboard-report-summary-icon" aria-hidden="true">
                                <i class="bi bi-gender-female"></i>
                            </span>
                            <span class="dashboard-report-summary-copy">
                                <span class="dashboard-report-summary-label">หญิงทั้งหมด</span>
                                <span class="dashboard-report-summary-number">
                                    <strong>{{ number_format($classReport['gender_totals'][\App\Models\Student::GENDER_FEMALE]) }}</strong>
                                    <small>คน</small>
                                </span>
                            </span>
                        </div>
                        <div class="dashboard-report-summary-item" data-tone="total" role="listitem">
                            <span class="dashboard-report-summary-icon" aria-hidden="true">
                                <i class="bi bi-people-fill"></i>
                            </span>
                            <span class="dashboard-report-summary-copy">
                                <span class="dashboard-report-summary-label">นักเรียนรวม</span>
                                <span class="dashboard-report-summary-number">
                                    <strong>{{ number_format($classReport['total']) }}</strong>
                                    <small>คน</small>
                                </span>
                            </span>
                        </div>
                    </div>

                    <div class="table-responsive">
                        <table class="table dashboard-report-table align-middle mb-0">
                            <colgroup>
                                <col class="report-room-column">
                                <col class="report-number-column">
                                <col class="report-number-column">
                                <col class="report-number-column">
                            </colgroup>
                            <thead>
                                <tr>
                                    <th scope="col" class="report-room-heading">
                                        <span class="report-heading-label">
                                            <i class="bi bi-door-open" aria-hidden="true"></i>
                                            ห้องเรียน
                                        </span>
                                    </th>
                                    <th scope="col" class="report-number-heading report-column-male">
                                        <span class="report-heading-label">
                                            <i class="bi bi-gender-male" aria-hidden="true"></i>
                                            ชาย
                                        </span>
                                    </th>
                                    <th scope="col" class="report-number-heading report-column-female">
                                        <span class="report-heading-label">
                                            <i class="bi bi-gender-female" aria-hidden="true"></i>
                                            หญิง
                                        </span>
                                    </th>
                                    <th scope="col" class="report-number-heading report-column-total">
                                        <span class="report-heading-label">
                                            <i class="bi bi-people" aria-hidden="true"></i>
                                            รวม
                                        </span>
                                    </th>
                                </tr>
                            </thead>
                            <tbody>
                                @if ($classReport['room_count'] === 0)
                                    <tr>
                                        <td colspan="4" class="text-center text-muted py-5">
                                            <i class="bi bi-door-open d-block fs-3 mb-2" aria-hidden="true"></i>
                                            ยังไม่มีข้อมูลห้องเรียนในปีการศึกษานี้
                                        </td>
                                    </tr>
                                @else
                                    @foreach ($classReport['grades'] as $grade)
                                        @continue(empty($grade['rows']))

                                        @foreach ($grade['rows'] as $row)
                                            <tr class="report-room-row">
                                                <td class="report-room-cell">
                                                    @can('students.view')
                                                        <a href="{{ route('students.index', ['academic_year_id' => $selectedYear->id, 'class_code' => $row['class_code']]) }}"
                                                           class="report-room-link">{{ $row['display_name'] }}</a>
                                                    @else
                                                        <span class="report-room-name">{{ $row['display_name'] }}</span>
                                                    @endcan
                                                </td>
                                                <td class="report-count report-column-male"><span class="report-number">{{ number_format($row['gender_counts'][\App\Models\Student::GENDER_MALE]) }}</span></td>
                                                <td class="report-count report-column-female"><span class="report-number">{{ number_format($row['gender_counts'][\App\Models\Student::GENDER_FEMALE]) }}</span></td>
                                                <td class="report-count report-column-total"><span class="report-number">{{ number_format($row['total']) }}</span></td>
                                            </tr>
                                        @endforeach

                                        <tr class="report-grade-total-row">
                                            <th scope="row">รวมระดับชั้น ม.{{ $grade['grade_level'] }}</th>
                                            <td class="report-count report-column-male"><span class="report-number">{{ number_format($grade['gender_counts'][\App\Models\Student::GENDER_MALE]) }}</span></td>
                                            <td class="report-count report-column-female"><span class="report-number">{{ number_format($grade['gender_counts'][\App\Models\Student::GENDER_FEMALE]) }}</span></td>
                                            <td class="report-count report-column-total"><span class="report-number">{{ number_format($grade['total']) }}</span></td>
                                        </tr>
                                    @endforeach
                                @endif
                            </tbody>
                            <tfoot>
                                <tr>
                                    <th scope="row">รวมทั้งปีการศึกษา</th>
                                    <td class="report-count report-column-male"><span class="report-number">{{ number_format($classReport['gender_totals'][\App\Models\Student::GENDER_MALE]) }}</span></td>
                                    <td class="report-count report-column-female"><span class="report-number">{{ number_format($classReport['gender_totals'][\App\Models\Student::GENDER_FEMALE]) }}</span></td>
                                    <td class="report-count report-column-total"><span class="report-number">{{ number_format($classReport['total']) }}</span></td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </section>
            @endif
        @endif
    </div>
@endsection
