{{--
    ฟิลด์เลือกห้องเรียน (ClassGroup) แบบ Dropdown พร้อมปุ่มสร้างห้องใหม่ผ่าน Modal
    ใช้ร่วมกันในหน้าเพิ่มนักเรียน, แก้ไขนักเรียน, และเพิ่มปีการศึกษาใหม่

    พารามิเตอร์ที่ต้องส่งมา:
    - $fieldIdSuffix (string) เช่น 'create', 'edit', 'show' เพื่อไม่ให้ id ของ modal ชนกันในหน้าเดียวกัน
    - $academicYearSelector (string) CSS selector ของ input/select ปีการศึกษาที่ใช้กรองรายการห้องเรียน
    - $initialClassGroups (iterable<\App\Models\ClassGroup>) รายการห้องเรียนเริ่มต้นสำหรับ render ตอน SSR
    - $selectedClassGroupId (int|null) ห้องที่ถูกเลือกไว้แล้ว (ถ้ามี)
    - $disabled (bool) ปิดการใช้งานฟิลด์ (เช่น ปีปิดและไม่มี Historical Entry Window)
--}}
@php
    $initialClassGroups = collect($initialClassGroups ?? []);
    $selectedClassGroupId = $selectedClassGroupId ?? old('class_group_id');
    $disabled = $disabled ?? false;
    $modalId = 'createClassGroupModal-'.$fieldIdSuffix;
@endphp

<div class="col-12 col-md-4" data-class-group-picker
    data-list-url="{{ route('students.class-groups.index') }}"
    data-create-url="{{ route('students.class-groups.store') }}"
    data-academic-year-select="{{ $academicYearSelector }}"
    data-modal-target="#{{ $modalId }}">
    <label class="form-label" for="class_group_id_{{ $fieldIdSuffix }}">ระดับชั้น / ห้อง</label>
    <div class="d-flex gap-2">
        <select id="class_group_id_{{ $fieldIdSuffix }}" name="class_group_id" class="form-select @error('class_group_id') is-invalid @enderror"
            data-class-group-select required @disabled($disabled)>
            <option value="">-- เลือกห้องเรียน --</option>
            @foreach ($initialClassGroups as $classGroup)
                <option value="{{ $classGroup->id }}" @selected((string) $selectedClassGroupId === (string) $classGroup->id)>
                    {{ $classGroup->displayName() }} @if (! $classGroup->is_active) (ปิดใช้งาน) @endif
                </option>
            @endforeach
        </select>
        @unless ($disabled)
            <button type="button" class="btn btn-outline-secondary flex-shrink-0" data-bs-toggle="modal"
                data-bs-target="#{{ $modalId }}" title="สร้างห้องเรียน">
                <i class="bi bi-plus-lg" aria-hidden="true"></i>
                <span>สร้างห้อง</span>
            </button>
        @endunless
    </div>
    @error('class_group_id') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
</div>

@unless ($disabled)
    @push('modals')
        <div class="modal fade" id="{{ $modalId }}" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog">
                <div class="modal-content" data-create-panel>
                    <div class="modal-header">
                        <h5 class="modal-title">สร้างห้องเรียนใหม่</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="ปิด"></button>
                    </div>
                    <div class="modal-body">
                        <div class="alert alert-danger d-none" data-create-error role="alert"></div>
                        <div>
                            <label class="form-label" for="new_class_code_{{ $fieldIdSuffix }}">รหัสห้อง</label>
                            <input type="text" id="new_class_code_{{ $fieldIdSuffix }}" class="form-control"
                                data-new-class-code inputmode="numeric" maxlength="5" placeholder="101">
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">ยกเลิก</button>
                        <button type="button" class="btn btn-primary" data-create-submit>สร้างห้องเรียน</button>
                    </div>
                </div>
            </div>
        </div>
    @endpush
@endunless
