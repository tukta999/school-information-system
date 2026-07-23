@php
    $editingPosition = $position ?? null;
    $locked = $hasReferences ?? false;
    $selectedType = $locked
        ? $editingPosition->position_type
        : old('position_type', $editingPosition?->position_type ?? \App\Models\Position::TYPE_TEACHER);
    $isManagement = $locked
        ? $editingPosition->is_management
        : (bool) old('is_management', $editingPosition?->is_management ?? false);
@endphp

@if ($locked)
    <div class="alert alert-info" role="status">
        ตำแหน่งนี้มีข้อมูลอ้างอิงแล้ว รหัส กลุ่มตำแหน่ง และประเภทตำแหน่งบริหารจึงไม่สามารถเปลี่ยนแปลงได้
    </div>
@endif

<div class="row g-3">
    <div class="col-12 col-md-4">
        <label for="position-code" class="form-label">รหัสตำแหน่ง <span class="text-danger">*</span></label>
        <input type="text" id="position-code" name="code"
               value="{{ $locked ? $editingPosition->code : old('code', $editingPosition?->code) }}"
               class="form-control font-monospace @error('code') is-invalid @enderror"
               maxlength="50" required @readonly($locked) autocomplete="off">
        @error('code') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-12 col-md-8">
        <label for="position-name" class="form-label">ชื่อตำแหน่ง <span class="text-danger">*</span></label>
        <input type="text" id="position-name" name="name_th"
               value="{{ old('name_th', $editingPosition?->name_th) }}"
               class="form-control @error('name_th') is-invalid @enderror"
               maxlength="255" required autocomplete="off">
        @error('name_th') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-12">
        <label class="form-label d-block">กลุ่มตำแหน่ง <span class="text-danger">*</span></label>
        @if ($locked)
            <input type="hidden" name="position_type" value="{{ $selectedType }}">
        @endif
        <div class="btn-group w-100" role="group" aria-label="กลุ่มตำแหน่ง">
            @foreach (\App\Models\Position::TYPE_LABELS as $typeValue => $label)
                <input type="radio" class="btn-check" name="position_type" id="position-type-{{ $typeValue }}"
                       value="{{ $typeValue }}" @checked($selectedType === $typeValue) @disabled($locked) required>
                <label class="btn btn-outline-primary" for="position-type-{{ $typeValue }}">{{ $label }}</label>
            @endforeach
        </div>
        @error('position_type') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
    </div>

    <div class="col-12 col-md-4">
        <label for="position-sort-order" class="form-label">ลำดับ <span class="text-danger">*</span></label>
        <input type="number" id="position-sort-order" name="sort_order"
               value="{{ old('sort_order', $editingPosition?->sort_order ?? 0) }}"
               class="form-control @error('sort_order') is-invalid @enderror"
               min="0" max="9999" step="1" required>
        @error('sort_order') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-12 col-md-4 d-flex align-items-end">
        <div class="form-check form-switch mb-2">
            @if ($locked)
                <input type="hidden" name="is_management" value="{{ $isManagement ? 1 : 0 }}">
            @else
                <input type="hidden" name="is_management" value="0">
            @endif
            <input class="form-check-input" type="checkbox" role="switch" id="position-is-management"
                   name="is_management" value="1" @checked($isManagement) @disabled($locked)>
            <label class="form-check-label" for="position-is-management">ตำแหน่งบริหาร</label>
        </div>
        @error('is_management') <div class="text-danger small ms-3 mb-2">{{ $message }}</div> @enderror
    </div>

    <div class="col-12 col-md-4 d-flex align-items-end">
        <div class="form-check form-switch mb-2">
            <input type="hidden" name="is_active" value="0">
            <input class="form-check-input" type="checkbox" role="switch" id="position-is-active"
                   name="is_active" value="1"
                   @checked((bool) old('is_active', $editingPosition?->is_active ?? true))>
            <label class="form-check-label" for="position-is-active">เปิดใช้งาน</label>
        </div>
        @error('is_active') <div class="text-danger small ms-3 mb-2">{{ $message }}</div> @enderror
    </div>
</div>
