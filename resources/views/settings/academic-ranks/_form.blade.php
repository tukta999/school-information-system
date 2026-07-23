@php
    $editingAcademicRank = $academicRank ?? null;
    $locked = $hasReferences ?? false;
@endphp

@if ($locked)
    <div class="alert alert-info" role="status">
        วิทยฐานะนี้มีข้อมูลอ้างอิงแล้ว รหัสจึงไม่สามารถเปลี่ยนแปลงได้
    </div>
@endif

<div class="row g-3">
    <div class="col-12 col-md-4">
        <label for="academic-rank-code" class="form-label">รหัสวิทยฐานะ <span class="text-danger">*</span></label>
        <input type="text" id="academic-rank-code" name="code"
               value="{{ $locked ? $editingAcademicRank->code : old('code', $editingAcademicRank?->code) }}"
               class="form-control font-monospace @error('code') is-invalid @enderror"
               maxlength="50" required @readonly($locked) autocomplete="off">
        @error('code') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-12 col-md-8">
        <label for="academic-rank-name" class="form-label">ชื่อวิทยฐานะ <span class="text-danger">*</span></label>
        <input type="text" id="academic-rank-name" name="name_th"
               value="{{ old('name_th', $editingAcademicRank?->name_th) }}"
               class="form-control @error('name_th') is-invalid @enderror"
               maxlength="255" required autocomplete="off">
        @error('name_th') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-12 col-md-4">
        <label for="academic-rank-order" class="form-label">ลำดับระดับ <span class="text-danger">*</span></label>
        <input type="number" id="academic-rank-order" name="rank_order"
               value="{{ old('rank_order', $editingAcademicRank?->rank_order ?? 0) }}"
               class="form-control @error('rank_order') is-invalid @enderror"
               min="0" max="9999" step="1" required>
        @error('rank_order') <div class="invalid-feedback">{{ $message }}</div> @enderror
    </div>

    <div class="col-12 col-md-8 d-flex align-items-end">
        <div class="form-check form-switch mb-2">
            <input type="hidden" name="is_active" value="0">
            <input class="form-check-input" type="checkbox" role="switch" id="academic-rank-is-active"
                   name="is_active" value="1"
                   @checked((bool) old('is_active', $editingAcademicRank?->is_active ?? true))>
            <label class="form-check-label" for="academic-rank-is-active">เปิดใช้งาน</label>
        </div>
        @error('is_active') <div class="text-danger small ms-3 mb-2">{{ $message }}</div> @enderror
    </div>
</div>
