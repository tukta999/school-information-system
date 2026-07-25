{{--
    ส่วนอัปโหลดไฟล์แนบภายในฟอร์มหลัก (ไม่ใช่ AJAX)
    ตัวแปรที่ต้องส่งมา:
      $award          — Award model สำหรับหน้า edit, null สำหรับหน้า create
      $docFieldName   — ชื่อฟิลด์ใน form: 'certificates' (นักเรียน) หรือ 'documents' (สถานศึกษา)
      $docLabel       — ชื่อส่วน เช่น 'เกียรติบัตร / หลักฐาน'
      $maxDocs        — จำนวนสูงสุดของเอกสาร (10 หรือ 5)
      $downloadRouteName  — ชื่อ route สำหรับดาวน์โหลด
      $destroyRouteName   — ชื่อ route สำหรับลบ (ใช้กับไฟล์เดิมเท่านั้น)
      $canManage      — bool: ผู้ใช้สามารถลบไฟล์เดิมได้หรือไม่
--}}
@php
    $existingPhotos = $award ? $award->attachments->where('category', 'image')->values() : collect();
    $existingDocs   = $award ? $award->attachments->where('category', $docFieldName === 'certificates' ? 'certificate' : 'document')->values() : collect();
    $existingVideos = $award ? $award->attachments->where('category', 'video')->values() : collect();
    $photoMax = 10;
    $videoMax = 1;
    $photoRemain = $photoMax - $existingPhotos->count();
    $docRemain   = $maxDocs - $existingDocs->count();
    $videoRemain = $videoMax - $existingVideos->count();
    $showClosedYearReason ??= false;
    $selectedYearId = old('academic_year_id', $award?->academic_year_id ?? optional($currentYear ?? null)->id);
    $selectedYear = $award?->academicYear ?? collect($academicYears ?? [])->firstWhere('id', (int) $selectedYearId);
    $requiresAttachmentReason = $showClosedYearReason && $selectedYear?->isClosed();
@endphp

@if ($showClosedYearReason)
    <div id="closedYearAttachmentReason"
         class="border-start border-warning border-4 bg-light px-3 py-3 mb-4 {{ $requiresAttachmentReason ? '' : 'd-none' }}">
        <label for="closedYearAttachmentReasonInput" class="form-label fw-medium mb-1">
            เหตุผลการแก้ไขไฟล์แนบในปีการศึกษาที่ปิดแล้ว
        </label>
        <textarea id="closedYearAttachmentReasonInput" name="reason" rows="2" maxlength="1000"
                  class="form-control @error('reason') is-invalid @enderror">{{ old('reason') }}</textarea>
        @error('reason')
            <div class="invalid-feedback">{{ $message }}</div>
        @enderror
    </div>
@endif

{{-- ============ ภาพถ่าย ============ --}}
<div class="card mb-4">
    <div class="card-header bg-white d-flex align-items-center justify-content-between py-3">
        <span class="d-flex align-items-center gap-2 fw-semibold">
            <i class="bi bi-image-fill text-primary"></i> ภาพถ่าย
        </span>
        <span class="badge text-bg-light border">{{ $existingPhotos->count() }} / {{ $photoMax }}</span>
    </div>
    <div class="card-body">

        {{-- ไฟล์เดิม (แสดงเฉพาะหน้า edit) --}}
        @if ($existingPhotos->isNotEmpty())
            <div class="row g-2 mb-3">
                @foreach ($existingPhotos as $att)
                    <div class="col-6 col-sm-4 col-md-3 col-lg-2">
                        <div class="position-relative border rounded overflow-hidden" style="aspect-ratio:1">
                            <a href="{{ route($downloadRouteName, [$award, $att]) }}" target="_blank" rel="noopener">
                                <img src="{{ route($downloadRouteName, [$award, $att]) }}"
                                    class="w-100 h-100 object-fit-cover"
                                    alt="{{ $att->title ?: $att->file->original_name }}" loading="lazy">
                            </a>
                            @if ($canManage)
                                <button type="button"
                                    class="btn btn-sm btn-danger position-absolute top-0 end-0 m-1 p-0 lh-1"
                                    style="width:1.5rem;height:1.5rem"
                                    data-confirm-modal
                                    data-confirm-title="ยืนยันการลบภาพ"
                                    data-confirm-message="ต้องการลบภาพนี้หรือไม่"
                                    data-confirm-action="{{ route($destroyRouteName, [$award, $att]) }}"
                                    data-confirm-method="DELETE"
                                    @if ($requiresAttachmentReason) data-confirm-reason-required="true" @endif>
                                    <i class="bi bi-x"></i>
                                </button>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        @endif

        {{-- อัปโหลดภาพใหม่ --}}
        @if ($photoRemain > 0)
            @error('photos') <div class="alert alert-danger py-2 mb-3">{{ $message }}</div> @enderror
            @error('photos.*') <div class="alert alert-danger py-2 mb-3">{{ $message }}</div> @enderror
            <div id="photoQueue" class="row g-2 mb-2"></div>
            <div>
                <label class="btn btn-outline-primary btn-sm mb-1">
                    <i class="bi bi-images"></i> เลือกภาพ (เพิ่มได้อีก {{ $photoRemain }} ภาพ)
                    <input type="file" name="photos[]" id="photoFileInput"
                        accept=".jpg,.jpeg,.png,.webp" multiple class="d-none"
                        data-queue="photoQueue" data-max="{{ $photoRemain }}">
                </label>
            </div>
            <div class="form-text">jpg, jpeg, png, webp · ไม่เกิน 5 MB ต่อภาพ · ไม่บังคับ</div>
        @elseif ($existingPhotos->isEmpty())
            <p class="text-muted small mb-0">ไม่สามารถเพิ่มภาพได้ (ครบ {{ $photoMax }} แล้ว)</p>
        @else
            <p class="text-muted small mb-0">ครบ {{ $photoMax }} ภาพแล้ว ลบภาพเดิมก่อนจึงจะเพิ่มได้</p>
        @endif
    </div>
</div>

{{-- ============ เกียรติบัตร / หลักฐาน (certificate) หรือ เอกสาร (document) ============ --}}
<div class="card mb-4">
    <div class="card-header bg-white d-flex align-items-center justify-content-between py-3">
        <span class="d-flex align-items-center gap-2 fw-semibold">
            <i class="bi bi-file-earmark-text-fill text-primary"></i> {{ $docLabel }}
        </span>
        <span class="badge text-bg-light border">{{ $existingDocs->count() }} / {{ $maxDocs }}</span>
    </div>
    <div class="card-body">

        {{-- ไฟล์เดิม (แสดงเฉพาะหน้า edit) --}}
        @if ($existingDocs->isNotEmpty())
            <ul class="list-group mb-3">
                @foreach ($existingDocs as $att)
                    <li class="list-group-item d-flex align-items-center justify-content-between gap-2">
                        <div class="d-flex align-items-center gap-2 min-w-0">
                            <i class="bi bi-file-earmark-text text-secondary flex-shrink-0"></i>
                            <span class="text-truncate">{{ $att->title ?: $att->file->original_name }}</span>
                            <span class="text-muted small flex-shrink-0">({{ $att->file->size_in_mb }} MB)</span>
                        </div>
                        <div class="d-flex gap-2 flex-shrink-0">
                            <a href="{{ route($downloadRouteName, [$award, $att]) }}" class="btn btn-sm btn-outline-primary" target="_blank" rel="noopener">
                                <i class="bi bi-download"></i>
                            </a>
                            @if ($canManage)
                                <button type="button" class="btn btn-sm btn-outline-danger"
                                    data-confirm-modal
                                    data-confirm-title="ยืนยันการลบไฟล์"
                                    data-confirm-message="ต้องการลบไฟล์นี้หรือไม่"
                                    data-confirm-action="{{ route($destroyRouteName, [$award, $att]) }}"
                                    data-confirm-method="DELETE"
                                    @if ($requiresAttachmentReason) data-confirm-reason-required="true" @endif>
                                    <i class="bi bi-trash"></i>
                                </button>
                            @endif
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif

        {{-- อัปโหลดไฟล์ใหม่ --}}
        @if ($docRemain > 0)
            @error($docFieldName) <div class="alert alert-danger py-2 mb-3">{{ $message }}</div> @enderror
            @error($docFieldName.'.*') <div class="alert alert-danger py-2 mb-3">{{ $message }}</div> @enderror
            <div id="docQueue" class="mb-2"></div>
            <div>
                <label class="btn btn-outline-primary btn-sm mb-1">
                    <i class="bi bi-file-earmark-arrow-up"></i> เลือกไฟล์ (เพิ่มได้อีก {{ $docRemain }} ไฟล์)
                    <input type="file" name="{{ $docFieldName }}[]" id="docFileInput"
                        accept=".jpg,.jpeg,.png,.webp,.pdf,.doc,.docx" multiple class="d-none"
                        data-queue="docQueue" data-max="{{ $docRemain }}" data-type="doc">
                </label>
            </div>
            <div class="form-text">jpg, jpeg, png, webp, pdf, doc, docx · ไม่เกิน 10 MB ต่อไฟล์ · ไม่บังคับ</div>
        @elseif ($existingDocs->isEmpty())
            <p class="text-muted small mb-0">ไม่สามารถเพิ่มไฟล์ได้ (ครบ {{ $maxDocs }} แล้ว)</p>
        @else
            <p class="text-muted small mb-0">ครบ {{ $maxDocs }} ไฟล์แล้ว ลบไฟล์เดิมก่อนจึงจะเพิ่มได้</p>
        @endif
    </div>
</div>

{{-- ============ วิดีโอ ============ --}}
<div class="card mb-4">
    <div class="card-header bg-white d-flex align-items-center justify-content-between py-3">
        <span class="d-flex align-items-center gap-2 fw-semibold">
            <i class="bi bi-film text-primary"></i> วิดีโอ
        </span>
        <span class="badge text-bg-light border">{{ $existingVideos->count() }} / {{ $videoMax }}</span>
    </div>
    <div class="card-body">

        {{-- วิดีโอเดิม (แสดงเฉพาะหน้า edit) --}}
        @if ($existingVideos->isNotEmpty())
            @php $vid = $existingVideos->first(); @endphp
            <div class="d-flex align-items-center justify-content-between border rounded p-3 mb-3 gap-2">
                <div class="d-flex align-items-center gap-2 min-w-0">
                    <i class="bi bi-film text-secondary flex-shrink-0"></i>
                    <span class="text-truncate">{{ $vid->title ?: $vid->file->original_name }}</span>
                    <span class="text-muted small flex-shrink-0">({{ $vid->file->size_in_mb }} MB)</span>
                </div>
                <div class="d-flex gap-2 flex-shrink-0">
                    <a href="{{ route($downloadRouteName, [$award, $vid]) }}" class="btn btn-sm btn-outline-primary" target="_blank" rel="noopener">
                        <i class="bi bi-download"></i> ดู/โหลด
                    </a>
                    @if ($canManage)
                        <button type="button" class="btn btn-sm btn-outline-danger"
                            data-confirm-modal
                            data-confirm-title="ยืนยันการลบวิดีโอ"
                            data-confirm-message="ต้องการลบวิดีโอนี้หรือไม่"
                            data-confirm-action="{{ route($destroyRouteName, [$award, $vid]) }}"
                            data-confirm-method="DELETE"
                            @if ($requiresAttachmentReason) data-confirm-reason-required="true" @endif>
                            <i class="bi bi-trash"></i>
                        </button>
                    @endif
                </div>
            </div>
        @endif

        {{-- อัปโหลดวิดีโอใหม่ --}}
        @if ($videoRemain > 0)
            @error('video') <div class="alert alert-danger py-2 mb-3">{{ $message }}</div> @enderror
            <div id="videoQueue" class="mb-2"></div>
            <div>
                <label class="btn btn-outline-primary btn-sm mb-1">
                    <i class="bi bi-camera-video"></i> เลือกวิดีโอ (1 ไฟล์)
                    <input type="file" name="video" id="videoFileInput"
                        accept=".mp4" class="d-none"
                        data-queue="videoQueue" data-max="1" data-type="video">
                </label>
            </div>
            <div class="form-text">MP4 เท่านั้น · ไม่เกิน 50 MB · ไม่บังคับ</div>
        @else
            <p class="text-muted small mb-0">มีวิดีโอแล้ว 1 ไฟล์ ลบก่อนจึงจะเพิ่มได้</p>
        @endif
    </div>
</div>
