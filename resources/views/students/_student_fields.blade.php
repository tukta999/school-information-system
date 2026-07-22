{{-- ฟิลด์ข้อมูลหลักของนักเรียน (master) ใช้ร่วมกันทั้งหน้าเพิ่มและแก้ไข --}}
@php
    $student = $student ?? null;
    $showStudentStatus = $showStudentStatus ?? true;
@endphp

<div class="row g-3 mb-3">
    <div class="col-12 col-sm-6 col-lg-2">
        <label class="form-label" for="student_code">เลขประจำตัวนักเรียน</label>
        <input type="text" id="student_code" name="student_code"
            value="{{ old('student_code', $student?->student_code) }}"
            class="form-control @error('student_code') is-invalid @enderror"
            inputmode="numeric" pattern="[0-9]{5}" minlength="5" maxlength="5"
            placeholder="00001" autocomplete="off" required>
        @error('student_code') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    <div class="col-12 col-sm-6 col-lg-2">
        <label class="form-label" for="prefix">คำนำหน้าชื่อ</label>
        <input type="text" id="prefix" name="prefix"
            value="{{ old('prefix', $student?->prefix) }}"
            class="form-control @error('prefix') is-invalid @enderror"
            list="student-prefix-options" maxlength="50" autocomplete="honorific-prefix" required>
        <datalist id="student-prefix-options">
            <option value="เด็กชาย"></option>
            <option value="เด็กหญิง"></option>
            <option value="นาย"></option>
            <option value="นางสาว"></option>
        </datalist>
        @error('prefix') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    <div class="col-12 col-sm-6 col-lg-2">
        <label class="form-label" for="gender">เพศ</label>
        <select id="gender" name="gender" class="form-select @error('gender') is-invalid @enderror" required>
            <option value="">-- เลือกเพศ --</option>
            @foreach (\App\Models\Student::SELECTABLE_GENDERS as $gender)
                <option value="{{ $gender }}" @selected(old('gender', $student?->gender) === $gender)>
                    {{ \App\Models\Student::genderLabel($gender) }}
                </option>
            @endforeach
        </select>
        @error('gender') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    <div class="col-12 col-sm-6 col-lg-3">
        <label class="form-label" for="first_name">ชื่อ</label>
        <input type="text" id="first_name" name="first_name"
            value="{{ old('first_name', $student?->first_name) }}"
            class="form-control @error('first_name') is-invalid @enderror"
            maxlength="255" autocomplete="given-name" required>
        @error('first_name') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    <div class="col-12 col-sm-6 col-lg-3">
        <label class="form-label" for="last_name">นามสกุล</label>
        <input type="text" id="last_name" name="last_name"
            value="{{ old('last_name', $student?->last_name) }}"
            class="form-control @error('last_name') is-invalid @enderror"
            maxlength="255" autocomplete="family-name" required>
        @error('last_name') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
</div>

@if ($showStudentStatus)
    <div class="row g-3 mb-3">
        <div class="col-12 col-md-4">
            <label class="form-label" for="student_status">สถานะนักเรียน</label>
            <select id="student_status" name="status" class="form-select @error('status') is-invalid @enderror" required>
                @foreach (\App\Models\Student::ALLOWED_STATUSES as $status)
                    <option value="{{ $status }}" @selected(old('status', $student?->status) === $status)>{{ \App\Models\Student::statusLabel($status) }}</option>
                @endforeach
            </select>
            @error('status') <div class="invalid-feedback">{{ $message }}</div> @enderror
        </div>
    </div>
@else
    <input type="hidden" name="status" value="{{ \App\Models\Student::STATUS_ACTIVE }}">
@endif
