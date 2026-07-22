@extends('layouts.app')

@section('title', 'รายละเอียดการนำเข้า')

@section('content')
    <div class="d-flex align-items-center justify-content-between mb-4">
        <h1 class="h4 fw-semibold mb-0">รายละเอียดการนำเข้า</h1>
        <a href="{{ route('students.import-history.index') }}" class="btn btn-outline-secondary">ย้อนกลับ</a>
    </div>

    <div class="card p-4 mb-3">
        <div class="row g-3">
            <div class="col-12 col-md-3">
                <div class="text-muted small">ผู้ Upload</div>
                <div class="fw-semibold">{{ $batch->uploadedBy?->name }}</div>
            </div>
            <div class="col-12 col-md-3">
                <div class="text-muted small">ปีการศึกษา</div>
                <div class="fw-semibold">พ.ศ. {{ $batch->academicYear?->year_be }}</div>
            </div>
            <div class="col-12 col-md-3">
                <div class="text-muted small">ชื่อไฟล์</div>
                <div class="fw-semibold">{{ $batch->original_filename }}</div>
            </div>
            <div class="col-12 col-md-3">
                <div class="text-muted small">วิธีนำเข้า</div>
                <div class="fw-semibold">{{ $batch->importModeLabel() }}</div>
            </div>
            <div class="col-12 col-md-3">
                <div class="text-muted small">เวลา</div>
                <div class="fw-semibold">{{ $batch->created_at->format('d/m/Y H:i') }}</div>
            </div>
            <div class="col-12 col-md-3">
                <div class="text-muted small">สถานะ</div>
                <div><span class="badge text-bg-light border">{{ $batch->status }}</span></div>
            </div>
            <div class="col-12 col-md-3">
                <div class="text-muted small">แถวถูกต้อง / ผิด</div>
                <div class="fw-semibold">{{ $batch->valid_rows }} / {{ $batch->invalid_rows }}</div>
            </div>
            @if ($batch->result_metrics_version >= \App\Models\StudentImportBatch::RESULT_METRICS_DETAILED)
                <div class="col-12 col-md-3">
                    <div class="text-muted small">ข้อมูลหลักที่สร้าง / อัปเดต</div>
                    <div class="fw-semibold">{{ $batch->new_students }} / {{ $batch->updated_students }}</div>
                </div>
                <div class="col-12 col-md-3">
                    <div class="text-muted small">ทะเบียนที่สร้าง / อัปเดต</div>
                    <div class="fw-semibold">{{ $batch->created_enrollments }} / {{ $batch->updated_enrollments }}</div>
                </div>
            @else
                <div class="col-12 col-md-3">
                    <div class="text-muted small">นักเรียนใหม่ / ทะเบียนที่ประมวลผล</div>
                    <div class="fw-semibold">{{ $batch->new_students }} / {{ $batch->updated_enrollments }}</div>
                </div>
            @endif
            <div class="col-12 col-md-3">
                <div class="text-muted small">ห้องเรียนที่สร้างใหม่</div>
                <div class="fw-semibold">{{ $batch->created_class_groups }}</div>
            </div>
        </div>

        @if ($batch->failure_message)
            <div class="alert alert-danger mt-3 mb-0">{{ $batch->failure_message }}</div>
        @endif
    </div>

    @if ($invalidRows->isNotEmpty())
        <div class="card p-4">
            <h2 class="h6 fw-semibold mb-3">ข้อผิดพลาดรายแถว</h2>
            <div class="table-responsive">
                <table class="table table-sm mb-0">
                    <thead>
                        <tr>
                            <th>แถวที่</th>
                            <th>ข้อผิดพลาด</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($invalidRows as $row)
                            <tr>
                                <td>{{ $row->row_number }}</td>
                                <td class="text-danger">{{ implode(', ', $row->errors ?? []) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif
@endsection
