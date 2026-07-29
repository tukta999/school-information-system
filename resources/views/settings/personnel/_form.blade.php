@php
    $editingPersonnel = $personnel ?? null;
    $isEditing = $editingPersonnel !== null;
    $currentPosition = $editingPersonnel?->currentPosition;
    $currentRank = $editingPersonnel?->currentAcademicRank;
    $currentUnit = $editingPersonnel?->currentPrimaryUnitAssignment;
    $rankHistories = $editingPersonnel?->rankHistories ?? collect();
    $canManageCitizenId = auth()->user()?->hasRole('super_admin') ?? false;
    $currentCitizenId = $canManageCitizenId ? $editingPersonnel?->citizen_id : null;
    $profilePhoto = $editingPersonnel?->profilePhoto;
    $hasProfilePhoto = $profilePhoto?->file !== null;
    $removeProfilePhoto = filter_var(old('remove_profile_photo', false), FILTER_VALIDATE_BOOLEAN);
    $showProfilePhoto = $hasProfilePhoto && ! $removeProfilePhoto;
    $currentCodesMatch = $isEditing
        && filled($editingPersonnel?->staff_code)
        && $editingPersonnel?->staff_code === $currentPosition?->position_number;
    $useStaffCodeAsPositionNumber = filter_var(
        old('use_staff_code_as_position_number', $currentCodesMatch),
        FILTER_VALIDATE_BOOLEAN,
    );
    $isForeignTeacher = filter_var(
        old('is_foreign_teacher', $editingPersonnel?->is_foreign_teacher ?? false),
        FILTER_VALIDATE_BOOLEAN,
    );
    $retirementDate = $editingPersonnel?->retirementDate();
    $serviceDuration = $editingPersonnel?->governmentServiceDuration();
    $formatThaiDate = static fn ($date) => $date
        ? $date->format('d/m/').($date->year + 543)
        : '—';
    $serviceDurationParts = $serviceDuration
        ? array_filter([
            $serviceDuration->y ? $serviceDuration->y.' ปี' : null,
            $serviceDuration->m ? $serviceDuration->m.' เดือน' : null,
            $serviceDuration->d || (! $serviceDuration->y && ! $serviceDuration->m)
                ? $serviceDuration->d.' วัน'
                : null,
        ])
        : [];
    $serviceDurationLabel = $serviceDurationParts ? implode(' ', $serviceDurationParts) : '—';
@endphp

<section class="personnel-form-section mb-4" aria-labelledby="personnelEmploymentHeading">
    <div class="personnel-form-section-header">
        <div class="personnel-form-section-title">
            <span class="personnel-form-section-icon" aria-hidden="true">
                <i class="bi bi-person-workspace"></i>
            </span>
            <h2 id="personnelEmploymentHeading" class="h6 fw-semibold mb-0">ข้อมูลการจ้างงานและบัญชี</h2>
        </div>

        <div class="personnel-status-control">
            <span class="small text-muted">เปิดใช้ข้อมูลในระบบ</span>
            <div class="form-check form-switch mb-0">
                <input type="hidden" name="status" value="inactive">
                <input class="form-check-input" type="checkbox" role="switch" id="personnel-status"
                       name="status" value="active"
                       @checked(old('status', $editingPersonnel?->status ?? 'active') === 'active')>
                <label class="form-check-label" for="personnel-status">เปิดใช้งาน</label>
            </div>
            @error('status') <div class="text-danger small">{{ $message }}</div> @enderror
        </div>
    </div>

    <div class="personnel-form-section-body">
        <div class="personnel-photo-editor mb-4" data-profile-photo-editor>
            <div class="personnel-photo-preview" data-profile-photo-preview>
                <img @if ($hasProfilePhoto) src="{{ route('settings.personnel.photo', $editingPersonnel) }}" @endif
                     class="{{ $showProfilePhoto ? '' : 'd-none' }}"
                     alt="รูปประจำตัวของ {{ $editingPersonnel?->first_name_th ?? 'บุคลากร' }}"
                     data-profile-photo-image>
                <span class="personnel-photo-placeholder {{ $showProfilePhoto ? 'd-none' : '' }}"
                      data-profile-photo-placeholder aria-hidden="true">
                    <i class="bi bi-person"></i>
                </span>
            </div>

            <div class="personnel-photo-controls min-w-0">
                <label for="personnel-profile-photo" class="form-label fw-semibold">รูปประจำตัว</label>
                <input type="file" id="personnel-profile-photo" name="profile_photo"
                       class="form-control @error('profile_photo') is-invalid @enderror"
                       accept="image/jpeg,image/png,image/webp"
                       data-profile-photo-input>
                @error('profile_photo') <div class="invalid-feedback">{{ $message }}</div> @enderror
                <div class="form-text">JPG, PNG หรือ WebP ขนาดไม่เกิน {{ config('uploads.max_size_mb.image', 10) }} MB · สัดส่วนแนะนำ 4:5</div>
                <div class="d-flex flex-wrap gap-2 mt-2">
                    <button type="button" class="btn btn-sm btn-outline-primary d-none"
                            data-edit-profile-photo>
                        <i class="bi bi-crop" aria-hidden="true"></i>
                        <span>ปรับตำแหน่งรูป</span>
                    </button>
                    <button type="button" class="btn btn-sm btn-outline-secondary d-none"
                            data-clear-profile-photo>
                        <i class="bi bi-x-lg" aria-hidden="true"></i>
                        <span>ยกเลิกไฟล์ที่เลือก</span>
                    </button>
                </div>

                @if ($hasProfilePhoto)
                    <div class="form-check mt-2">
                        <input type="hidden" name="remove_profile_photo" value="0">
                        <input type="checkbox" class="form-check-input" id="personnel-remove-photo"
                               name="remove_profile_photo" value="1"
                               data-remove-profile-photo
                               @checked($removeProfilePhoto)>
                        <label class="form-check-label" for="personnel-remove-photo">ลบรูปเดิมเมื่อบันทึก</label>
                    </div>
                @endif
            </div>
        </div>

        <div class="modal fade personnel-photo-crop-modal" id="personnelPhotoCropModal" tabindex="-1"
             aria-labelledby="personnelPhotoCropModalLabel" aria-hidden="true"
             data-profile-photo-crop-modal>
            <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
                <div class="modal-content">
                    <div class="modal-header">
                        <h2 class="modal-title fs-6 fw-semibold" id="personnelPhotoCropModalLabel">
                            <i class="bi bi-crop me-2" aria-hidden="true"></i>จัดตำแหน่งรูปประจำตัว
                        </h2>
                        <button type="button" class="btn-close" data-bs-dismiss="modal"
                                aria-label="ปิด"></button>
                    </div>
                    <div class="modal-body">
                        <div class="personnel-photo-crop-stage">
                            <img alt="รูปประจำตัวสำหรับจัดตำแหน่ง" data-profile-photo-crop-image>
                        </div>
                        <div class="personnel-photo-crop-toolbar mt-3" role="toolbar"
                             aria-label="เครื่องมือจัดตำแหน่งรูป">
                            <button type="button" class="btn btn-outline-secondary" data-crop-action="zoom-in"
                                    title="ขยายภาพ" aria-label="ขยายภาพ">
                                <i class="bi bi-zoom-in" aria-hidden="true"></i>
                            </button>
                            <button type="button" class="btn btn-outline-secondary" data-crop-action="zoom-out"
                                    title="ย่อภาพ" aria-label="ย่อภาพ">
                                <i class="bi bi-zoom-out" aria-hidden="true"></i>
                            </button>
                            <button type="button" class="btn btn-outline-secondary" data-crop-action="rotate-left"
                                    title="หมุนซ้าย" aria-label="หมุนซ้าย">
                                <i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i>
                            </button>
                            <button type="button" class="btn btn-outline-secondary" data-crop-action="rotate-right"
                                    title="หมุนขวา" aria-label="หมุนขวา">
                                <i class="bi bi-arrow-clockwise" aria-hidden="true"></i>
                            </button>
                            <button type="button" class="btn btn-outline-secondary" data-crop-action="reset"
                                    title="รีเซ็ต" aria-label="รีเซ็ตตำแหน่งรูป">
                                <i class="bi bi-bootstrap-reboot" aria-hidden="true"></i>
                            </button>
                        </div>
                        <div class="alert alert-danger small mt-3 mb-0 d-none" role="alert"
                             data-profile-photo-crop-error></div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-use-original-profile-photo>
                            ใช้รูปต้นฉบับ
                        </button>
                        <button type="button" class="btn btn-primary" data-apply-profile-photo-crop>
                            <span data-crop-apply-label>
                                <i class="bi bi-check2 me-1" aria-hidden="true"></i>ใช้รูปที่ครอป
                            </span>
                            <span class="d-none" data-crop-apply-spinner>
                                <span class="spinner-border spinner-border-sm me-1" aria-hidden="true"></span>
                                กำลังประมวลผล...
                            </span>
                        </button>
                    </div>
                </div>
            </div>
        </div>

        <div class="row g-3 g-lg-4">
            <div class="col-12 col-md-6 col-xl-4">
                <label for="personnel-employment-status" class="form-label">
                    สถานะบุคลากร <span class="text-danger">*</span>
                </label>
                <select id="personnel-employment-status" name="employment_status"
                        class="form-select @error('employment_status') is-invalid @enderror" required>
                    @foreach ($employmentStatuses as $value => $label)
                        <option value="{{ $value }}"
                                @selected(old('employment_status', $editingPersonnel?->employment_status ?? 'normal') === $value)>
                            {{ $label }}
                        </option>
                    @endforeach
                </select>
                @error('employment_status') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>

            <div class="col-12 col-md-6 col-xl-4">
                <label for="personnel-employment-type" class="form-label">ประเภทการจ้างงาน</label>
                <select id="personnel-employment-type" name="employment_type_id"
                        class="form-select @error('employment_type_id') is-invalid @enderror">
                    <option value="">— ไม่ระบุ —</option>
                    @foreach ($employmentTypes as $type)
                        <option value="{{ $type->id }}"
                                @selected(old('employment_type_id', $editingPersonnel?->employment_type_id) == $type->id)>
                            {{ $type->name_th }}{{ $type->is_active ? '' : ' (ปิดใช้งาน)' }}
                        </option>
                    @endforeach
                </select>
                @error('employment_type_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>

            <div class="col-12 col-md-6 col-xl-4">
                <span class="form-label d-block">ครูต่างชาติ</span>
                <div class="form-check form-switch personnel-inline-switch">
                    <input type="hidden" name="is_foreign_teacher" value="0">
                    <input type="checkbox" class="form-check-input @error('is_foreign_teacher') is-invalid @enderror"
                           role="switch" id="personnel-foreign-teacher"
                           name="is_foreign_teacher" value="1"
                           @checked($isForeignTeacher)>
                    <label class="form-check-label" for="personnel-foreign-teacher">ระบุเป็นครูต่างชาติ</label>
                </div>
                @error('is_foreign_teacher') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
            </div>

            <div class="col-12 col-md-6 col-xl-4">
                <label for="personnel-staff-code" class="form-label">
                    รหัสบุคลากร <span class="text-danger">*</span>
                </label>
                <input type="text" id="personnel-staff-code" name="staff_code"
                       value="{{ old('staff_code', $editingPersonnel?->staff_code) }}"
                       class="form-control font-monospace @error('staff_code') is-invalid @enderror"
                       maxlength="50" required autocomplete="off">
                @error('staff_code') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>

            <div class="col-12 col-xl-8">
                <label for="personnel-user" class="form-label">บัญชีผู้ใช้</label>
                <select id="personnel-user" name="user_id"
                        class="form-select @error('user_id') is-invalid @enderror">
                    <option value="">— ยังไม่เชื่อมบัญชี —</option>
                    @foreach ($users as $user)
                        <option value="{{ $user->id }}"
                                @selected(old('user_id', $editingPersonnel?->user_id) == $user->id)>
                            {{ $user->name }} ({{ $user->email }})
                        </option>
                    @endforeach
                </select>
                <div class="form-text">ใช้สำหรับสิทธิ์ข้อมูลของตนเองและการบันทึกย้อนหลัง</div>
                @error('user_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
        </div>
    </div>
</section>

<section class="personnel-form-section mb-4" aria-labelledby="personnelPersonalHeading">
    <div class="personnel-form-section-header">
        <div class="personnel-form-section-title">
            <span class="personnel-form-section-icon is-personal" aria-hidden="true">
                <i class="bi bi-person-vcard"></i>
            </span>
            <h2 id="personnelPersonalHeading" class="h6 fw-semibold mb-0">ข้อมูลส่วนบุคคล</h2>
        </div>
    </div>

    <div class="personnel-form-section-body">
        <div class="row g-3 g-lg-4">
            <div class="col-12 col-sm-4 col-lg-3">
                <label for="personnel-prefix" class="form-label">
                    คำนำหน้า <span class="text-danger">*</span>
                </label>
                <input type="text" id="personnel-prefix" name="prefix"
                       value="{{ old('prefix', $editingPersonnel?->prefix) }}"
                       list="personnel-prefix-options"
                       class="form-control @error('prefix') is-invalid @enderror"
                       maxlength="50" required autocomplete="honorific-prefix">
                <datalist id="personnel-prefix-options">
                    @foreach (['นาย','นาง','นางสาว','ว่าที่ ร.ต.','ดร.'] as $prefixOption)
                        <option value="{{ $prefixOption }}"></option>
                    @endforeach
                </datalist>
                @error('prefix') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>

            <div class="col-12 col-sm-8 col-lg-4">
                <label for="personnel-first-name-th" class="form-label">
                    ชื่อ <span class="text-danger">*</span>
                </label>
                <input type="text" id="personnel-first-name-th" name="first_name_th"
                       value="{{ old('first_name_th', $editingPersonnel?->first_name_th) }}"
                       class="form-control @error('first_name_th') is-invalid @enderror"
                       maxlength="255" required autocomplete="off">
                @error('first_name_th') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>

            <div class="col-12 col-lg-5">
                <label for="personnel-last-name-th" class="form-label">
                    นามสกุล <span class="text-danger">*</span>
                </label>
                <input type="text" id="personnel-last-name-th" name="last_name_th"
                       value="{{ old('last_name_th', $editingPersonnel?->last_name_th) }}"
                       class="form-control @error('last_name_th') is-invalid @enderror"
                       maxlength="255" required autocomplete="off">
                @error('last_name_th') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>

            <div class="col-12 col-md-6">
                <label for="personnel-first-name-en" class="form-label">ชื่อภาษาอังกฤษ</label>
                <input type="text" id="personnel-first-name-en" name="first_name_en"
                       value="{{ old('first_name_en', $editingPersonnel?->first_name_en) }}"
                       class="form-control @error('first_name_en') is-invalid @enderror"
                       maxlength="255" autocomplete="off">
                @error('first_name_en') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>

            <div class="col-12 col-md-6">
                <label for="personnel-last-name-en" class="form-label">นามสกุลภาษาอังกฤษ</label>
                <input type="text" id="personnel-last-name-en" name="last_name_en"
                       value="{{ old('last_name_en', $editingPersonnel?->last_name_en) }}"
                       class="form-control @error('last_name_en') is-invalid @enderror"
                       maxlength="255" autocomplete="off">
                @error('last_name_en') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>

            @if ($canManageCitizenId)
                <div class="col-12 col-md-6">
                    <label for="personnel-citizen-id" class="form-label">เลขประจำตัวประชาชน</label>
                    <div class="input-group has-validation">
                        <input type="{{ $isEditing && $currentCitizenId ? 'password' : 'text' }}"
                               id="personnel-citizen-id" name="citizen_id"
                               value="{{ old('citizen_id', $currentCitizenId) }}"
                               class="form-control font-monospace @error('citizen_id') is-invalid @enderror"
                               maxlength="13" pattern="[0-9]{13}" inputmode="numeric" autocomplete="off"
                               placeholder="0000000000000">
                        @if ($isEditing && $currentCitizenId)
                            <button type="button" class="btn btn-outline-secondary personnel-secret-toggle"
                                    data-toggle-password="personnel-citizen-id"
                                    title="แสดงหรือซ่อนเลขประจำตัวประชาชน"
                                    aria-label="แสดงหรือซ่อนเลขประจำตัวประชาชน">
                                <i class="bi bi-eye" aria-hidden="true"></i>
                            </button>
                        @endif
                        @error('citizen_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
                    </div>
                </div>
            @endif

            <div class="col-12 col-sm-6 col-md-3">
                <label for="personnel-birth-date" class="form-label">วันเกิด</label>
                <input type="date" id="personnel-birth-date" name="birth_date"
                       value="{{ old('birth_date', $editingPersonnel?->birth_date?->format('Y-m-d')) }}"
                       class="form-control @error('birth_date') is-invalid @enderror"
                       max="{{ today()->subDay()->toDateString() }}"
                       data-be-datepicker>
                @error('birth_date') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>

            <div class="col-12 col-sm-6 col-md-3">
                <label for="personnel-gender" class="form-label">
                    เพศ <span class="text-danger">*</span>
                </label>
                <select id="personnel-gender" name="gender"
                        class="form-select @error('gender') is-invalid @enderror" required>
                    <option value="">— เลือก —</option>
                    <option value="male" @selected(old('gender', $editingPersonnel?->gender) === 'male')>ชาย</option>
                    <option value="female" @selected(old('gender', $editingPersonnel?->gender) === 'female')>หญิง</option>
                </select>
                @error('gender') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>
        </div>
    </div>
</section>

<section class="personnel-form-section mb-4" aria-labelledby="personnelContactHeading">
    <div class="personnel-form-section-header">
        <div class="personnel-form-section-title">
            <span class="personnel-form-section-icon is-contact" aria-hidden="true">
                <i class="bi bi-telephone"></i>
            </span>
            <h2 id="personnelContactHeading" class="h6 fw-semibold mb-0">ข้อมูลติดต่อและวันเริ่มงาน</h2>
        </div>
    </div>

    <div class="personnel-form-section-body">
        <div class="row g-3 g-lg-4">
            <div class="col-12 col-md-6">
                <label for="personnel-phone" class="form-label">เบอร์โทรศัพท์</label>
                <input type="text" id="personnel-phone" name="phone"
                       value="{{ old('phone', $editingPersonnel?->phone) }}"
                       class="form-control @error('phone') is-invalid @enderror"
                       maxlength="20" autocomplete="off">
                @error('phone') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>

            <div class="col-12 col-md-6">
                <label for="personnel-official-email" class="form-label">อีเมลราชการ</label>
                <input type="email" id="personnel-official-email" name="official_email"
                       value="{{ old('official_email', $editingPersonnel?->official_email) }}"
                       class="form-control @error('official_email') is-invalid @enderror"
                       maxlength="255" autocomplete="off">
                @error('official_email') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>

            <div class="col-12 col-md-4">
                <label for="personnel-gov-start" class="form-label">วันที่เริ่มรับราชการ</label>
                <input type="date" id="personnel-gov-start" name="government_service_start_date"
                       value="{{ old('government_service_start_date', $editingPersonnel?->government_service_start_date?->format('Y-m-d')) }}"
                       class="form-control @error('government_service_start_date') is-invalid @enderror"
                       max="{{ today()->toDateString() }}"
                       data-be-datepicker>
                @error('government_service_start_date') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>

            <div class="col-12 col-md-4">
                <label for="personnel-gov-end" class="form-label">วันที่สิ้นสุดรับราชการ</label>
                <input type="date" id="personnel-gov-end" name="government_service_end_date"
                       value="{{ old('government_service_end_date', $editingPersonnel?->government_service_end_date?->format('Y-m-d')) }}"
                       class="form-control @error('government_service_end_date') is-invalid @enderror"
                       max="{{ today()->toDateString() }}"
                       data-be-datepicker>
                @error('government_service_end_date') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>

            <div class="col-12 col-md-4">
                <label for="personnel-school-start" class="form-label">วันที่เริ่มงานในสถานศึกษา</label>
                <input type="date" id="personnel-school-start" name="school_start_date"
                       value="{{ old('school_start_date', $editingPersonnel?->school_start_date?->format('Y-m-d')) }}"
                       class="form-control @error('school_start_date') is-invalid @enderror"
                       max="{{ today()->toDateString() }}"
                       data-be-datepicker>
                @error('school_start_date') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>

            <div class="col-12">
                <div class="personnel-service-summary" aria-live="polite">
                    <div class="personnel-service-summary-item is-retirement">
                        <i class="bi bi-calendar2-check" aria-hidden="true"></i>
                        <div class="min-w-0">
                            <div class="personnel-service-summary-label">วันที่เกษียณ</div>
                            <div class="personnel-service-summary-value" data-retirement-date>
                                {{ $formatThaiDate($retirementDate) }}
                            </div>
                            <div class="personnel-service-summary-note">ตามเกณฑ์วันที่ 30 กันยายน</div>
                        </div>
                    </div>
                    <div class="personnel-service-summary-item is-duration">
                        <i class="bi bi-hourglass-split" aria-hidden="true"></i>
                        <div class="min-w-0">
                            <div class="personnel-service-summary-label">อายุราชการรวม</div>
                            <div class="personnel-service-summary-value" data-service-duration>
                                {{ $serviceDurationLabel }}
                            </div>
                            <div class="personnel-service-summary-note" data-service-duration-basis>
                                @if ($editingPersonnel?->government_service_end_date)
                                    คำนวณถึงวันที่สิ้นสุดรับราชการ
                                @elseif ($retirementDate && $retirementDate->lessThanOrEqualTo(today()))
                                    คำนวณถึงวันเกษียณ
                                @else
                                    คำนวณถึงวันที่ปัจจุบัน
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<section class="personnel-form-section mb-4" aria-labelledby="personnelAssignmentHeading">
    <div class="personnel-form-section-header">
        <div class="personnel-form-section-title">
            <span class="personnel-form-section-icon is-assignment" aria-hidden="true">
                <i class="bi bi-diagram-3"></i>
            </span>
            <h2 id="personnelAssignmentHeading" class="h6 fw-semibold mb-0">
                ตำแหน่ง กลุ่มสาระ/ฝ่าย/งาน และวิทยฐานะ
            </h2>
        </div>
    </div>

    <div class="personnel-form-section-body">
        @if ($isEditing)
            <div class="personnel-current-grid" aria-label="ข้อมูลปัจจุบัน">
                <div class="personnel-current-item is-position">
                    <i class="bi bi-briefcase" aria-hidden="true"></i>
                    <div class="min-w-0">
                        <div class="text-muted small">ตำแหน่งปัจจุบัน</div>
                        <div class="fw-semibold text-break">{{ $currentPosition?->position?->name_th ?? 'ยังไม่ระบุ' }}</div>
                        @if ($currentPosition?->position_number)
                            <div class="small text-muted">เลขที่ {{ $currentPosition->position_number }}</div>
                        @endif
                    </div>
                </div>
                <div class="personnel-current-item is-unit">
                    <i class="bi bi-people" aria-hidden="true"></i>
                    <div class="min-w-0">
                        <div class="text-muted small">กลุ่มสาระ/ฝ่าย/งานปัจจุบัน</div>
                        <div class="fw-semibold text-break">{{ $currentUnit?->organizationalUnit?->name_th ?? 'ยังไม่ระบุ' }}</div>
                    </div>
                </div>
                <div class="personnel-current-item is-rank">
                    <i class="bi bi-award" aria-hidden="true"></i>
                    <div class="min-w-0">
                        <div class="text-muted small">วิทยฐานะปัจจุบัน</div>
                        <div class="fw-semibold text-break">{{ $currentRank?->academicRank?->name_th ?? 'ยังไม่ระบุ' }}</div>
                        @if ($currentRank)
                            <div class="small text-muted">มีผล {{ $currentRank->effective_date->format('d/m/Y') }}</div>
                        @endif
                    </div>
                </div>
            </div>
        @endif

        <div class="row g-3 g-lg-4">
            <div class="col-12 col-lg-8">
                <label for="personnel-position" class="form-label">ตำแหน่ง</label>
                <select id="personnel-position" name="position_id"
                        class="form-select @error('position_id') is-invalid @enderror">
                    <option value="">— ไม่ระบุ —</option>
                    @foreach ($positions as $position)
                        <option value="{{ $position->id }}"
                                @selected(old('position_id', $currentPosition?->position_id) == $position->id)>
                            {{ $position->name_th }} ({{ $position->position_type_label }}){{ $position->is_active ? '' : ' — ปิดใช้งาน' }}
                        </option>
                    @endforeach
                </select>
                @error('position_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>

            <div class="col-12 col-lg-4">
                <label for="personnel-position-number" class="form-label">เลขที่ตำแหน่ง</label>
                <input type="text" id="personnel-position-number" name="position_number"
                       value="{{ old('position_number', $currentPosition?->position_number) }}"
                       class="form-control @error('position_number') is-invalid @enderror"
                       maxlength="255" autocomplete="off"
                       @readonly($useStaffCodeAsPositionNumber)>
                @error('position_number') <div class="invalid-feedback">{{ $message }}</div> @enderror
                <div class="form-check mt-2">
                    <input type="hidden" name="use_staff_code_as_position_number" value="0">
                    <input type="checkbox" class="form-check-input" id="personnel-use-staff-code"
                           name="use_staff_code_as_position_number" value="1"
                           data-use-staff-code-as-position-number
                           @checked($useStaffCodeAsPositionNumber)>
                    <label class="form-check-label" for="personnel-use-staff-code">
                        ใช้รหัสบุคลากรเดียวกัน
                    </label>
                </div>
            </div>

            <div class="col-12">
                <label for="personnel-unit" class="form-label">กลุ่มสาระ/ฝ่าย/งาน</label>
                <select id="personnel-unit" name="organizational_unit_id"
                        class="form-select @error('organizational_unit_id') is-invalid @enderror">
                    <option value="">— ไม่ระบุ —</option>
                    @foreach ($organizationalUnits as $unit)
                        <option value="{{ $unit->id }}"
                                @selected(old('organizational_unit_id', $currentUnit?->organizational_unit_id) == $unit->id)>
                            {{ $unit->name_th }} ({{ $unit->unit_type_label }}){{ $unit->is_active ? '' : ' — ปิดใช้งาน' }}
                        </option>
                    @endforeach
                </select>
                @error('organizational_unit_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>

            <div class="col-12 col-lg-8">
                <label for="personnel-rank" class="form-label">วิทยฐานะปัจจุบัน</label>
                <select id="personnel-rank" name="academic_rank_id"
                        class="form-select @error('academic_rank_id') is-invalid @enderror">
                    <option value="">— ไม่ระบุ —</option>
                    @foreach ($academicRanks as $rank)
                        <option value="{{ $rank->id }}"
                                @selected(old('academic_rank_id', $currentRank?->academic_rank_id) == $rank->id)>
                            {{ $rank->name_th }}{{ $rank->is_active ? '' : ' — ปิดใช้งาน' }}
                        </option>
                    @endforeach
                </select>
                @error('academic_rank_id') <div class="invalid-feedback">{{ $message }}</div> @enderror
            </div>

            <div class="col-12 col-lg-4">
                <label for="personnel-rank-date" class="form-label">
                    {{ $isEditing ? 'วันที่เลื่อนวิทยฐานะ' : 'วันที่ได้รับวิทยฐานะ' }}
                </label>
                <input type="date" id="personnel-rank-date" name="rank_effective_date"
                       value="{{ old('rank_effective_date') }}"
                       class="form-control @error('rank_effective_date') is-invalid @enderror"
                       max="{{ today()->toDateString() }}"
                       data-be-datepicker>
                @error('rank_effective_date') <div class="invalid-feedback">{{ $message }}</div> @enderror
                <div class="form-text">
                    {{ $isEditing ? 'ระบุเมื่อมีการเลื่อนหรือเปลี่ยนวิทยฐานะ' : 'ระบุเมื่อเลือกวิทยฐานะ' }}
                </div>
            </div>
        </div>

        @if ($isEditing && $rankHistories->isNotEmpty())
            <div class="personnel-history-shell mt-4">
                <div class="personnel-history-title">
                    <i class="bi bi-clock-history" aria-hidden="true"></i>
                    <span>ประวัติวิทยฐานะ</span>
                </div>
                <div class="table-responsive">
                    <table class="table table-sm align-middle mb-0">
                        <thead>
                            <tr>
                                <th class="ps-3">วิทยฐานะ</th>
                                <th class="personnel-history-date">วันที่ได้รับ/เลื่อน</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($rankHistories as $history)
                                <tr>
                                    <td class="ps-3">
                                        {{ $history->academicRank?->name_th ?? 'ไม่พบข้อมูลวิทยฐานะ' }}
                                        @if ($currentRank?->id === $history->id)
                                            <span class="badge text-bg-success ms-2">ปัจจุบัน</span>
                                        @endif
                                    </td>
                                    <td>{{ $history->effective_date->format('d/m/Y') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @endif
    </div>
</section>
