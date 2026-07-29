{{-- ฟอร์มสถานศึกษา ใช้ร่วมกันระหว่าง create และ edit --}}

<div class="row g-3">
    {{-- รหัสสถานศึกษา --}}
    <div class="col-md-6">
        <label for="school_code" class="form-label">รหัสสถานศึกษา</label>
        <input type="text" class="form-control @error('school_code') is-invalid @enderror"
               id="school_code" name="school_code"
               value="{{ old('school_code', $school->school_code ?? '') }}"
               maxlength="50">
        @error('school_code')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    {{-- ชื่อย่อ --}}
    <div class="col-md-6">
        <label for="short_name" class="form-label">ชื่อย่อ</label>
        <input type="text" class="form-control @error('short_name') is-invalid @enderror"
               id="short_name" name="short_name"
               value="{{ old('short_name', $school->short_name ?? '') }}"
               maxlength="100">
        @error('short_name')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    {{-- ชื่อสถานศึกษาภาษาไทย --}}
    <div class="col-md-6">
        <label for="name_th" class="form-label">
            ชื่อสถานศึกษาภาษาไทย <span class="text-danger">*</span>
        </label>
        <input type="text" class="form-control @error('name_th') is-invalid @enderror"
               id="name_th" name="name_th"
               value="{{ old('name_th', $school->name_th ?? '') }}"
               required maxlength="255">
        @error('name_th')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    {{-- ชื่อสถานศึกษาภาษาอังกฤษ --}}
    <div class="col-md-6">
        <label for="name_en" class="form-label">ชื่อสถานศึกษาภาษาอังกฤษ</label>
        <input type="text" class="form-control @error('name_en') is-invalid @enderror"
               id="name_en" name="name_en"
               value="{{ old('name_en', $school->name_en ?? '') }}"
               maxlength="255">
        @error('name_en')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    {{-- สังกัด --}}
    <div class="col-md-6">
        <label for="affiliation" class="form-label">สังกัด</label>
        <input type="text" class="form-control @error('affiliation') is-invalid @enderror"
               id="affiliation" name="affiliation"
               value="{{ old('affiliation', $school->affiliation ?? '') }}"
               maxlength="255"
               placeholder="เช่น สำนักงานเขตพื้นที่การศึกษามัธยมศึกษา">
        @error('affiliation')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    {{-- เบอร์โทรศัพท์ --}}
    <div class="col-md-6">
        <label for="phone" class="form-label">เบอร์โทรศัพท์</label>
        <input type="text" class="form-control @error('phone') is-invalid @enderror"
               id="phone" name="phone"
               value="{{ old('phone', $school->phone ?? '') }}"
               maxlength="50">
        @error('phone')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    {{-- อีเมล --}}
    <div class="col-md-6">
        <label for="email" class="form-label">อีเมล</label>
        <input type="email" class="form-control @error('email') is-invalid @enderror"
               id="email" name="email"
               value="{{ old('email', $school->email ?? '') }}"
               maxlength="255">
        @error('email')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    {{-- เว็บไซต์ --}}
    <div class="col-md-6">
        <label for="website" class="form-label">เว็บไซต์</label>
        <input type="url" class="form-control @error('website') is-invalid @enderror"
               id="website" name="website"
               value="{{ old('website', $school->website ?? '') }}"
               maxlength="255"
               placeholder="https://example.com">
        @error('website')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

    {{-- โลโก้ --}}
    <div class="col-12">
        <label for="logo" class="form-label">โลโก้สถานศึกษา</label>

        @if (isset($school) && $school->logo_path)
            <div class="mb-2">
                <img src="{{ $school->logo_url }}" alt="Logo" class="rounded border" style="max-width:150px;max-height:150px;">
                <div class="mt-2">
                    <button type="button" class="btn btn-sm btn-outline-danger"
                            data-confirm-modal
                            data-confirm-title="ลบโลโก้"
                            data-confirm-message="ต้องการลบโลโก้สถานศึกษานี้หรือไม่?"
                            data-confirm-action="{{ route('settings.schools.logo.delete', $school) }}"
                            data-confirm-method="DELETE">
                        <i class="bi bi-trash"></i> ลบโลโก้
                    </button>
                </div>
            </div>
        @endif

        <input type="file" class="form-control @error('logo') is-invalid @enderror"
               id="logo" name="logo"
               accept="image/jpeg,image/png,image/gif">
        <img id="logoNewPreview" src="" alt="ตัวอย่างโลโก้"
             class="d-none mt-2 rounded border" style="max-width:150px;max-height:150px;object-fit:contain;">
        <div class="form-text">รองรับไฟล์ JPG, PNG, GIF ขนาดไม่เกิน {{ config('uploads.max_size_mb.image', 10) }} MB</div>
        @error('logo')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>

@push('scripts')
<script>
(function () {
    const input   = document.getElementById('logo');
    const preview = document.getElementById('logoNewPreview');
    if (!input || !preview) return;
    input.addEventListener('change', function () {
        const file = this.files[0];
        if (!file) { preview.classList.add('d-none'); preview.src = ''; return; }
        preview.src = URL.createObjectURL(file);
        preview.classList.remove('d-none');
    });
}());
</script>
@endpush

    {{-- สถานะ --}}
    <div class="col-md-6">
        <label class="form-label">สถานะการใช้งาน <span class="text-danger">*</span></label>
        <div>
            <div class="form-check form-check-inline">
                <input class="form-check-input" type="radio" name="is_active" id="is_active_1" value="1"
                       @checked(old('is_active', $school->is_active ?? true) == true)>
                <label class="form-check-label" for="is_active_1">ใช้งาน</label>
            </div>
            <div class="form-check form-check-inline">
                <input class="form-check-input" type="radio" name="is_active" id="is_active_0" value="0"
                       @checked(old('is_active', $school->is_active ?? true) == false)>
                <label class="form-check-label" for="is_active_0">ปิดใช้งาน</label>
            </div>
        </div>
        @error('is_active')
            <div class="invalid-feedback d-block">{{ $message }}</div>
        @enderror
    </div>

    {{-- กำหนดเป็นสถานศึกษาหลัก --}}
    <div class="col-md-6">
        <label class="form-label">กำหนดเป็นสถานศึกษาหลัก <span class="text-danger">*</span></label>
        <div>
            <div class="form-check form-check-inline">
                <input class="form-check-input" type="radio" name="is_default" id="is_default_1" value="1"
                       @checked(old('is_default', $school->is_default ?? false) == true)>
                <label class="form-check-label" for="is_default_1">ใช่</label>
            </div>
            <div class="form-check form-check-inline">
                <input class="form-check-input" type="radio" name="is_default" id="is_default_0" value="0"
                       @checked(old('is_default', $school->is_default ?? false) == false)>
                <label class="form-check-label" for="is_default_0">ไม่ใช่</label>
            </div>
        </div>
        <div class="form-text">สถานศึกษาหลักจะถูกใช้เป็นค่าเริ่มต้นในระบบ</div>
        @error('is_default')
            <div class="invalid-feedback d-block">{{ $message }}</div>
        @enderror
    </div>
</div>
