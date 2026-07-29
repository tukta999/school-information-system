@extends('layouts.app')

@section('title', 'ประวัติการนำเข้าข้อมูลนักเรียน')

@section('content')
    <div data-live-filter data-live-filter-results="studentImportHistoryResults">
    <div class="d-flex align-items-center justify-content-between mb-4">
        <h1 class="h4 fw-semibold mb-0">ประวัติการนำเข้าข้อมูลนักเรียน</h1>
        <a href="{{ route('students.import.create') }}" class="btn btn-primary">
            <i class="bi bi-upload"></i> นำเข้าไฟล์ใหม่
        </a>
    </div>

    <section class="live-filter-bar mb-3" aria-label="ตัวกรองประวัติการนำเข้า">
        <form method="GET" action="{{ route('students.import-history.index') }}"
              class="row g-2 align-items-end" data-live-filter-form>
            <div class="col-12 col-md-5 col-lg-4">
                <label for="import-history-year-filter" class="form-label">ปีการศึกษา</label>
                <select id="import-history-year-filter" name="academic_year_id" class="form-select"
                        data-live-filter-control>
                    <option value="">ทั้งหมด</option>
                    @foreach ($academicYears as $year)
                        <option value="{{ $year->id }}" @selected(($filters['academic_year_id'] ?? '') == $year->id)>พ.ศ. {{ $year->year_be }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-12 col-md-4 live-filter-actions">
                <button type="button"
                        class="btn btn-outline-secondary {{ empty($filters['academic_year_id']) ? 'd-none' : '' }}"
                        data-live-filter-clear>
                    <i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i>
                    <span>ล้างตัวกรอง</span>
                </button>
                <noscript>
                    <button type="submit" class="btn btn-primary">ค้นหา</button>
                </noscript>
            </div>
        </form>
        <div class="live-filter-feedback">
            <span data-live-filter-status role="status" aria-live="polite" aria-atomic="true">
                {{ $batches->total() > 0 ? 'พบ '.number_format($batches->total()).' รายการ' : 'ไม่พบรายการที่ตรงกับตัวกรอง' }}
            </span>
        </div>
    </section>

    <section id="studentImportHistoryResults" class="card overflow-hidden" data-live-filter-results
             data-result-count="{{ $batches->total() }}" aria-live="polite">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>ผู้ Upload</th>
                        <th>ปีการศึกษา</th>
                        <th>วิธีนำเข้า</th>
                        <th>ชื่อไฟล์</th>
                        <th>เวลา</th>
                        <th>สถานะ</th>
                        <th>สรุปจำนวน</th>
                        <th class="text-end">การจัดการ</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($batches as $batch)
                        <tr>
                            <td>{{ $batch->uploadedBy?->name }}</td>
                            <td>พ.ศ. {{ $batch->academicYear?->year_be }}</td>
                            <td>{{ $batch->importModeLabel() }}</td>
                            <td>{{ $batch->original_filename }}</td>
                            <td>{{ $batch->created_at->format('d/m/Y H:i') }}</td>
                            <td><span class="badge text-bg-light border">{{ $batch->status }}</span></td>
                            <td>ถูกต้อง {{ $batch->valid_rows }} / ผิด {{ $batch->invalid_rows }}</td>
                            <td class="text-end">
                                <a href="{{ route('students.import-history.show', $batch) }}" class="btn btn-sm btn-outline-primary">
                                    <i class="bi bi-eye"></i> ดูรายละเอียด
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="8" class="text-center text-muted py-4">ไม่พบประวัติการนำเข้า</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-3">
            {{ $batches->links() }}
        </div>
    </section>
    </div>
@endsection
