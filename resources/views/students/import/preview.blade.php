@extends('layouts.app')

@section('title', 'ตรวจสอบข้อมูลก่อนนำเข้า')

@section('content')
    @php
        $hasInactiveClassGroups = ! empty($preview['inactive_class_groups']);
        $hasNumberConflicts = ! empty($preview['number_conflicts']);
        $hasModeConflicts = ! empty($preview['mode_conflicts']);
        $hasBlockingIssues = $preview['invalid_rows'] > 0
            || $preview['valid_rows'] < 1
            || $hasInactiveClassGroups
            || $hasNumberConflicts
            || $hasModeConflicts;
    @endphp

    <div class="d-flex align-items-center justify-content-between mb-4">
        <h1 class="h4 fw-semibold mb-0">ตรวจสอบข้อมูลก่อนนำเข้า</h1>
        <div class="d-flex gap-2">
            <button type="button" class="btn btn-outline-danger"
                data-confirm-modal
                data-confirm-title="ยืนยันการยกเลิก"
                data-confirm-message="ต้องการยกเลิกการนำเข้าไฟล์นี้หรือไม่ ไฟล์จะถูกลบและไม่มีการบันทึกข้อมูลใด ๆ"
                data-confirm-action="{{ route('students.import.cancel', $batch) }}"
                data-confirm-method="DELETE">
                <i class="bi bi-x-lg"></i> ยกเลิกการนำเข้า
            </button>
        </div>
    </div>

    <div class="d-flex flex-wrap align-items-center gap-2 mb-3">
        <span class="text-muted">ปีการศึกษา พ.ศ. {{ $batch->academicYear->year_be }}</span>
        <span class="badge text-bg-primary">{{ $batch->importModeLabel() }}</span>
    </div>

    <div class="row g-3 mb-3">
        <div class="col-6 col-md-2">
            <div class="card p-3 text-center">
                <div class="text-muted small">แถวทั้งหมด</div>
                <div class="fs-4 fw-semibold">{{ $preview['total_rows'] }}</div>
            </div>
        </div>
        <div class="col-6 col-md-2">
            <div class="card p-3 text-center">
                <div class="text-muted small">แถวถูกต้อง</div>
                <div class="fs-4 fw-semibold text-success">{{ $preview['valid_rows'] }}</div>
            </div>
        </div>
        <div class="col-6 col-md-2">
            <div class="card p-3 text-center">
                <div class="text-muted small">แถวผิด</div>
                <div class="fs-4 fw-semibold text-danger">{{ $preview['invalid_rows'] }}</div>
            </div>
        </div>
        <div class="col-6 col-md-2">
            <div class="card p-3 text-center">
                <div class="text-muted small">สร้างทะเบียน</div>
                <div class="fs-4 fw-semibold">{{ $preview['enrollments_to_create'] }}</div>
            </div>
        </div>
        <div class="col-6 col-md-2">
            <div class="card p-3 text-center">
                <div class="text-muted small">อัปเดตทะเบียน</div>
                <div class="fs-4 fw-semibold">{{ $preview['enrollments_to_update'] }}</div>
            </div>
        </div>
        <div class="col-6 col-md-2">
            <div class="card p-3 text-center">
                <div class="text-muted small">ข้อมูลหลักขัดแย้ง</div>
                <div class="fs-4 fw-semibold text-warning">{{ count($preview['name_conflicts']) }}</div>
            </div>
        </div>
    </div>

    @if (! empty($preview['class_groups_to_create']))
        <div class="alert alert-info">
            <div class="fw-semibold mb-2">ห้องเรียนที่จะสร้างใหม่ ({{ count($preview['class_groups_to_create']) }})</div>
            <ul class="mb-0">
                @foreach ($preview['class_groups_to_create'] as $classGroup)
                    <li>ม.{{ $classGroup['class_code'] }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if ($hasInactiveClassGroups)
        <div class="alert alert-danger" role="alert">
            <div class="fw-semibold mb-2">พบห้องเรียนที่ปิดใช้งาน</div>
            <ul class="mb-0">
                @foreach ($preview['inactive_class_groups'] as $classGroup)
                    <li>ม.{{ $classGroup['class_code'] }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if ($hasNumberConflicts)
        <div class="card p-3 mb-3">
            <h2 class="h6 fw-semibold mb-3">เลขที่ซ้ำกับข้อมูลในระบบ</h2>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead>
                        <tr>
                            <th>แถวที่</th>
                            <th>เลขประจำตัว</th>
                            <th>ชั้น / ห้อง</th>
                            <th>เลขที่</th>
                            <th>ผู้ใช้เลขที่เดิม</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($preview['number_conflicts'] as $conflict)
                            <tr>
                                <td>{{ $conflict['row_number'] }}</td>
                                <td>{{ $conflict['student_code'] }}</td>
                                <td>ม.{{ $conflict['class_code'] }}</td>
                                <td>{{ $conflict['student_number'] }}</td>
                                <td>{{ $conflict['occupied_student_code'] ?? '-' }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    @if ($hasModeConflicts)
        <div class="card p-3 mb-3">
            <h2 class="h6 fw-semibold mb-3">รายการที่ไม่ตรงกับโหมดนำเข้า</h2>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead>
                        <tr>
                            <th>แถวที่</th>
                            <th>เลขประจำตัวนักเรียน</th>
                            <th>สาเหตุ</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($preview['mode_conflicts'] as $conflict)
                            <tr>
                                <td>{{ $conflict['row_number'] }}</td>
                                <td>{{ $conflict['student_code'] }}</td>
                                <td class="text-danger">{{ $conflict['reason'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    @if (! empty($preview['invalid']))
        <div class="card p-3 mb-3">
            <h2 class="h6 fw-semibold mb-3">แถวที่มีข้อผิดพลาด</h2>
            <div class="table-responsive">
                <table class="table table-sm mb-0">
                    <thead>
                        <tr>
                            <th>แถวที่</th>
                            <th>ข้อผิดพลาด</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($preview['invalid'] as $row)
                            <tr>
                                <td>{{ $row['row_number'] }}</td>
                                <td class="text-danger">{{ implode(', ', $row['errors']) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    @if (! empty($preview['name_conflicts']))
        <div class="card p-3 mb-3">
            <h2 class="h6 fw-semibold mb-3">ชื่อหรือเพศที่ขัดแย้งกับข้อมูลเดิม</h2>
            <p class="text-muted small">เลือกข้อมูลหลักสำหรับนักเรียนแต่ละคน ค่าเริ่มต้นคือเก็บข้อมูลเดิมในระบบ</p>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead>
                        <tr>
                            <th>แถวที่</th>
                            <th>เลขประจำตัวนักเรียน</th>
                            <th>ข้อมูลในระบบ</th>
                            <th>ข้อมูลในไฟล์</th>
                            <th>วิธีจัดการ</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($preview['name_conflicts'] as $conflict)
                            <tr>
                                <td>{{ $conflict['row_number'] }}</td>
                                <td>{{ $conflict['student_code'] }}</td>
                                <td>
                                    <div>{{ $conflict['master_name'] }}</div>
                                    <div class="small text-muted">เพศ: {{ $conflict['master_gender'] }}</div>
                                </td>
                                <td>
                                    <div>{{ $conflict['file_name'] }}</div>
                                    <div class="small text-muted">เพศ: {{ $conflict['file_gender'] }}</div>
                                </td>
                                <td>
                                    <select name="name_conflict_resolutions[{{ $conflict['student_code'] }}]" form="confirmImportForm" class="form-select form-select-sm">
                                        <option value="keep_existing_master">เก็บข้อมูลหลักเดิม</option>
                                        <option value="overwrite_master">ใช้ชื่อและเพศจากไฟล์</option>
                                    </select>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    <div class="card p-4">
        <form id="confirmImportForm" method="POST" action="{{ route('students.import.confirm', $batch) }}">
            @csrf
            @if (! empty($preview['class_groups_to_create']))
                <div class="form-check mb-3">
                    <input type="checkbox" name="confirm_new_class_groups" value="1" class="form-check-input" id="confirmNewClassGroups" required>
                    <label class="form-check-label" for="confirmNewClassGroups">
                        ยืนยันการสร้างห้องเรียนใหม่ตามรายการข้างต้น
                    </label>
                </div>
            @else
                <input type="hidden" name="confirm_new_class_groups" value="1">
            @endif

            <button type="submit" class="btn btn-primary" @disabled($hasBlockingIssues)>
                <i class="bi bi-check-lg"></i> ยืนยันการนำเข้า
            </button>
            @if ($hasBlockingIssues)
                <span class="text-danger ms-2">กรุณาแก้ไขข้อมูลที่ขัดแย้งหรือไม่ถูกต้อง แล้วอัปโหลดไฟล์ใหม่</span>
            @endif
        </form>
    </div>
@endsection
