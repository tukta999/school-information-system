@extends('layouts.app')

@section('title', 'จัดการปีการศึกษา '.$academicYear->year_be)

@section('content')
    @php
        $statusClass = match ($academicYear->status) {
            \App\Models\AcademicYear::STATUS_OPEN => 'text-bg-success',
            \App\Models\AcademicYear::STATUS_CLOSED => 'text-bg-secondary',
            default => 'text-bg-warning',
        };
        $windowStatusClass = fn (string $status) => match ($status) {
            \App\Models\HistoricalEntryWindow::STATUS_ACTIVE => 'text-bg-success',
            \App\Models\HistoricalEntryWindow::STATUS_SCHEDULED => 'text-bg-info',
            \App\Models\HistoricalEntryWindow::STATUS_CANCELLED => 'text-bg-danger',
            default => 'text-bg-secondary',
        };
    @endphp

    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4">
        <div class="d-flex align-items-center gap-2">
            <a href="{{ route('settings.academic-years.index') }}" class="btn btn-sm btn-outline-secondary" title="ย้อนกลับ">
                <i class="bi bi-arrow-left" aria-hidden="true"></i>
            </a>
            <div>
                <h1 class="h4 fw-semibold mb-1">ปีการศึกษา พ.ศ. {{ $academicYear->year_be }}</h1>
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <span class="badge {{ $statusClass }}">{{ \App\Models\AcademicYear::statusLabel($academicYear->status) }}</span>
                    @if ($currentYear?->id === $academicYear->id)
                        <span class="badge text-bg-primary">ปีปัจจุบัน</span>
                    @endif
                    <span class="small text-muted">{{ number_format($academicYear->student_enrollments_count) }} ทะเบียนนักเรียน</span>
                </div>
            </div>
        </div>
    </div>

    @if ($errors->any())
        <div class="alert alert-danger" role="alert">
            <ul class="mb-0 ps-3">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="row g-3 mb-4">
        <div class="col-12 col-lg-7">
            <div class="card p-4 h-100">
                <h2 class="h6 fw-semibold mb-3">รายละเอียดปีการศึกษา</h2>
                <form method="POST" action="{{ route('settings.academic-years.update', $academicYear) }}">
                    @csrf
                    @method('PATCH')
                    <div class="row g-3">
                        <div class="col-12 col-md-4">
                            <label class="form-label">ปี พ.ศ.</label>
                            <input type="text" class="form-control" value="{{ $academicYear->year_be }}" disabled>
                        </div>
                        <div class="col-12 col-md-4">
                            <label class="form-label" for="start_date">วันเริ่มต้น</label>
                            <input type="date" id="start_date" name="start_date"
                                   value="{{ old('start_date', $academicYear->start_date?->format('Y-m-d')) }}"
                                   class="form-control @error('start_date') is-invalid @enderror"
                                   data-be-datepicker>
                            @error('start_date') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-12 col-md-4">
                            <label class="form-label" for="end_date">วันสิ้นสุด</label>
                            <input type="date" id="end_date" name="end_date"
                                   value="{{ old('end_date', $academicYear->end_date?->format('Y-m-d')) }}"
                                   class="form-control @error('end_date') is-invalid @enderror"
                                   data-be-datepicker>
                            @error('end_date') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                        <div class="col-12">
                            <label class="form-label" for="notes">หมายเหตุ</label>
                            <textarea id="notes" name="notes" rows="3" maxlength="2000"
                                      class="form-control @error('notes') is-invalid @enderror">{{ old('notes', $academicYear->notes) }}</textarea>
                            @error('notes') <div class="invalid-feedback">{{ $message }}</div> @enderror
                        </div>
                    </div>
                    <div class="d-flex justify-content-end mt-3">
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-floppy" aria-hidden="true"></i> บันทึก
                        </button>
                    </div>
                </form>
            </div>
        </div>

        <div class="col-12 col-lg-5">
            <div class="card p-4 h-100">
                <h2 class="h6 fw-semibold mb-3">สถานะปีการศึกษา</h2>

                @if ($academicYear->isSetup())
                    @if ($otherOpenYear)
                        <div class="alert alert-warning small">ต้องปิดปี พ.ศ. {{ $otherOpenYear->year_be }} ก่อนเปิดปีนี้</div>
                    @endif
                    <div class="d-flex flex-wrap gap-2">
                        <button type="button" class="btn btn-success" @disabled($otherOpenYear)
                                data-confirm-modal
                                data-confirm-title="เปิดปีการศึกษา"
                                data-confirm-message="เปิดปี พ.ศ. {{ $academicYear->year_be }} และตั้งเป็นปีปัจจุบันหรือไม่"
                                data-confirm-action="{{ route('settings.academic-years.open', $academicYear) }}"
                                data-confirm-method="POST">
                            <i class="bi bi-play-circle" aria-hidden="true"></i> เปิดใช้งาน
                        </button>
                        <button type="button" class="btn btn-outline-secondary"
                                data-confirm-modal
                                data-confirm-title="ปิดปีการศึกษา"
                                data-confirm-message="ปิดปี พ.ศ. {{ $academicYear->year_be }} โดยไม่เปิดใช้งานหรือไม่"
                                data-confirm-action="{{ route('settings.academic-years.close', $academicYear) }}"
                                data-confirm-method="POST">
                            <i class="bi bi-lock" aria-hidden="true"></i> ปิดปี
                        </button>
                    </div>
                @elseif ($academicYear->isOpen())
                    @if ($currentYear?->id !== $academicYear->id)
                        <form method="POST" action="{{ route('settings.academic-years.set-current', $academicYear) }}" class="mb-3">
                            @csrf
                            <button type="submit" class="btn btn-outline-primary">
                                <i class="bi bi-calendar-check" aria-hidden="true"></i> ตั้งเป็นปีปัจจุบัน
                            </button>
                        </form>
                    @endif
                    <button type="button" class="btn btn-danger"
                            data-confirm-modal
                            data-confirm-title="ปิดปีการศึกษา"
                            data-confirm-message="เมื่อปิดปีแล้วจะเปิดกลับโดยตรงไม่ได้ และต้องใช้รอบแก้ข้อมูลย้อนหลัง ยืนยันหรือไม่"
                            data-confirm-action="{{ route('settings.academic-years.close', $academicYear) }}"
                            data-confirm-method="POST">
                        <i class="bi bi-lock" aria-hidden="true"></i> ปิดปีการศึกษา
                    </button>
                @else
                    <div class="d-flex gap-2 align-items-start text-muted">
                        <i class="bi bi-lock-fill mt-1" aria-hidden="true"></i>
                        <span>ปีนี้อ่านข้อมูลได้ตามปกติ การเพิ่มหรือแก้ไขข้อมูลทุกงานต้องเปิดรอบย้อนหลังทั้งระบบด้านล่าง</span>
                    </div>
                @endif
            </div>
        </div>
    </div>

    @if ($academicYear->isClosed())
        <section class="mb-4">
            <h2 class="h5 fw-semibold mb-3">รอบบันทึกข้อมูลย้อนหลังทั้งระบบ</h2>
            @if ($blockingHistoricalWindow)
                <div class="alert alert-info d-flex align-items-start gap-2" role="status">
                    <i class="bi bi-unlock-fill mt-1" aria-hidden="true"></i>
                    <div>
                        <div class="fw-semibold">มีรอบย้อนหลังที่ยังไม่สิ้นสุด</div>
                        <div class="small">
                            {{ $blockingHistoricalWindow->opens_at->format('d/m/Y H:i') }}
                            ถึง {{ $blockingHistoricalWindow->review_closes_at->format('d/m/Y H:i') }}
                            รอบนี้ครอบคลุมทุกงานที่ผูกกับปีการศึกษา
                        </div>
                    </div>
                </div>
            @else
                <div class="card p-4">
                    <form method="POST" action="{{ route('settings.academic-years.historical-entry-windows.store', $academicYear) }}">
                        @csrf
                        <div class="row g-3">
                            <div class="col-12 col-md-4">
                                <label class="form-label" for="opens_at">เปิดรอบเมื่อ</label>
                                <input type="datetime-local" id="opens_at" name="opens_at"
                                       value="{{ old('opens_at', now()->format('Y-m-d\TH:i')) }}"
                                       class="form-control @error('opens_at') is-invalid @enderror" required
                                       data-be-datepicker data-enable-time="true">
                                @error('opens_at') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-12 col-md-4">
                                <label class="form-label" for="entry_closes_at">ปิดรอบเมื่อ</label>
                                <input type="datetime-local" id="entry_closes_at" name="entry_closes_at"
                                       value="{{ old('entry_closes_at', now()->addDays(7)->format('Y-m-d\TH:i')) }}"
                                       class="form-control @error('entry_closes_at') is-invalid @enderror" required
                                       data-be-datepicker data-enable-time="true">
                                @error('entry_closes_at') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                            <div class="col-12 col-md-4">
                                <label class="form-label" for="reason">เหตุผล</label>
                                <input type="text" id="reason" name="reason" value="{{ old('reason') }}"
                                       maxlength="2000" class="form-control @error('reason') is-invalid @enderror" required>
                                @error('reason') <div class="invalid-feedback">{{ $message }}</div> @enderror
                            </div>
                        </div>
                        <div class="d-flex justify-content-end mt-3">
                            <button type="submit" class="btn btn-primary">
                                <i class="bi bi-unlock" aria-hidden="true"></i> เปิดรอบย้อนหลังทั้งระบบ
                            </button>
                        </div>
                    </form>
                </div>
            @endif
        </section>
    @endif

    <section>
        <h2 class="h5 fw-semibold mb-3">ประวัติรอบบันทึกข้อมูลย้อนหลังทั้งระบบ</h2>
        <div class="card overflow-hidden">
            <div class="table-responsive">
                <table class="table align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>ช่วงเวลา</th>
                            <th>เหตุผล</th>
                            <th>ผู้เปิด</th>
                            <th>สถานะ</th>
                            <th class="text-end">การจัดการ</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($historicalWindows as $window)
                            @php($windowStatus = $window->status())
                            <tr>
                                <td class="small">
                                    <div>{{ $window->opens_at->format('d/m/Y H:i') }}</div>
                                    <div class="text-muted">ถึง {{ $window->entry_closes_at->format('d/m/Y H:i') }}</div>
                                </td>
                                <td>{{ $window->reason }}</td>
                                <td>{{ $window->createdByUser?->name ?? '-' }}</td>
                                <td><span class="badge {{ $windowStatusClass($windowStatus) }}">{{ $windowStatusLabels[$windowStatus] ?? $windowStatus }}</span></td>
                                <td class="text-end">
                                    @if (! $window->isCancelled() && in_array($windowStatus, [\App\Models\HistoricalEntryWindow::STATUS_SCHEDULED, \App\Models\HistoricalEntryWindow::STATUS_ACTIVE], true))
                                        <button type="button" class="btn btn-sm btn-outline-danger"
                                                data-bs-toggle="modal" data-bs-target="#cancelWindowModal"
                                                data-window-cancel-action="{{ route('settings.academic-years.historical-entry-windows.cancel', [$academicYear, $window]) }}">
                                            <i class="bi bi-x-circle" aria-hidden="true"></i> ยกเลิก
                                        </button>
                                    @else
                                        <span class="text-muted">-</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="text-center text-muted py-4">ยังไม่มีประวัติการเปิดรอบย้อนหลังทั้งระบบ</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </section>

    <div class="modal fade" id="cancelWindowModal" tabindex="-1" aria-labelledby="cancelWindowModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <div class="modal-content">
                <form method="POST" id="cancelWindowForm">
                    @csrf
                    @method('PATCH')
                    <div class="modal-header">
                        <h2 class="modal-title fs-5" id="cancelWindowModalLabel">ยกเลิกรอบย้อนหลัง</h2>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="ปิด"></button>
                    </div>
                    <div class="modal-body">
                        <label class="form-label" for="cancellation_reason">เหตุผลที่ยกเลิก</label>
                        <textarea id="cancellation_reason" name="cancellation_reason" rows="3" minlength="5" maxlength="2000" class="form-control" required></textarea>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">กลับ</button>
                        <button type="submit" class="btn btn-danger">ยืนยันการยกเลิก</button>
                    </div>
                </form>
            </div>
        </div>
    </div>
@endsection

@push('scripts')
    <script>
        document.getElementById('cancelWindowModal')?.addEventListener('show.bs.modal', function (event) {
            const trigger = event.relatedTarget;
            const form = document.getElementById('cancelWindowForm');
            if (trigger && form) {
                form.action = trigger.getAttribute('data-window-cancel-action') || '';
            }
        });
    </script>
@endpush
