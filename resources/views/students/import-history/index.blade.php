@extends('layouts.app')

@section('title', 'ประวัติการนำเข้าข้อมูลนักเรียน')

@section('content')
    <div class="d-flex align-items-center justify-content-between mb-4">
        <h1 class="h4 fw-semibold mb-0">ประวัติการนำเข้าข้อมูลนักเรียน</h1>
        <a href="{{ route('students.import.create') }}" class="btn btn-primary">
            <i class="bi bi-upload"></i> นำเข้าไฟล์ใหม่
        </a>
    </div>

    <div class="card p-3 mb-3">
        <form method="GET" action="{{ route('students.import-history.index') }}" class="row g-2 align-items-end">
            <div class="col-12 col-md-4">
                <label class="form-label small text-muted">ปีการศึกษา</label>
                <select name="academic_year_id" class="form-select" onchange="this.form.submit()">
                    <option value="">ทั้งหมด</option>
                    @foreach ($academicYears as $year)
                        <option value="{{ $year->id }}" @selected(($filters['academic_year_id'] ?? '') == $year->id)>พ.ศ. {{ $year->year_be }}</option>
                    @endforeach
                </select>
            </div>
        </form>
    </div>

    <div class="card">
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
    </div>
@endsection
