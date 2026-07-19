@extends('layouts.app')

@section('title', 'ตรวจสอบข้อมูลก่อนนำเข้า')

@section('content')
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
                <div class="text-muted small">นักเรียนใหม่</div>
                <div class="fs-4 fw-semibold">{{ $preview['new_students'] }}</div>
            </div>
        </div>
        <div class="col-6 col-md-2">
            <div class="card p-3 text-center">
                <div class="text-muted small">ข้อมูลเดิม</div>
                <div class="fs-4 fw-semibold">{{ $preview['existing_students'] }}</div>
            </div>
        </div>
        <div class="col-6 col-md-2">
            <div class="card p-3 text-center">
                <div class="text-muted small">ชื่อขัดแย้ง</div>
                <div class="fs-4 fw-semibold text-warning">{{ count($preview['name_conflicts']) }}</div>
            </div>
        </div>
    </div>

    @if (! empty($preview['class_groups_to_create']))
        <div class="alert alert-info">
            <div class="fw-semibold mb-2">ห้องเรียนที่จะสร้างใหม่ ({{ count($preview['class_groups_to_create']) }})</div>
            <ul class="mb-0">
                @foreach ($preview['class_groups_to_create'] as $classGroup)
                    <li>ม.{{ $classGroup['grade_level'] }}/{{ $classGroup['room_number'] }}</li>
                @endforeach
            </ul>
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
            <h2 class="h6 fw-semibold mb-3">ชื่อที่ขัดแย้งกับข้อมูลเดิม</h2>
            <p class="text-muted small">เลือกวิธีจัดการชื่อสำหรับนักเรียนแต่ละคน ค่าเริ่มต้นคือใช้ชื่อเดิมในระบบ (ไม่แก้ไข master)</p>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead>
                        <tr>
                            <th>แถวที่</th>
                            <th>รหัสนักเรียน</th>
                            <th>ชื่อในระบบ</th>
                            <th>ชื่อในไฟล์</th>
                            <th>วิธีจัดการ</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($preview['name_conflicts'] as $conflict)
                            <tr>
                                <td>{{ $conflict['row_number'] }}</td>
                                <td>{{ $conflict['student_code'] }}</td>
                                <td>{{ $conflict['master_name'] }}</td>
                                <td>{{ $conflict['file_name'] }}</td>
                                <td>
                                    <select name="name_conflict_resolutions[{{ $conflict['student_code'] }}]" form="confirmImportForm" class="form-select form-select-sm">
                                        <option value="keep_existing_master">ใช้ชื่อเดิมในระบบ</option>
                                        <option value="overwrite_master">ใช้ชื่อจากไฟล์</option>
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

            <button type="submit" class="btn btn-primary" @disabled($preview['invalid_rows'] > 0)>
                <i class="bi bi-check-lg"></i> ยืนยันการนำเข้า
            </button>
            @if ($preview['invalid_rows'] > 0)
                <span class="text-danger ms-2">ต้องแก้ไขแถวที่ผิดพลาดในไฟล์ให้หมดก่อนยืนยันการนำเข้า</span>
            @endif
        </form>
    </div>
@endsection
