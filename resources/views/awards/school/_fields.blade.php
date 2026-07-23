{{--
    ฟิลด์ข้อมูลรางวัลสถานศึกษา ใช้ร่วมกันทั้งหน้าเพิ่มและแก้ไข
    ตัวแปรที่ต้องส่งมา: $award (Award|null), $academicYears, $currentYear (nullable)
--}}
@php
    $award ??= null;
    $isEdit = $award !== null;

    // ชื่อสถานศึกษา: ใช้ค่า snapshot เดิม (กรณีแก้ไข) หรือจากการตั้งค่าระบบ (กรณีสร้างใหม่)
    $schoolNameValue = old('school_name_snapshot',
        $award?->school_name_snapshot ?? config('school.name', config('app.name'))
    );

    $selectedPersonnel = old('_selected_personnel_json')
        ? json_decode(old('_selected_personnel_json'), true)
        : ($award ? $award->personnel->map(fn ($p) => [
            'id'        => $p->id,
            'prefix'    => $p->pivot->prefix,
            'first_name'=> $p->pivot->first_name,
            'last_name' => $p->pivot->last_name,
            'duty_role' => $p->pivot->duty_role,
          ])->values()->all() : []);
@endphp

{{-- ═══════════════════════════════════════════════════════
     CARD 1 — ข้อมูลพื้นฐาน
     ═══════════════════════════════════════════════════════ --}}
<div class="card shadow-sm mb-4">
    <div class="card-header bg-white border-bottom py-3 px-4 d-flex align-items-center gap-2">
        <span class="d-flex align-items-center justify-content-center bg-primary bg-opacity-10 rounded-2"
              style="width:2rem;height:2rem">
            <i class="bi bi-trophy-fill text-primary small"></i>
        </span>
        <span class="fw-semibold">ข้อมูลรางวัล</span>
    </div>
    <div class="card-body px-4 py-4">

        {{-- แถว 1 — ชื่อสถานศึกษา (readonly จากการตั้งค่าระบบ) --}}
        <div class="row g-3 mb-4">
            <div class="col-12">
                <label class="form-label fw-medium text-muted small text-uppercase tracking-wide mb-1">
                    สถานศึกษา
                </label>
                <div class="d-flex align-items-center gap-2 bg-light rounded-3 px-3 py-2 border">
                    <i class="bi bi-building text-primary"></i>
                    <span class="fw-semibold">{{ $schoolNameValue }}</span>
                    <span class="ms-auto badge text-bg-secondary opacity-75 small">จากการตั้งค่าระบบ</span>
                </div>
                {{-- ส่งค่าผ่าน hidden input — ยังต้องผ่าน validation --}}
                <input type="hidden" name="school_name_snapshot" value="{{ $schoolNameValue }}">
                @error('school_name_snapshot')
                    <div class="text-danger small mt-1"><i class="bi bi-exclamation-circle me-1"></i>{{ $message }}</div>
                @enderror
            </div>
        </div>

        {{-- แถว 2 — ปีการศึกษา / ชื่อรางวัล --}}
        <div class="row g-3 mb-3">
            <div class="col-12 col-sm-4 col-md-3">
                <label class="form-label fw-medium">
                    ปีการศึกษา <span class="text-danger">*</span>
                </label>
                <select name="academic_year_id"
                        class="form-select @error('academic_year_id') is-invalid @enderror"
                        required
                        @if ($isEdit) disabled @endif>
                    @foreach ($academicYears as $year)
                        <option value="{{ $year->id }}"
                            @selected(old('academic_year_id', $award?->academic_year_id ?? optional($currentYear ?? null)->id) == $year->id)>
                            พ.ศ. {{ $year->year_be }}{{ $year->isClosed() ? ' (ปิดแล้ว)' : '' }}
                        </option>
                    @endforeach
                </select>
                @if ($isEdit)
                    <input type="hidden" name="academic_year_id" value="{{ $award->academic_year_id }}">
                @endif
                @error('academic_year_id')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
            <div class="col-12 col-sm-8 col-md-9">
                <label class="form-label fw-medium">
                    ชื่อรางวัล <span class="text-danger">*</span>
                </label>
                <input type="text"
                       name="title"
                       value="{{ old('title', $award?->title) }}"
                       class="form-control @error('title') is-invalid @enderror"
                       placeholder="เช่น รางวัลโรงเรียนพระราชทาน"
                       required>
                @error('title')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
        </div>

        {{-- แถว 3 — หมวด/ประเภทรางวัล / ชื่อการแข่งขัน/เวที / กลุ่มสาระฯ --}}
        <div class="row g-3 mb-3">
            <div class="col-12 col-md-4">
                <label class="form-label fw-medium">หมวด/ประเภทรางวัล</label>
                <input type="text"
                       name="category"
                       value="{{ old('category', $award?->category) }}"
                       class="form-control @error('category') is-invalid @enderror"
                       placeholder="เช่น ด้านวิชาการ, ด้านคุณธรรม">
                @error('category')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
            <div class="col-12 col-md-4">
                <label class="form-label fw-medium">ชื่อการแข่งขัน/เวที</label>
                <input type="text"
                       name="competition_name"
                       value="{{ old('competition_name', $award?->competition_name) }}"
                       class="form-control @error('competition_name') is-invalid @enderror"
                       placeholder="เช่น การประเมินโรงเรียนพระราชทาน">
                @error('competition_name')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
            <div class="col-12 col-md-4">
                <label class="form-label fw-medium">กลุ่มสาระฯ / กลุ่มงาน</label>
                <select name="organizational_unit_id"
                        class="form-select @error('organizational_unit_id') is-invalid @enderror">
                    <option value="">— ไม่ระบุ —</option>
                    @foreach (\App\Models\OrganizationalUnit::active()->orderBy('sort_order')->orderBy('name_th')->get() as $unit)
                        <option value="{{ $unit->id }}"
                            @selected(old('organizational_unit_id', $award?->organizational_unit_id) == $unit->id)>
                            {{ $unit->name_th }}
                        </option>
                    @endforeach
                </select>
                @error('organizational_unit_id')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
        </div>

        {{-- แถว 4 — ระดับรางวัล / ผลรางวัล/อันดับ --}}
        <div class="row g-3 mb-3">
            <div class="col-12 col-sm-5 col-md-4">
                <label class="form-label fw-medium">
                    ระดับรางวัล <span class="text-danger">*</span>
                </label>
                <select name="award_level"
                        id="awardLevelSelect"
                        class="form-select @error('award_level') is-invalid @enderror"
                        required>
                    @foreach (\App\Models\Award::ALLOWED_AWARD_LEVELS as $level)
                        <option value="{{ $level }}"
                            @selected(old('award_level', $award?->award_level) === $level)>
                            {{ \App\Models\Award::LEVEL_LABELS[$level] }}
                        </option>
                    @endforeach
                    <option value="{{ \App\Models\Award::LEVEL_OTHER }}"
                        @selected(old('award_level', $award?->award_level) === \App\Models\Award::LEVEL_OTHER)>
                        อื่น ๆ
                    </option>
                </select>
                @error('award_level')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
            <div class="col-12 col-sm-7 col-md-5"
                 id="awardLevelOtherWrap"
                 style="{{ old('award_level', $award?->award_level) === \App\Models\Award::LEVEL_OTHER ? '' : 'display:none;' }}">
                <label class="form-label fw-medium">ระบุระดับรางวัล</label>
                <input type="text"
                       name="award_level_other"
                       value="{{ old('award_level_other', $award?->award_level_other) }}"
                       class="form-control @error('award_level_other') is-invalid @enderror"
                       placeholder="ระบุระดับรางวัล">
                @error('award_level_other')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
            <div class="col-12 col-md-5">
                <label class="form-label fw-medium">ผลรางวัล / อันดับ</label>
                <input type="text"
                       name="result"
                       value="{{ old('result', $award?->result) }}"
                       class="form-control @error('result') is-invalid @enderror"
                       placeholder="เช่น เหรียญทอง, อันดับ 1, ชนะเลิศ">
                @error('result')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
        </div>

        {{-- แถว 5 — หน่วยงานผู้จัด / วันที่ / สถานที่ --}}
        <div class="row g-3 mb-3">
            <div class="col-12 col-md-4">
                <label class="form-label fw-medium">หน่วยงานผู้จัด / ผู้มอบ</label>
                <input type="text"
                       name="organizer"
                       value="{{ old('organizer', $award?->organizer) }}"
                       class="form-control @error('organizer') is-invalid @enderror"
                       placeholder="เช่น กระทรวงศึกษาธิการ">
                @error('organizer')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
            <div class="col-12 col-sm-6 col-md-4">
                <label class="form-label fw-medium">
                    วันที่ได้รับรางวัล <span class="text-danger">*</span>
                </label>
                <input type="date"
                       name="award_date"
                       value="{{ old('award_date', $award?->award_date?->format('Y-m-d')) }}"
                       class="form-control @error('award_date') is-invalid @enderror"
                       required>
                @error('award_date')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
            <div class="col-12 col-sm-6 col-md-4">
                <label class="form-label fw-medium">สถานที่จัดงาน</label>
                <input type="text"
                       name="venue"
                       value="{{ old('venue', $award?->venue) }}"
                       class="form-control @error('venue') is-invalid @enderror"
                       placeholder="เช่น กรุงเทพมหานคร">
                @error('venue')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
        </div>

        {{-- แถว 6 — คำอธิบาย / หมายเหตุ --}}
        <div class="row g-3">
            <div class="col-12 col-md-6">
                <label class="form-label fw-medium">คำอธิบาย</label>
                <textarea name="description"
                          class="form-control @error('description') is-invalid @enderror"
                          rows="3"
                          placeholder="รายละเอียดเพิ่มเติมเกี่ยวกับรางวัล (ไม่บังคับ)">{{ old('description', $award?->description) }}</textarea>
                @error('description')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
            <div class="col-12 col-md-6">
                <label class="form-label fw-medium">หมายเหตุ</label>
                <textarea name="notes"
                          class="form-control @error('notes') is-invalid @enderror"
                          rows="3"
                          placeholder="หมายเหตุหรือข้อมูลเพิ่มเติม (ไม่บังคับ)">{{ old('notes', $award?->notes) }}</textarea>
                @error('notes')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
        </div>

    </div>
</div>

{{-- ═══════════════════════════════════════════════════════
     CARD 2 — ครู/บุคลากรผู้รับผิดชอบ
     ═══════════════════════════════════════════════════════ --}}
<div class="card shadow-sm mb-4">
    <div class="card-header bg-white border-bottom py-3 px-4 d-flex align-items-center justify-content-between">
        <div class="d-flex align-items-center gap-2">
            <span class="d-flex align-items-center justify-content-center bg-primary bg-opacity-10 rounded-2"
                  style="width:2rem;height:2rem">
                <i class="bi bi-person-badge-fill text-primary small"></i>
            </span>
            <span class="fw-semibold">ครู/บุคลากรผู้รับผิดชอบ</span>
            <span class="badge text-bg-light border text-muted small">ไม่บังคับ</span>
        </div>
        <button type="button"
                class="btn btn-outline-primary btn-sm d-flex align-items-center gap-1"
                data-bs-toggle="modal"
                data-bs-target="#personnelPickerModal">
            <i class="bi bi-search"></i>
            <span>เลือกบุคลากร</span>
        </button>
    </div>
    <div class="card-body px-4 py-3">
        <div id="selectedPersonnelList" class="mb-1"></div>
        <div id="selectedPersonnelEmpty"
             class="text-muted small py-2 @if(!empty($selectedPersonnel)) d-none @endif">
            <i class="bi bi-info-circle me-1"></i>ยังไม่ได้เลือกครู/บุคลากร
        </div>

        <div id="schoolAwardPickerData"
             data-search-personnel-url="{{ route('awards.personnel.search') }}"
             data-initial-personnel="{{ json_encode($selectedPersonnel) }}">
        </div>
    </div>
</div>

{{-- JS: แสดง/ซ่อนช่อง award_level_other --}}
@once
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const sel   = document.getElementById('awardLevelSelect');
        const wrap  = document.getElementById('awardLevelOtherWrap');
        if (!sel || !wrap) return;
        sel.addEventListener('change', function () {
            wrap.style.display = this.value === 'other' ? '' : 'none';
        });
    });
</script>
@endonce
