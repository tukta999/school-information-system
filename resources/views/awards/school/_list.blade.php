@php
    $offset = ($awards->currentPage() - 1) * $awards->perPage();
@endphp

@if ($awards->isEmpty())
    <div class="school-award-index-empty text-center text-muted">
        <i class="bi bi-inbox fs-2 d-block mb-2 opacity-50" aria-hidden="true"></i>
        <span>ไม่พบข้อมูลรางวัลสถานศึกษาที่ตรงกับเงื่อนไข</span>
    </div>
@else
    <div class="school-award-index-summary text-muted small">
        แสดง {{ number_format($awards->firstItem()) }}–{{ number_format($awards->lastItem()) }}
        จากทั้งหมด <strong>{{ number_format($awards->total()) }}</strong> รายการ
    </div>

    <div class="table-responsive d-none d-md-block">
        <table class="table table-hover align-middle mb-0 school-award-index-table">
            <colgroup>
                <col class="school-award-index-col-number">
                <col>
                <col class="school-award-index-col-level">
                <col class="school-award-index-col-date">
                <col class="school-award-index-col-action">
            </colgroup>
            <thead>
                <tr>
                    <th scope="col" class="text-center">ลำดับ</th>
                    <th scope="col">ชื่อรางวัล</th>
                    <th scope="col" class="text-center">ระดับรางวัล</th>
                    <th scope="col" class="text-center">วันที่ได้รับรางวัล</th>
                    <th scope="col" class="text-center">ดูข้อมูล</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($awards as $award)
                    <tr>
                        <td class="school-award-index-number text-center">
                            {{ $offset + $loop->iteration }}
                        </td>
                        <td class="school-award-index-title-cell">
                            <a href="{{ route('awards.school.show', $award) }}"
                               class="school-award-index-title text-decoration-none">
                                {{ $award->title }}
                            </a>
                            @if ($award->competition_name && $award->competition_name !== $award->title)
                                <div class="school-award-index-subtitle text-muted">
                                    {{ $award->competition_name }}
                                </div>
                            @endif
                        </td>
                        <td class="text-center">
                            <span class="badge school-award-level-badge">{{ $award->award_level_label }}</span>
                        </td>
                        <td class="school-award-index-date text-center">
                            {{ $award->award_date
                                ? $award->award_date->format('d/m/').($award->award_date->year + 543)
                                : '–' }}
                        </td>
                        <td class="text-center">
                            <a href="{{ route('awards.school.show', $award) }}"
                               class="btn btn-sm btn-outline-primary school-award-index-action"
                               title="ดูรายละเอียด {{ $award->title }}"
                               aria-label="ดูรายละเอียด {{ $award->title }}">
                                <i class="bi bi-eye" aria-hidden="true"></i>
                            </a>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="d-md-none school-award-mobile-list">
        @foreach ($awards as $award)
            <article class="school-award-mobile-row">
                <div class="school-award-mobile-number" aria-label="ลำดับ {{ $offset + $loop->iteration }}">
                    {{ $offset + $loop->iteration }}
                </div>
                <div class="min-w-0 flex-grow-1">
                    <a href="{{ route('awards.school.show', $award) }}"
                       class="school-award-index-title text-decoration-none">
                        {{ $award->title }}
                    </a>
                    @if ($award->competition_name && $award->competition_name !== $award->title)
                        <div class="school-award-index-subtitle text-muted">
                            {{ $award->competition_name }}
                        </div>
                    @endif
                    <div class="d-flex flex-wrap align-items-center gap-2 mt-2">
                        <span class="badge school-award-level-badge">{{ $award->award_level_label }}</span>
                        <span class="school-award-index-date">
                            <i class="bi bi-calendar3 me-1" aria-hidden="true"></i>
                            {{ $award->award_date
                                ? $award->award_date->format('d/m/').($award->award_date->year + 543)
                                : 'ไม่ระบุวันที่' }}
                        </span>
                    </div>
                </div>
                <a href="{{ route('awards.school.show', $award) }}"
                   class="btn btn-sm btn-outline-primary school-award-index-action flex-shrink-0"
                   title="ดูรายละเอียด {{ $award->title }}"
                   aria-label="ดูรายละเอียด {{ $award->title }}">
                    <i class="bi bi-eye" aria-hidden="true"></i>
                </a>
            </article>
        @endforeach
    </div>

    @if ($awards->hasPages())
        <div class="school-award-index-pagination">
            {{ $awards->links() }}
        </div>
    @endif
@endif
