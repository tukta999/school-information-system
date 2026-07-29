@php
    $award = $award ?? null;
    $selectedStudents = old('_selected_students_json')
        ? json_decode(old('_selected_students_json'), true)
        : ($award ? $award->studentRecipients->map(fn ($recipient) => [
            'id' => $recipient->student_enrollment_id,
            'student_code' => $recipient->student_code,
            'prefix' => $recipient->prefix,
            'first_name' => $recipient->first_name,
            'last_name' => $recipient->last_name,
            'class_code' => $recipient->class_code,
            'student_number' => $recipient->student_number,
        ])->values()->all() : []);
    $selectedPersonnel = old('_selected_personnel_json')
        ? json_decode(old('_selected_personnel_json'), true)
        : ($award ? $award->personnel->map(fn ($person) => [
            'id' => $person->id,
            'prefix' => $person->pivot->prefix,
            'first_name' => $person->pivot->first_name,
            'last_name' => $person->pivot->last_name,
            'duty_role' => $person->pivot->duty_role,
        ])->values()->all() : []);
@endphp

<section class="student-award-form-surface mb-4" aria-labelledby="studentAwardDetailsHeading">
    <div class="student-award-section-header">
        <span class="student-award-section-icon" aria-hidden="true">
            <i class="bi bi-trophy-fill"></i>
        </span>
        <div>
            <h2 id="studentAwardDetailsHeading" class="h6 fw-semibold mb-0">ข้อมูลรางวัล</h2>
            <span class="text-muted small">ข้อมูลการแข่งขันและผลรางวัล</span>
        </div>
    </div>

    <div class="student-award-section-body">
        <div class="row g-3 mb-3">
            <div class="col-12 col-sm-5 col-md-3">
                <label for="academicYearSelect" class="form-label fw-medium">
                    ปีการศึกษา <span class="text-danger">*</span>
                </label>
                <select name="academic_year_id"
                        id="academicYearSelect"
                        class="form-select @error('academic_year_id') is-invalid @enderror"
                        required
                        @if ($award) disabled @endif>
                    @foreach ($academicYears as $year)
                        <option value="{{ $year->id }}"
                                data-is-closed="{{ $year->isClosed() ? 'true' : 'false' }}"
                                @selected(old('academic_year_id', $award?->academic_year_id ?? optional($currentYear ?? null)->id) == $year->id)>
                            พ.ศ. {{ $year->year_be }}{{ $year->isClosed() ? ' (ปิดแล้ว)' : '' }}
                        </option>
                    @endforeach
                </select>
                @if ($award)
                    <input type="hidden" name="academic_year_id" value="{{ $award->academic_year_id }}">
                @endif
                @error('academic_year_id')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-12 col-md-6">
                <label for="studentAwardTitle" class="form-label fw-medium">
                    ชื่อรางวัล <span class="text-danger">*</span>
                </label>
                <input type="text"
                       id="studentAwardTitle"
                       name="title"
                       value="{{ old('title', $award?->title) }}"
                       class="form-control @error('title') is-invalid @enderror"
                       maxlength="255"
                       placeholder="เช่น รางวัลชนะเลิศการแข่งขันวิทยาศาสตร์"
                       required>
                @error('title')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-12 col-sm-7 col-md-3">
                <label for="awardLevelSelect" class="form-label fw-medium">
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
        </div>

        <div class="row g-3 mb-3"
             id="awardLevelOtherWrap"
             style="{{ old('award_level', $award?->award_level) === \App\Models\Award::LEVEL_OTHER ? '' : 'display:none;' }}">
            <div class="col-12 col-md-4 ms-md-auto">
                <label for="studentAwardLevelOther" class="form-label fw-medium">ระบุระดับรางวัล</label>
                <input type="text"
                       id="studentAwardLevelOther"
                       name="award_level_other"
                       value="{{ old('award_level_other', $award?->award_level_other) }}"
                       class="form-control @error('award_level_other') is-invalid @enderror"
                       maxlength="255"
                       placeholder="ระบุระดับรางวัล">
                @error('award_level_other')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
        </div>

        <div class="row g-3 mb-3">
            <div class="col-12 col-md-4">
                <label for="studentAwardCompetition" class="form-label fw-medium">ชื่อการแข่งขัน / เวที</label>
                <input type="text"
                       id="studentAwardCompetition"
                       name="competition_name"
                       value="{{ old('competition_name', $award?->competition_name) }}"
                       class="form-control @error('competition_name') is-invalid @enderror"
                       maxlength="255"
                       placeholder="เช่น การแข่งขันวิทยาศาสตร์ระดับชาติ">
                @error('competition_name')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-12 col-md-4">
                <label for="studentAwardResult" class="form-label fw-medium">ผลรางวัล / อันดับ</label>
                <input type="text"
                       id="studentAwardResult"
                       name="result"
                       value="{{ old('result', $award?->result) }}"
                       class="form-control @error('result') is-invalid @enderror"
                       maxlength="255"
                       placeholder="เช่น เหรียญทอง, อันดับ 1">
                @error('result')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-12 col-md-4">
                <label for="studentAwardDate" class="form-label fw-medium">
                    วันที่ได้รับรางวัล <span class="text-danger">*</span>
                </label>
                <input type="date"
                       id="studentAwardDate"
                       name="award_date"
                       value="{{ old('award_date', $award?->award_date?->format('Y-m-d')) }}"
                       class="form-control @error('award_date') is-invalid @enderror"
                       required
                       data-be-datepicker>
                @error('award_date')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
        </div>

        <div class="row g-3 mb-3">
            <div class="col-12 col-md-4">
                <label for="studentAwardOrganizer" class="form-label fw-medium">หน่วยงานผู้จัด / ผู้มอบ</label>
                <input type="text"
                       id="studentAwardOrganizer"
                       name="organizer"
                       value="{{ old('organizer', $award?->organizer) }}"
                       class="form-control @error('organizer') is-invalid @enderror"
                       maxlength="255"
                       placeholder="เช่น สำนักงานเขตพื้นที่การศึกษา">
                @error('organizer')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-12 col-md-4">
                <label for="studentAwardVenue" class="form-label fw-medium">สถานที่</label>
                <input type="text"
                       id="studentAwardVenue"
                       name="venue"
                       value="{{ old('venue', $award?->venue) }}"
                       class="form-control @error('venue') is-invalid @enderror"
                       maxlength="255"
                       placeholder="เช่น หอประชุมโรงเรียน">
                @error('venue')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-12 col-md-4">
                <label for="studentAwardUnit" class="form-label fw-medium">กลุ่มสาระ / งาน / ฝ่าย</label>
                <select name="organizational_unit_id"
                        id="studentAwardUnit"
                        class="form-select @error('organizational_unit_id') is-invalid @enderror">
                    <option value="">ไม่ระบุ</option>
                    @foreach (\App\Models\OrganizationalUnit::orderBy('sort_order')->get() as $unit)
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

        <div class="row g-3">
            <div class="col-12 col-md-6">
                <label for="studentAwardDescription" class="form-label fw-medium">คำอธิบาย</label>
                <textarea name="description"
                          id="studentAwardDescription"
                          class="form-control @error('description') is-invalid @enderror"
                          rows="3"
                          placeholder="รายละเอียดเพิ่มเติมเกี่ยวกับรางวัล">{{ old('description', $award?->description) }}</textarea>
                @error('description')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>

            <div class="col-12 col-md-6">
                <label for="studentAwardNotes" class="form-label fw-medium">หมายเหตุ</label>
                <textarea name="notes"
                          id="studentAwardNotes"
                          class="form-control @error('notes') is-invalid @enderror"
                          rows="3"
                          placeholder="หมายเหตุหรือข้อมูลเพิ่มเติม">{{ old('notes', $award?->notes) }}</textarea>
                @error('notes')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
        </div>
    </div>
</section>

<section class="student-award-form-surface mb-4" aria-labelledby="studentAwardRecipientsHeading">
    <div class="student-award-section-header">
        <span class="student-award-section-icon is-recipient" aria-hidden="true">
            <i class="bi bi-people-fill"></i>
        </span>
        <div>
            <h2 id="studentAwardRecipientsHeading" class="h6 fw-semibold mb-0">ผู้ได้รับรางวัลและผู้รับผิดชอบ</h2>
            <span class="text-muted small">นักเรียนและครูที่เกี่ยวข้องกับรางวัล</span>
        </div>
    </div>

    <div class="student-award-section-body p-0">
        <section class="student-award-picker-group" aria-labelledby="studentAwardStudentsHeading">
            <div class="student-award-picker-heading">
                <div>
                    <h3 id="studentAwardStudentsHeading" class="h6 fw-semibold mb-1">
                        นักเรียนผู้ได้รับรางวัล <span class="text-danger">*</span>
                    </h3>
                    <span class="text-muted small">เลือกได้มากกว่าหนึ่งคน</span>
                </div>
                <button type="button"
                        class="btn btn-outline-primary btn-sm d-flex align-items-center gap-1"
                        data-bs-toggle="modal"
                        data-bs-target="#studentPickerModal">
                    <i class="bi bi-search" aria-hidden="true"></i>
                    <span>เลือกนักเรียน</span>
                </button>
            </div>
            <div id="selectedStudentsList" class="student-award-selected-list mb-2" aria-live="polite"></div>
            <div id="selectedStudentsEmpty"
                 class="student-award-picker-empty @if(!empty($selectedStudents)) d-none @endif">
                <i class="bi bi-info-circle me-1" aria-hidden="true"></i>ยังไม่ได้เลือกนักเรียน
            </div>
            @error('student_enrollment_ids')
                <div class="text-danger small mt-2">{{ $message }}</div>
            @enderror
        </section>

        <section class="student-award-picker-group" aria-labelledby="studentAwardPersonnelHeading">
            <div class="student-award-picker-heading">
                <div>
                    <h3 id="studentAwardPersonnelHeading" class="h6 fw-semibold mb-1">
                        ครูผู้ฝึกสอน / ผู้รับผิดชอบ
                    </h3>
                    <span class="text-muted small">ไม่บังคับ</span>
                </div>
                <button type="button"
                        class="btn btn-outline-primary btn-sm d-flex align-items-center gap-1"
                        data-bs-toggle="modal"
                        data-bs-target="#personnelPickerModal">
                    <i class="bi bi-search" aria-hidden="true"></i>
                    <span>เลือกครู/บุคลากร</span>
                </button>
            </div>
            <div id="selectedPersonnelList" class="student-award-selected-list mb-2" aria-live="polite"></div>
            <div id="selectedPersonnelEmpty"
                 class="student-award-picker-empty @if(!empty($selectedPersonnel)) d-none @endif">
                <i class="bi bi-info-circle me-1" aria-hidden="true"></i>ยังไม่ได้เลือกครู/บุคลากร
            </div>
        </section>

        <div id="studentAwardPickerData"
             data-search-students-url="{{ route('awards.students.search-students') }}"
             data-search-personnel-url="{{ route('awards.personnel.search') }}"
             data-initial-students="{{ json_encode($selectedStudents, JSON_UNESCAPED_UNICODE) }}"
             data-initial-personnel="{{ json_encode($selectedPersonnel, JSON_UNESCAPED_UNICODE) }}"
             data-academic-year-select="#academicYearSelect">
        </div>
    </div>
</section>
