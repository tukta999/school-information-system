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
    <label class="form-label">ห้องเรียน</label>
    <div class="d-flex gap-2">
        <select name="class_group_id" class="form-select @error('class_group_id') is-invalid @enderror"
            data-class-group-select required @disabled($disabled)>
            <option value="">-- เลือกห้องเรียน --</option>
            @foreach ($initialClassGroups as $classGroup)
                <option value="{{ $classGroup->id }}" @selected((string) $selectedClassGroupId === (string) $classGroup->id)>
                    {{ $classGroup->displayName() }} ({{ $classGroup->class_code }})
                </option>
            @endforeach
        </select>
        @unless ($disabled)
            <button type="button" class="btn btn-outline-secondary flex-shrink-0" data-bs-toggle="modal" data-bs-target="#{{ $modalId }}">
                <i class="bi bi-plus-lg"></i> สร้างห้องเรียน
            </button>
        @endunless
    </div>
    @error('class_group_id') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror

    @unless ($disabled)
        {{-- ห้ามใช้ <form> ในโมดัลนี้: โมดัลถูก include อยู่ภายในฟอร์มหลักของหน้าเสมอ
             และ HTML ไม่รองรับ nested <form> (เบราว์เซอร์จะทิ้งแท็ก <form> ที่ซ้อนและปิดฟอร์มหลักก่อนเวลา
             ทำให้ปุ่มในนี้ไปกระตุ้น validation ของฟอร์มหลักแทน) --}}
        <div class="modal fade" id="{{ $modalId }}" tabindex="-1" aria-hidden="true">
            <div class="modal-dialog">
                <div class="modal-content" data-create-panel>
                    <div class="modal-header">
                        <h5 class="modal-title">สร้างห้องเรียนใหม่</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="ปิด"></button>
                    </div>
                    <div class="modal-body">
                        <div class="alert alert-danger d-none" data-create-error role="alert"></div>
                        <div class="row g-3">
                            <div class="col-6">
                                <label class="form-label">ชั้น</label>
                                {{-- ห้ามใส่ required: ฟิลด์นี้ไม่มี name จึงไม่ถูกส่งไปกับฟอร์มหลัก
                                     แต่ตัว <select> ยังอยู่ภายใน DOM ของฟอร์มหลัก (โมดัลซ้อนอยู่ในฟอร์ม)
                                     required บนฟิลด์ที่ถูกซ่อนด้วย display:none จะทำให้ browser
                                     block การ submit ฟอร์มหลักแบบเงียบ ๆ (ไม่มี error ให้เห็น)
                                     การตรวจสอบค่านี้ทำที่ backend (StoreClassGroupRequest) แทน --}}
                                <select class="form-select" data-new-grade-level>
                                    @for ($grade = \App\Models\ClassGroup::MIN_GRADE_LEVEL; $grade <= \App\Models\ClassGroup::MAX_GRADE_LEVEL; $grade++)
                                        <option value="{{ $grade }}">ม.{{ $grade }}</option>
                                    @endfor
                                </select>
                            </div>
                            <div class="col-6">
                                <label class="form-label">เลขห้อง</label>
                                <input type="number" class="form-control" data-new-room-number
                                    min="{{ \App\Models\ClassGroup::MIN_ROOM_NUMBER }}"
                                    max="{{ \App\Models\ClassGroup::MAX_ROOM_NUMBER }}">
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">ยกเลิก</button>
                        <button type="button" class="btn btn-primary" data-create-submit>สร้างห้องเรียน</button>
                    </div>
                </div>
            </div>
        </div>
    @endunless
</div>
