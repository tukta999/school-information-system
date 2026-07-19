{{-- ฟิลด์ข้อมูลหลักของนักเรียน (master) ใช้ร่วมกันทั้งหน้าเพิ่มและแก้ไข --}}
@php
    $student = $student ?? null;
@endphp

<div class="row g-3 mb-3">
    <div class="col-12 col-md-4">
        <label class="form-label">รหัสนักเรียน</label>
        <input type="text" name="student_code" value="{{ old('student_code', $student?->student_code) }}" class="form-control @error('student_code') is-invalid @enderror" required>
        @error('student_code') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    <div class="col-12 col-md-2">
        <label class="form-label">คำนำหน้า</label>
        <input type="text" name="prefix" value="{{ old('prefix', $student?->prefix) }}" class="form-control @error('prefix') is-invalid @enderror" required>
        @error('prefix') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    <div class="col-12 col-md-3">
        <label class="form-label">ชื่อ</label>
        <input type="text" name="first_name" value="{{ old('first_name', $student?->first_name) }}" class="form-control @error('first_name') is-invalid @enderror" required>
        @error('first_name') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    <div class="col-12 col-md-3">
        <label class="form-label">นามสกุล</label>
        <input type="text" name="last_name" value="{{ old('last_name', $student?->last_name) }}" class="form-control @error('last_name') is-invalid @enderror" required>
        @error('last_name') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-12 col-md-4">
        <label class="form-label">สถานะนักเรียน</label>
        <select name="status" class="form-select @error('status') is-invalid @enderror" required>
            @foreach (\App\Models\Student::ALLOWED_STATUSES as $status)
                <option value="{{ $status }}" @selected(old('status', $student?->status) === $status)>{{ \App\Models\Student::statusLabel($status) }}</option>
            @endforeach
        </select>
        @error('status') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
</div>
