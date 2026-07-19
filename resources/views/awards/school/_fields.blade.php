{{-- ฟิลด์ข้อมูลรางวัลสถานศึกษา ใช้ร่วมกันทั้งหน้าเพิ่มและแก้ไข --}}
@php
    $award = $award ?? null;
    $selectedPersonnel = old('_selected_personnel_json') ? json_decode(old('_selected_personnel_json'), true) : ($award ? $award->personnel->map(fn ($p) => [
        'id' => $p->id,
        'prefix' => $p->pivot->prefix,
        'first_name' => $p->pivot->first_name,
        'last_name' => $p->pivot->last_name,
        'duty_role' => $p->pivot->duty_role,
    ])->values()->all() : []);
@endphp

<div class="row g-3 mb-3">
    <div class="col-12 col-md-3">
        <label class="form-label">ปีการศึกษา</label>
        <select name="academic_year_id" class="form-select @error('academic_year_id') is-invalid @enderror" required @if ($award) disabled @endif>
            @foreach ($academicYears as $year)
                <option value="{{ $year->id }}" @selected(old('academic_year_id', $award?->academic_year_id ?? optional($currentYear ?? null)->id) == $year->id)>
                    พ.ศ. {{ $year->year_be }} @if ($year->isClosed()) (ปิดแล้ว) @endif
                </option>
            @endforeach
        </select>
        @if ($award)
            <input type="hidden" name="academic_year_id" value="{{ $award->academic_year_id }}">
        @endif
        @error('academic_year_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    <div class="col-12 col-md-5">
        <label class="form-label">ชื่อรางวัล</label>
        <input type="text" name="title" value="{{ old('title', $award?->title) }}" class="form-control @error('title') is-invalid @enderror" required>
        @error('title') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    <div class="col-12 col-md-4">
        <label class="form-label">ชื่อสถานศึกษา</label>
        <input type="text" name="school_name_snapshot" value="{{ old('school_name_snapshot', $award?->school_name_snapshot) }}" class="form-control @error('school_name_snapshot') is-invalid @enderror" required>
        @error('school_name_snapshot') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-12 col-md-4">
        <label class="form-label">หมวด/ประเภทรางวัล</label>
        <input type="text" name="category" value="{{ old('category', $award?->category) }}" class="form-control @error('category') is-invalid @enderror">
        @error('category') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    <div class="col-12 col-md-4">
        <label class="form-label">ชื่อการแข่งขัน/เวที</label>
        <input type="text" name="competition_name" value="{{ old('competition_name', $award?->competition_name) }}" class="form-control @error('competition_name') is-invalid @enderror">
        @error('competition_name') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    <div class="col-12 col-md-4">
        <label class="form-label">กลุ่มสาระฯ/กลุ่มงาน</label>
        <select name="organizational_unit_id" class="form-select @error('organizational_unit_id') is-invalid @enderror">
            <option value="">-- ไม่ระบุ --</option>
            @foreach (\App\Models\OrganizationalUnit::orderBy('sort_order')->get() as $unit)
                <option value="{{ $unit->id }}" @selected(old('organizational_unit_id', $award?->organizational_unit_id) == $unit->id)>{{ $unit->name_th }}</option>
            @endforeach
        </select>
        @error('organizational_unit_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-12 col-md-3">
        <label class="form-label">ระดับรางวัล</label>
        <select name="award_level" id="awardLevelSelect" class="form-select @error('award_level') is-invalid @enderror" required>
            @foreach (\App\Models\Award::ALLOWED_AWARD_LEVELS as $level)
                <option value="{{ $level }}" @selected(old('award_level', $award?->award_level) === $level)>{{ $level }}</option>
            @endforeach
        </select>
        @error('award_level') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    <div class="col-12 col-md-5" id="awardLevelOtherWrap" style="{{ old('award_level', $award?->award_level) === \App\Models\Award::LEVEL_OTHER ? '' : 'display:none;' }}">
        <label class="form-label">ระบุระดับรางวัล (อื่น ๆ)</label>
        <input type="text" name="award_level_other" value="{{ old('award_level_other', $award?->award_level_other) }}" class="form-control @error('award_level_other') is-invalid @enderror">
        @error('award_level_other') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    <div class="col-12 col-md-4">
        <label class="form-label">ผลรางวัล/อันดับ</label>
        <input type="text" name="result" value="{{ old('result', $award?->result) }}" class="form-control @error('result') is-invalid @enderror">
        @error('result') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-12 col-md-4">
        <label class="form-label">หน่วยงานผู้จัด/ผู้มอบ</label>
        <input type="text" name="organizer" value="{{ old('organizer', $award?->organizer) }}" class="form-control @error('organizer') is-invalid @enderror">
        @error('organizer') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    <div class="col-12 col-md-2">
        <label class="form-label">วันที่ได้รับรางวัล</label>
        <input type="date" name="award_date" value="{{ old('award_date', $award?->award_date?->format('Y-m-d')) }}" class="form-control @error('award_date') is-invalid @enderror" required>
        @error('award_date') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
    <div class="col-12 col-md-3">
        <label class="form-label">สถานที่</label>
        <input type="text" name="venue" value="{{ old('venue', $award?->venue) }}" class="form-control @error('venue') is-invalid @enderror">
        @error('venue') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-12">
        <label class="form-label">คำอธิบาย</label>
        <textarea name="description" class="form-control @error('description') is-invalid @enderror" rows="3">{{ old('description', $award?->description) }}</textarea>
        @error('description') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
</div>

<div class="row g-3 mb-3">
    <div class="col-12">
        <label class="form-label">หมายเหตุ</label>
        <textarea name="notes" class="form-control @error('notes') is-invalid @enderror" rows="2">{{ old('notes', $award?->notes) }}</textarea>
        @error('notes') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>
</div>

<hr class="my-4">
<div class="d-flex align-items-center justify-content-between mb-2">
    <h2 class="h6 fw-semibold mb-0">ครู/บุคลากรผู้รับผิดชอบ</h2>
    <button type="button" class="btn btn-outline-primary btn-sm" data-bs-toggle="modal" data-bs-target="#personnelPickerModal">
        <i class="bi bi-search"></i> ค้นหาครู/บุคลากร
    </button>
</div>
<div id="selectedPersonnelList" class="mb-2"></div>
<div id="selectedPersonnelEmpty" class="text-muted small @if(!empty($selectedPersonnel)) d-none @endif">ยังไม่ได้เลือกครู/บุคลากร</div>

<div id="schoolAwardPickerData"
    data-search-personnel-url="{{ route('awards.personnel.search') }}"
    data-initial-personnel="{{ json_encode($selectedPersonnel) }}"
></div>
