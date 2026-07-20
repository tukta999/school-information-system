{{-- ฟิลด์ข้อมูลรางวัลนักเรียน ใช้ร่วมกันทั้งหน้าเพิ่มและแก้ไข --}}
@php
    $award = $award ?? null;
    $selectedStudents = old('_selected_students_json')
        ? json_decode(old('_selected_students_json'), true)
        : ($award ? $award->studentRecipients->map(fn ($r) => [
            'id'             => $r->student_enrollment_id,
            'student_code'   => $r->student_code,
            'prefix'         => $r->prefix,
            'first_name'     => $r->first_name,
            'last_name'      => $r->last_name,
            'class_code'     => $r->class_code,
            'student_number' => $r->student_number,
        ])->values()->all() : []);
    $selectedPersonnel = old('_selected_personnel_json')
        ? json_decode(old('_selected_personnel_json'), true)
        : ($award ? $award->personnel->map(fn ($p) => [
            'id'         => $p->id,
            'prefix'     => $p->pivot->prefix,
            'first_name' => $p->pivot->first_name,
            'last_name'  => $p->pivot->last_name,
            'duty_role'  => $p->pivot->duty_role,
        ])->values()->all() : []);
    $awardLevelLabels = [
        'school'        => 'ระดับโรงเรียน',
        'network'       => 'ระดับกลุ่มโรงเรียน',
        'district'      => 'ระดับเขตพื้นที่การศึกษา',
        'province'      => 'ระดับจังหวัด',
        'region'        => 'ระดับภาค',
        'national'      => 'ระดับประเทศ',
        'international' => 'ระดับนานาชาติ',
        'other'         => 'อื่น ๆ',
    ];
@endphp

{{-- ======================== Card 1: ข้อมูลรางวัล ======================== --}}
<div class="card mb-4">
    <div class="card-header bg-white d-flex align-items-center gap-2 py-3">
        <i class="bi bi-trophy-fill text-primary"></i>
        <span class="fw-semibold">ข้อมูลรางวัล</span>
    </div>
    <div class="card-body">

        {{-- Row 1: ปีการศึกษา / ชื่อรางวัล / ระดับรางวัล --}}
        <div class="row g-3 mb-3">
            <div class="col-12 col-sm-6 col-md-3">
                <label class="form-label fw-medium">ปีการศึกษา <span class="text-danger">*</span></label>
                <select name="academic_year_id" id="academicYearSelect"
                    class="form-select @error('academic_year_id') is-invalid @enderror"
                    required @if ($award) disabled @endif>
                    @foreach ($academicYears as $year)
                        <option value="{{ $year->id }}"
                            @selected(old('academic_year_id', $award?->academic_year_id ?? optional($currentYear ?? null)->id) == $year->id)>
                            พ.ศ. {{ $year->year_be }}{{ $year->isClosed() ? ' (ปิดแล้ว)' : '' }}
                        </option>
                    @endforeach
                </select>
                @if ($award)
                    <input type="hidden" name="academic_year_id" value="{{ $award->academic_year_id }}">
                @endif
                @error('academic_year_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="col-12 col-sm-12 col-md-6">
                <label class="form-label fw-medium">ชื่อรางวัล <span class="text-danger">*</span></label>
                <input type="text" name="title"
                    value="{{ old('title', $award?->title) }}"
                    class="form-control @error('title') is-invalid @enderror"
                    placeholder="เช่น รางวัลชนะเลิศวิทยาศาสตร์โอลิมปิก"
                    required>
                @error('title') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="col-12 col-sm-6 col-md-3">
                <label class="form-label fw-medium">ระดับรางวัล <span class="text-danger">*</span></label>
                <select name="award_level" id="awardLevelSelect"
                    class="form-select @error('award_level') is-invalid @enderror" required>
                    @foreach (\App\Models\Award::ALLOWED_AWARD_LEVELS as $level)
                        <option value="{{ $level }}"
                            @selected(old('award_level', $award?->award_level) === $level)>
                            {{ $awardLevelLabels[$level] ?? $level }}
                        </option>
                    @endforeach
                </select>
                @error('award_level') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
        </div>

        {{-- Row 1b: ระดับรางวัล อื่นๆ (แสดงเฉพาะกรณีเลือก "อื่น ๆ") --}}
        <div class="row g-3 mb-3" id="awardLevelOtherWrap"
            style="{{ old('award_level', $award?->award_level) === \App\Models\Award::LEVEL_OTHER ? '' : 'display:none;' }}">
            <div class="col-12 col-md-6">
                <label class="form-label fw-medium">ระบุระดับรางวัล (กรณีเลือก "อื่น ๆ")</label>
                <input type="text" name="award_level_other"
                    value="{{ old('award_level_other', $award?->award_level_other) }}"
                    class="form-control @error('award_level_other') is-invalid @enderror"
                    placeholder="ระบุระดับรางวัล">
                @error('award_level_other') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
        </div>

        {{-- Row 2: ชื่อการแข่งขัน/เวที / ผลรางวัล/อันดับ / วันที่ได้รับรางวัล --}}
        <div class="row g-3 mb-3">
            <div class="col-12 col-md-4">
                <label class="form-label fw-medium">ชื่อการแข่งขัน/เวที</label>
                <input type="text" name="competition_name"
                    value="{{ old('competition_name', $award?->competition_name) }}"
                    class="form-control @error('competition_name') is-invalid @enderror"
                    placeholder="เช่น การแข่งขันวิทยาศาสตร์โอลิมปิกระดับชาติ">
                @error('competition_name') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="col-12 col-md-4">
                <label class="form-label fw-medium">ผลรางวัล/อันดับ</label>
                <input type="text" name="result"
                    value="{{ old('result', $award?->result) }}"
                    class="form-control @error('result') is-invalid @enderror"
                    placeholder="เช่น เหรียญทอง, อันดับ 1">
                @error('result') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="col-12 col-md-4">
                <label class="form-label fw-medium">วันที่ได้รับรางวัล <span class="text-danger">*</span></label>
                <input type="date" name="award_date"
                    value="{{ old('award_date', $award?->award_date?->format('Y-m-d')) }}"
                    class="form-control @error('award_date') is-invalid @enderror" required>
                @error('award_date') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
        </div>

        {{-- Row 3: หน่วยงานผู้จัด/ผู้มอบ / สถานที่ / กลุ่มสาระฯ/กลุ่มงาน --}}
        <div class="row g-3 mb-3">
            <div class="col-12 col-md-4">
                <label class="form-label fw-medium">หน่วยงานผู้จัด/ผู้มอบ</label>
                <input type="text" name="organizer"
                    value="{{ old('organizer', $award?->organizer) }}"
                    class="form-control @error('organizer') is-invalid @enderror"
                    placeholder="เช่น สำนักงานเขตพื้นที่การศึกษา">
                @error('organizer') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="col-12 col-md-4">
                <label class="form-label fw-medium">สถานที่</label>
                <input type="text" name="venue"
                    value="{{ old('venue', $award?->venue) }}"
                    class="form-control @error('venue') is-invalid @enderror"
                    placeholder="เช่น หอประชุมโรงเรียน">
                @error('venue') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="col-12 col-md-4">
                <label class="form-label fw-medium">กลุ่มสาระฯ/กลุ่มงาน</label>
                <select name="organizational_unit_id" class="form-select @error('organizational_unit_id') is-invalid @enderror">
                    <option value="">-- ไม่ระบุ --</option>
                    @foreach (\App\Models\OrganizationalUnit::orderBy('sort_order')->get() as $unit)
                        <option value="{{ $unit->id }}"
                            @selected(old('organizational_unit_id', $award?->organizational_unit_id) == $unit->id)>
                            {{ $unit->name_th }}
                        </option>
                    @endforeach
                </select>
                @error('organizational_unit_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
        </div>

        {{-- Row 4: คำอธิบาย / หมายเหตุ --}}
        <div class="row g-3">
            <div class="col-12">
                <label class="form-label fw-medium">คำอธิบาย</label>
                <textarea name="description" class="form-control @error('description') is-invalid @enderror" rows="3"
                    placeholder="รายละเอียดเพิ่มเติมเกี่ยวกับรางวัล">{{ old('description', $award?->description) }}</textarea>
                <div class="form-text">ไม่บังคับกรอก</div>
                @error('description') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
            <div class="col-12">
                <label class="form-label fw-medium">หมายเหตุ</label>
                <textarea name="notes" class="form-control @error('notes') is-invalid @enderror" rows="2"
                    placeholder="หมายเหตุภายใน (ถ้ามี)">{{ old('notes', $award?->notes) }}</textarea>
                <div class="form-text">ไม่บังคับกรอก</div>
                @error('notes') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
        </div>
    </div>
</div>

{{-- ======================== Card 2: ผู้ได้รับรางวัล ======================== --}}
<div class="card mb-4">
    <div class="card-header bg-white d-flex align-items-center gap-2 py-3">
        <i class="bi bi-people-fill text-primary"></i>
        <span class="fw-semibold">ผู้ได้รับรางวัล</span>
    </div>
    <div class="card-body">
        <div class="d-flex align-items-center justify-content-between mb-2">
            <label class="form-label fw-medium mb-0">นักเรียนผู้ได้รับรางวัล <span class="text-danger">*</span></label>
            <button type="button" class="btn btn-outline-primary btn-sm" data-bs-toggle="modal" data-bs-target="#studentPickerModal">
                <i class="bi bi-search"></i> ค้นหานักเรียน
            </button>
        </div>
        <div id="selectedStudentsList" class="mb-2"></div>
        <div id="selectedStudentsEmpty" class="text-muted small @if(!empty($selectedStudents)) d-none @endif">ยังไม่ได้เลือกนักเรียน</div>
        @error('student_enrollment_ids') <div class="text-danger small mb-3">{{ $message }}</div> @enderror

        <hr class="my-4">

        <div class="d-flex align-items-center justify-content-between mb-2">
            <label class="form-label fw-medium mb-0">ครูผู้ฝึกสอน/ผู้รับผิดชอบ</label>
            <button type="button" class="btn btn-outline-primary btn-sm" data-bs-toggle="modal" data-bs-target="#personnelPickerModal">
                <i class="bi bi-search"></i> ค้นหาครู/บุคลากร
            </button>
        </div>
        <div id="selectedPersonnelList" class="mb-2"></div>
        <div id="selectedPersonnelEmpty" class="text-muted small @if(!empty($selectedPersonnel)) d-none @endif">ยังไม่ได้เลือกครู/บุคลากร</div>

        <div id="studentAwardPickerData"
            data-search-students-url="{{ route('awards.students.search-students') }}"
            data-search-personnel-url="{{ route('awards.personnel.search') }}"
            data-initial-students="{{ json_encode($selectedStudents) }}"
            data-initial-personnel="{{ json_encode($selectedPersonnel) }}"
            data-academic-year-select="#academicYearSelect"
        ></div>
    </div>
    <div class="card-footer bg-white d-flex justify-content-end gap-2 py-3">
        <a href="{{ $award ? route('awards.students.show', $award) : route('awards.students.index') }}" class="btn btn-outline-secondary">ยกเลิก</a>
        <button type="submit" class="btn btn-primary">{{ $award ? 'บันทึกการแก้ไข' : 'บันทึก' }}</button>
    </div>
</div>
