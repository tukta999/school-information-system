{{--
    ฟิลด์ข้อมูลรางวัลสถานศึกษา ใช้ร่วมกันทั้งหน้าเพิ่มและแก้ไข
    ตัวแปรที่ต้องส่งมา: $award (Award|null), $academicYears, $currentYear (nullable)
--}}
@php
    $award ??= null;
    $isEdit = $award !== null;

    $schoolNameValue = $schoolName ?? $award?->school_name_snapshot ?? '';
    $selectedPersonnel ??= [];
@endphp

<section class="school-award-form-surface mb-4" aria-labelledby="schoolAwardInformationHeading">
    <div class="school-award-section-header">
        <span class="school-award-section-icon" aria-hidden="true">
            <i class="bi bi-trophy-fill"></i>
        </span>
        <h2 id="schoolAwardInformationHeading" class="h6 fw-semibold mb-0">ข้อมูลรางวัล</h2>
    </div>
    <div class="school-award-section-body">

        {{-- แถว 1 — ชื่อสถานศึกษา (readonly จากการตั้งค่าระบบ) --}}
        <div class="row g-3 mb-4">
            <div class="col-12">
                <label class="form-label fw-medium text-muted small text-uppercase tracking-wide mb-1">
                    สถานศึกษา
                </label>
                <div class="school-award-school-context">
                    <i class="bi bi-building text-primary"></i>
                    <span class="fw-semibold">{{ $schoolNameValue }}</span>
                    <span class="ms-auto badge text-bg-light border small">จากการตั้งค่าระบบ</span>
                </div>
            </div>
        </div>

        {{-- แถว 2 — ปีการศึกษา / ชื่อรางวัล --}}
        <div class="row g-3 mb-3">
            <div class="col-12 col-sm-4 col-md-3">
                <label class="form-label fw-medium">
                    ปีการศึกษา <span class="text-danger">*</span>
                </label>
                <select name="academic_year_id"
                        id="schoolAwardAcademicYear"
                        class="form-select @error('academic_year_id') is-invalid @enderror"
                        required
                        @if ($isEdit) disabled @endif>
                    @foreach ($academicYears as $year)
                        <option value="{{ $year->id }}"
                            data-start-date="{{ $year->start_date?->format('Y-m-d') }}"
                            data-end-date="{{ $year->end_date?->format('Y-m-d') }}"
                            data-is-closed="{{ $year->isClosed() ? 'true' : 'false' }}"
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
                    @foreach ($organizationalUnits as $unit)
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
                       id="schoolAwardDate"
                       name="award_date"
                       value="{{ old('award_date', $award?->award_date?->format('Y-m-d')) }}"
                       class="form-control @error('award_date') is-invalid @enderror"
                       required
                       data-be-datepicker>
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
</section>

<section class="school-award-form-surface mb-4" aria-labelledby="schoolAwardPersonnelHeading">
    <div class="school-award-section-header school-award-form-personnel-header justify-content-between">
        <div class="d-flex align-items-center gap-2">
            <span class="school-award-section-icon is-personnel" aria-hidden="true">
                <i class="bi bi-person-badge-fill"></i>
            </span>
            <h2 id="schoolAwardPersonnelHeading" class="h6 fw-semibold mb-0">ครู/บุคลากรผู้รับผิดชอบ</h2>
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
    <div class="school-award-section-body py-3">
        <div id="selectedPersonnelList" class="mb-1"></div>
        <div id="selectedPersonnelEmpty"
             class="text-muted small py-2 @if(!empty($selectedPersonnel)) d-none @endif">
            <i class="bi bi-info-circle me-1"></i>ยังไม่ได้เลือกครู/บุคลากร
        </div>

        <div id="schoolAwardPickerData"
             data-search-personnel-url="{{ route('awards.personnel.search') }}"
             data-initial-personnel="{{ json_encode($selectedPersonnel, JSON_UNESCAPED_UNICODE) }}">
        </div>
    </div>
</section>

{{-- JS: แสดง/ซ่อนช่อง award_level_other --}}
@once
<script>
    document.addEventListener('DOMContentLoaded', function () {
        const sel   = document.getElementById('awardLevelSelect');
        const wrap  = document.getElementById('awardLevelOtherWrap');
        if (sel && wrap) {
            sel.addEventListener('change', function () {
                wrap.style.display = this.value === 'other' ? '' : 'none';
            });
        }

        const yearSelect = document.getElementById('schoolAwardAcademicYear');
        const awardDate = document.getElementById('schoolAwardDate');
        const closedYearReason = document.getElementById('closedYearAttachmentReason');
        const syncDateRange = function () {
            if (!yearSelect) return;

            const option = yearSelect.options[yearSelect.selectedIndex];
            const startDate = option?.dataset.startDate || '';
            const endDate = option?.dataset.endDate || '';

            if (awardDate) {
                startDate ? awardDate.setAttribute('min', startDate) : awardDate.removeAttribute('min');
                endDate ? awardDate.setAttribute('max', endDate) : awardDate.removeAttribute('max');
            }

            closedYearReason?.classList.toggle('d-none', option?.dataset.isClosed !== 'true');
        };

        yearSelect?.addEventListener('change', syncDateRange);
        syncDateRange();
    });
</script>
@endonce
