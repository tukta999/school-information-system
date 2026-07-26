@php
    $offset = ($awards->currentPage() - 1) * $awards->perPage();
@endphp

@if ($awards->isEmpty())
    <div class="student-award-index-empty text-center text-muted" id="awardsEmptyState">
        <i class="bi bi-inbox fs-2 d-block mb-2 opacity-50" aria-hidden="true"></i>
        <span>ไม่พบข้อมูลรางวัลที่ตรงกับเงื่อนไข</span>
    </div>
@else
    <div class="student-award-index-summary text-muted small">
        แสดง {{ number_format($awards->firstItem()) }}–{{ number_format($awards->lastItem()) }}
        จากทั้งหมด <strong>{{ number_format($awards->total()) }}</strong> รายการ
    </div>

    <div class="table-responsive d-none d-md-block">
        <table class="table table-hover align-middle mb-0 student-award-index-table">
            <colgroup>
                <col class="student-award-index-col-number">
                <col>
                <col class="student-award-index-col-recipient">
                <col class="student-award-index-col-level">
                <col class="student-award-index-col-date">
                <col class="student-award-index-col-action">
            </colgroup>
            <thead>
                <tr>
                    <th scope="col" class="text-center">ลำดับ</th>
                    <th scope="col">ชื่อรางวัล / การแข่งขัน</th>
                    <th scope="col">นักเรียนผู้ได้รับรางวัล</th>
                    <th scope="col" class="text-center">ระดับรางวัล</th>
                    <th scope="col" class="text-center">วันที่ได้รับรางวัล</th>
                    <th scope="col" class="text-center">จัดการ</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($awards as $award)
                    <tr>
                        <td class="student-award-index-number text-center">
                            {{ $offset + $loop->iteration }}
                        </td>
                        <td class="student-award-index-title-cell">
                            <a href="{{ route('awards.students.show', $award) }}"
                               class="student-award-index-title text-decoration-none">
                                {{ $award->title }}
                            </a>
                            @if ($award->competition_name && $award->competition_name !== $award->title)
                                <div class="student-award-index-subtitle text-muted">
                                    {{ $award->competition_name }}
                                </div>
                            @endif
                        </td>
                        <td>
                            @if ($award->studentRecipients->isNotEmpty())
                                @php
                                    $recipientNames = $award->studentRecipients
                                        ->map(fn ($recipient) => trim($recipient->first_name.' '.$recipient->last_name));
                                    $remainingRecipients = max(0, $recipientNames->count() - 3);
                                @endphp
                                <span class="student-award-recipient-names">
                                    {{ $recipientNames->take(3)->implode(', ') }}
                                </span>
                                @if ($remainingRecipients > 0)
                                    <span class="student-award-recipient-more">
                                        และอีก {{ $remainingRecipients }} คน
                                    </span>
                                @endif
                            @else
                                <span class="student-award-recipient-more">ไม่ระบุ</span>
                            @endif
                        </td>
                        <td class="text-center">
                            <span class="badge student-award-level-badge">{{ $award->award_level_label }}</span>
                        </td>
                        <td class="student-award-index-date text-center">
                            {{ $award->award_date
                                ? $award->award_date->format('d/m/').($award->award_date->year + 543)
                                : '–' }}
                        </td>
                        <td class="text-center">
                            <div class="student-award-index-actions">
                                <a href="{{ route('awards.students.show', $award) }}"
                                   class="btn btn-sm btn-outline-primary student-award-index-action"
                                   title="ดูรายละเอียด {{ $award->title }}"
                                   aria-label="ดูรายละเอียด {{ $award->title }}">
                                    <i class="bi bi-eye" aria-hidden="true"></i>
                                </a>
                                @can('awards.students.manage-own')
                                    @if (auth()->id() === $award->created_by || auth()->user()->can('awards.students.manage-all'))
                                        <a href="{{ route('awards.students.edit', $award) }}"
                                           class="btn btn-sm btn-outline-secondary student-award-index-action"
                                           title="แก้ไข {{ $award->title }}"
                                           aria-label="แก้ไข {{ $award->title }}">
                                            <i class="bi bi-pencil" aria-hidden="true"></i>
                                        </a>
                                    @endif
                                @endcan
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>

    <div class="d-md-none student-award-mobile-list">
        @foreach ($awards as $award)
            <article class="student-award-mobile-row">
                <div class="student-award-mobile-number"
                     aria-label="ลำดับ {{ $offset + $loop->iteration }}">
                    {{ $offset + $loop->iteration }}
                </div>
                <div class="min-w-0 flex-grow-1">
                    <a href="{{ route('awards.students.show', $award) }}"
                       class="student-award-index-title text-decoration-none">
                        {{ $award->title }}
                    </a>
                    @if ($award->competition_name && $award->competition_name !== $award->title)
                        <div class="student-award-index-subtitle text-muted">
                            {{ $award->competition_name }}
                        </div>
                    @endif
                    <div class="d-flex flex-wrap align-items-center gap-2 mt-2">
                        <span class="badge student-award-level-badge">{{ $award->award_level_label }}</span>
                        <span class="student-award-index-date">
                            <i class="bi bi-calendar3 me-1" aria-hidden="true"></i>
                            {{ $award->award_date
                                ? $award->award_date->format('d/m/').($award->award_date->year + 543)
                                : 'ไม่ระบุวันที่' }}
                        </span>
                    </div>
                    @if ($award->studentRecipients->isNotEmpty())
                        @php
                            $recipientNames = $award->studentRecipients
                                ->map(fn ($recipient) => trim($recipient->first_name.' '.$recipient->last_name));
                            $remainingRecipients = max(0, $recipientNames->count() - 3);
                        @endphp
                        <div class="student-award-mobile-recipients">
                            <i class="bi bi-people me-1" aria-hidden="true"></i>
                            {{ $recipientNames->take(3)->implode(', ') }}
                            @if ($remainingRecipients > 0)
                                และอีก {{ $remainingRecipients }} คน
                            @endif
                        </div>
                    @endif
                </div>
                <div class="student-award-mobile-actions">
                    <a href="{{ route('awards.students.show', $award) }}"
                       class="btn btn-sm btn-outline-primary student-award-index-action"
                       title="ดูรายละเอียด {{ $award->title }}"
                       aria-label="ดูรายละเอียด {{ $award->title }}">
                        <i class="bi bi-eye" aria-hidden="true"></i>
                    </a>
                    @can('awards.students.manage-own')
                        @if (auth()->id() === $award->created_by || auth()->user()->can('awards.students.manage-all'))
                            <a href="{{ route('awards.students.edit', $award) }}"
                               class="btn btn-sm btn-outline-secondary student-award-index-action"
                               title="แก้ไข {{ $award->title }}"
                               aria-label="แก้ไข {{ $award->title }}">
                                <i class="bi bi-pencil" aria-hidden="true"></i>
                            </a>
                        @endif
                    @endcan
                </div>
            </article>
        @endforeach
    </div>

    @if ($awards->hasPages())
        <div class="student-award-index-pagination">
            {{ $awards->links() }}
        </div>
    @endif
@endif
