@extends('layouts.app')

@section('title', 'เพิ่มนักเรียน')

@section('content')
    <div class="d-flex align-items-center justify-content-between mb-4">
        <h1 class="h4 fw-semibold mb-0">เพิ่มนักเรียน</h1>
        <a href="{{ route('students.index') }}" class="btn btn-outline-secondary">ย้อนกลับ</a>
    </div>

    <div class="card p-4">
        <form method="POST" action="{{ route('students.store') }}">
            @csrf
            @include('students._student_fields')

            <hr class="my-4">
            <h2 class="h6 fw-semibold mb-3">ข้อมูลการลงทะเบียนปีการศึกษา</h2>

            <div class="row g-3 mb-3">
                <div class="col-12 col-md-3">
                    <label class="form-label">ปีการศึกษา</label>
                    <select name="academic_year_id" class="form-select @error('academic_year_id') is-invalid @enderror" required>
                        @foreach ($academicYears as $year)
                            <option value="{{ $year->id }}" @selected(old('academic_year_id') == $year->id)>
                                พ.ศ. {{ $year->year_be }} @if ($year->isClosed()) (ปิดแล้ว) @endif
                            </option>
                        @endforeach
                    </select>
                    @error('academic_year_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label">ชั้น</label>
                    <input type="number" name="grade_level" min="1" max="6" value="{{ old('grade_level') }}" class="form-control @error('grade_level') is-invalid @enderror" required>
                    @error('grade_level') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label">ห้อง</label>
                    <input type="number" name="room_number" min="1" max="99" value="{{ old('room_number') }}" class="form-control @error('room_number') is-invalid @enderror" required>
                    @error('room_number') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-6 col-md-2">
                    <label class="form-label">เลขที่</label>
                    <input type="number" name="student_number" min="1" value="{{ old('student_number') }}" class="form-control @error('student_number') is-invalid @enderror">
                    @error('student_number') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
                <div class="col-6 col-md-3">
                    <label class="form-label">สถานะการลงทะเบียน</label>
                    <select name="enrollment_status" class="form-select @error('enrollment_status') is-invalid @enderror" required>
                        @foreach (\App\Models\StudentEnrollment::ALLOWED_STATUSES as $status)
                            <option value="{{ $status }}" @selected(old('enrollment_status') === $status)>{{ $status }}</option>
                        @endforeach
                    </select>
                    @error('enrollment_status') <div class="invalid-feedback">{{ $message }}</div> @enderror
                </div>
            </div>

            <button type="submit" class="btn btn-primary">บันทึก</button>
        </form>
    </div>
@endsection
