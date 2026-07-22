@extends('layouts.app')

@section('title', 'เตรียมไฟล์เลื่อนชั้น')

@section('content')
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4">
        <h1 class="h4 fw-semibold mb-0">เตรียมไฟล์เลื่อนชั้น</h1>
        <a href="{{ route('students.index') }}" class="btn btn-outline-secondary d-flex align-items-center gap-2">
            <i class="bi bi-arrow-left" aria-hidden="true"></i>
            <span>กลับรายชื่อนักเรียน</span>
        </a>
    </div>

    <div class="card p-4">
        <form method="POST" action="{{ route('students.promotions.workbook') }}">
            @csrf

            <div class="row g-3 align-items-end">
                <div class="col-12 col-md-5">
                    <label for="source_academic_year_id" class="form-label">ปีการศึกษาต้นทาง</label>
                    <select id="source_academic_year_id" name="source_academic_year_id"
                        class="form-select @error('source_academic_year_id') is-invalid @enderror" required>
                        <option value="">-- เลือกปีต้นทาง --</option>
                        @foreach ($academicYears as $year)
                            <option value="{{ $year->id }}" @selected((int) $selectedSourceYearId === (int) $year->id)>
                                พ.ศ. {{ $year->year_be }} ({{ number_format($year->student_enrollments_count) }} คน)
                            </option>
                        @endforeach
                    </select>
                    @error('source_academic_year_id')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>

                <div class="col-12 col-md-2 d-none d-md-flex justify-content-center pb-2" aria-hidden="true">
                    <i class="bi bi-arrow-right fs-4 text-muted"></i>
                </div>

                <div class="col-12 col-md-5">
                    <label for="target_academic_year_id" class="form-label">ปีการศึกษาปลายทาง</label>
                    <select id="target_academic_year_id" name="target_academic_year_id"
                        class="form-select @error('target_academic_year_id') is-invalid @enderror" required>
                        <option value="">-- เลือกปีปลายทาง --</option>
                        @foreach ($academicYears as $year)
                            @php($isWritable = in_array((int) $year->id, $writableTargetYearIds, true))
                            <option value="{{ $year->id }}" @selected((int) $selectedTargetYearId === (int) $year->id) @disabled(! $isWritable)>
                                พ.ศ. {{ $year->year_be }} @unless ($isWritable) (ปิดรับข้อมูล) @endunless
                            </option>
                        @endforeach
                    </select>
                    @error('target_academic_year_id')
                        <div class="invalid-feedback">{{ $message }}</div>
                    @enderror
                </div>
            </div>

            <div class="d-flex justify-content-end mt-4">
                <button type="submit" class="btn btn-primary d-flex align-items-center gap-2">
                    <i class="bi bi-file-earmark-excel" aria-hidden="true"></i>
                    <span>สร้างไฟล์ Excel</span>
                </button>
            </div>
        </form>
    </div>
@endsection
