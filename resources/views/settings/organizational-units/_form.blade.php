@php
    $editingUnit = $unit ?? null;
    $locked = $hasReferences ?? false;
    $selectedType = old('unit_type', $editingUnit?->unit_type ?? \App\Models\OrganizationalUnit::TYPE_ADMINISTRATION_GROUP);
@endphp

@if ($locked)
    <div class="alert alert-info" role="status">
        รายการนี้มีข้อมูลอ้างอิงแล้ว รหัสและประเภทจึงไม่สามารถเปลี่ยนแปลงได้
    </div>
@endif

<div class="row g-3">
    <div class="col-12 col-md-4">
        <label for="unit-code" class="form-label">รหัส <span class="text-danger">*</span></label>
        <input type="text" id="unit-code" name="code"
               value="{{ old('code', $editingUnit?->code) }}"
               class="form-control font-monospace @error('code') is-invalid @enderror"
               maxlength="50" required @readonly($locked) autocomplete="off">
        @error('code') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-12 col-md-8">
        <label for="unit-name" class="form-label">ชื่อกลุ่มสาระ/งาน/ฝ่าย <span class="text-danger">*</span></label>
        <input type="text" id="unit-name" name="name_th"
               value="{{ old('name_th', $editingUnit?->name_th) }}"
               class="form-control @error('name_th') is-invalid @enderror"
               maxlength="255" required autocomplete="off">
        @error('name_th') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-12">
        <label class="form-label d-block">ประเภท <span class="text-danger">*</span></label>
        @if ($locked)
            <input type="hidden" name="unit_type" value="{{ $selectedType }}">
        @endif
        <div class="btn-group w-100" role="group" aria-label="ประเภทกลุ่มสาระ งาน หรือฝ่าย">
            @foreach (\App\Models\OrganizationalUnit::TYPE_LABELS as $typeValue => $label)
                <input type="radio" class="btn-check" name="unit_type" id="unit-type-{{ $typeValue }}"
                       value="{{ $typeValue }}" @checked($selectedType === $typeValue) @disabled($locked) required>
                <label class="btn btn-outline-primary" for="unit-type-{{ $typeValue }}">{{ $label }}</label>
            @endforeach
        </div>
        @error('unit_type') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
    </div>

    <div class="col-12 col-md-4">
        <label for="unit-sort-order" class="form-label">ลำดับ <span class="text-danger">*</span></label>
        <input type="number" id="unit-sort-order" name="sort_order"
               value="{{ old('sort_order', $editingUnit?->sort_order ?? 0) }}"
               class="form-control @error('sort_order') is-invalid @enderror"
               min="0" max="9999" step="1" required>
        @error('sort_order') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-12 col-md-8 d-flex align-items-end">
        <div class="form-check form-switch mb-2">
            <input type="hidden" name="is_active" value="0">
            <input class="form-check-input" type="checkbox" role="switch" id="unit-is-active" name="is_active" value="1"
                   @checked((bool) old('is_active', $editingUnit?->is_active ?? true))>
            <label class="form-check-label" for="unit-is-active">เปิดใช้งาน</label>
        </div>
        @error('is_active') <div class="text-danger small ms-3 mb-2">{{ $message }}</div> @enderror
    </div>
</div>
