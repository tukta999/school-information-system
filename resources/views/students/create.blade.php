@extends('layouts.app')

@section('title', 'เพิ่มนักเรียน')

@section('content')
    @php($hasWritableYears = ! empty($writableYearIds))

    <div class="d-flex align-items-center justify-content-between mb-4">
        <h1 class="h4 fw-semibold mb-0">เพิ่มนักเรียน</h1>
        <a href="{{ route('students.index') }}" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left" aria-hidden="true"></i> ย้อนกลับ
        </a>
    </div>

    @unless ($hasWritableYears)
        <div class="alert alert-warning" role="alert">
            ไม่มีปีการศึกษาที่เปิดให้บันทึกข้อมูลในขณะนี้
        </div>
    @endunless

    <div class="card p-4">
        <form method="POST" action="{{ route('students.store') }}">
            @csrf
            <fieldset @disabled(! $hasWritableYears)>
                <h2 class="h6 fw-semibold mb-3">ข้อมูลนักเรียน</h2>
                @include('students._student_fields', ['showStudentStatus' => false])

                <hr class="my-4">
                <h2 class="h6 fw-semibold mb-3">ข้อมูลชั้นเรียน</h2>

                <div class="row g-3 mb-3">
                    <div class="col-12 col-md-3">
                        <label class="form-label" for="academic_year_id">ปีการศึกษา</label>
                        <select name="academic_year_id" id="academic_year_id" class="form-select @error('academic_year_id') is-invalid @enderror" required>
                            <option value="">-- เลือกปีการศึกษา --</option>
                            @foreach ($academicYears as $year)
                                @php($isWritable = in_array((int) $year->id, $writableYearIds, true))
                                <option value="{{ $year->id }}" @selected((int) $selectedYearId === (int) $year->id) @disabled(! $isWritable)>
                                    พ.ศ. {{ $year->year_be }} @if (! $isWritable) (ปิดรับข้อมูล) @endif
                                </option>
                            @endforeach
                        </select>
                        @error('academic_year_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>

                    @include('students._class_group_field', [
                        'fieldIdSuffix' => 'create',
                        'academicYearSelector' => '#academic_year_id',
                        'initialClassGroups' => $initialClassGroups ?? [],
                        'disabled' => ! $hasWritableYears,
                    ])

                    <div class="col-12 col-md-2">
                        <label class="form-label" for="student_number">เลขที่</label>
                        <input type="number" id="student_number" name="student_number" min="1"
                            max="{{ \App\Models\StudentEnrollment::MAX_STUDENT_NUMBER }}" step="1" inputmode="numeric"
                            value="{{ old('student_number') }}" class="form-control @error('student_number') is-invalid @enderror" required>
                        @error('student_number') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                </div>

                <input type="hidden" name="enrollment_status" value="{{ \App\Models\StudentEnrollment::STATUS_ENROLLED }}">
            </fieldset>

            <div class="d-flex justify-content-end gap-2 mt-4">
                <a href="{{ route('students.index') }}" class="btn btn-outline-secondary">ยกเลิก</a>
                <button type="submit" class="btn btn-primary" @disabled(! $hasWritableYears)>
                    <i class="bi bi-check-lg" aria-hidden="true"></i> บันทึกนักเรียน
                </button>
            </div>
        </form>
    </div>
@endsection
