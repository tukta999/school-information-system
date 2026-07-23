{{--
    Partial ตารางรางวัลนักเรียน — ใช้ทั้ง initial load และ AJAX response
    ตัวแปรที่ต้องส่งมา: $awards (LengthAwarePaginator)
--}}
@php
    $offset = ($awards->currentPage() - 1) * $awards->perPage();
@endphp

@if ($awards->isEmpty())
    <div class="text-center text-muted py-5" id="awardsEmptyState">
        <i class="bi bi-inbox fs-2 d-block mb-2 opacity-50"></i>
        <span>ไม่พบข้อมูลรางวัลที่ตรงกับเงื่อนไข</span>
    </div>
@else
    {{-- สรุปจำนวนรายการ --}}
    <div class="px-3 pt-3 pb-1 text-muted small">
        แสดง {{ number_format($awards->firstItem()) }}–{{ number_format($awards->lastItem()) }}
        จากทั้งหมด <strong>{{ number_format($awards->total()) }}</strong> รายการ
    </div>

    {{-- ตาราง Desktop / Tablet --}}
    <div class="table-responsive d-none d-md-block">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th class="text-center" style="width:3.5rem">ลำดับ</th>
                    <th>ชื่อรางวัล / การแข่งขัน</th>
                    <th style="width:28%">ผู้ได้รับรางวัล</th>
                    <th class="text-end" style="width:13rem">การดำเนินการ</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($awards as $award)
                    <tr>
                        {{-- ลำดับ --}}
                        <td class="text-center text-muted small">{{ $offset + $loop->iteration }}</td>

                        {{-- ชื่อรางวัล / การแข่งขัน --}}
                        <td>
                            <div class="fw-semibold">{{ $award->title }}</div>
                            @if ($award->competition_name && $award->competition_name !== $award->title)
                                <div class="small text-muted">{{ $award->competition_name }}</div>
                            @endif
                            <div class="d-flex flex-wrap align-items-center gap-1 mt-1">
                                <span class="badge text-bg-light border">{{ $award->award_level_label }}</span>
                                @if ($award->award_date)
                                    <span class="text-muted small">
                                        <i class="bi bi-calendar3 me-1"></i>{{ $award->award_date->format('d/m/').($award->award_date->year + 543) }}
                                    </span>
                                @endif
                            </div>
                        </td>

                        {{-- ผู้ได้รับรางวัล --}}
                        <td>
                            @if ($award->studentRecipients->isNotEmpty())
                                @php
                                    $recipientNames = $award->studentRecipients
                                        ->map(fn ($recipient) => trim($recipient->first_name.' '.$recipient->last_name));
                                    $remainingRecipients = max(0, $recipientNames->count() - 3);
                                @endphp
                                <span class="small">{{ $recipientNames->take(3)->implode(', ') }}</span>
                                @if ($remainingRecipients > 0)
                                    <span class="small text-muted">และอีก {{ $remainingRecipients }} คน</span>
                                @endif
                            @else
                                <span class="small text-muted">ไม่ระบุ</span>
                            @endif
                        </td>

                        {{-- การดำเนินการ --}}
                        <td class="text-end">
                            <div class="d-flex justify-content-end gap-1">
                                <a href="{{ route('awards.students.show', $award) }}"
                                   class="btn btn-sm btn-outline-primary"
                                   title="ดูรายละเอียด">
                                    <i class="bi bi-eye me-1"></i>ดูข้อมูล
                                </a>
                                @can('awards.students.manage-own')
                                    @if (auth()->id() === $award->created_by || auth()->user()->can('awards.students.manage-all'))
                                        <a href="{{ route('awards.students.edit', $award) }}"
                                           class="btn btn-sm btn-outline-secondary"
                                           title="แก้ไข">
                                            <i class="bi bi-pencil me-1"></i>แก้ไข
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

    {{-- Mobile cards --}}
    <div class="d-md-none">
        @foreach ($awards as $award)
            <div class="border-bottom px-3 py-3">
                <div class="d-flex align-items-start justify-content-between gap-2">
                    <div class="min-w-0 flex-grow-1">
                        <div class="fw-semibold text-truncate">{{ $award->title }}</div>
                        @if ($award->competition_name && $award->competition_name !== $award->title)
                            <div class="small text-muted text-truncate">{{ $award->competition_name }}</div>
                        @endif
                        <div class="d-flex flex-wrap gap-1 mt-1">
                            <span class="badge text-bg-light border">{{ $award->award_level_label }}</span>
                            @if ($award->award_date)
                                <span class="badge text-bg-light border text-muted">
                                    {{ $award->award_date->format('d/m/').($award->award_date->year + 543) }}
                                </span>
                            @endif
                        </div>
                        @if ($award->studentRecipients->isNotEmpty())
                            @php
                                $recipientNames = $award->studentRecipients
                                    ->map(fn ($recipient) => trim($recipient->first_name.' '.$recipient->last_name));
                                $remainingRecipients = max(0, $recipientNames->count() - 3);
                            @endphp
                            <div class="small text-muted mt-1 text-truncate">
                                <i class="bi bi-person me-1"></i>{{ $recipientNames->take(3)->implode(', ') }}
                                @if ($remainingRecipients > 0)
                                    และอีก {{ $remainingRecipients }} คน
                                @endif
                            </div>
                        @endif
                    </div>
                    <div class="d-flex flex-column gap-1 flex-shrink-0">
                        <a href="{{ route('awards.students.show', $award) }}"
                           class="btn btn-sm btn-outline-primary"
                           title="ดูรายละเอียด">
                            <i class="bi bi-eye me-1"></i>ดู
                        </a>
                        @can('awards.students.manage-own')
                            @if (auth()->id() === $award->created_by || auth()->user()->can('awards.students.manage-all'))
                                <a href="{{ route('awards.students.edit', $award) }}"
                                   class="btn btn-sm btn-outline-secondary"
                                   title="แก้ไข">
                                    <i class="bi bi-pencil me-1"></i>แก้ไข
                                </a>
                            @endif
                        @endcan
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    {{-- Bootstrap 5 pagination --}}
    @if ($awards->hasPages())
        <div class="px-3 py-2">
            {{ $awards->links() }}
        </div>
    @endif
@endif
