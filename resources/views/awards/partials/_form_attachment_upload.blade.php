@php
    $existingPhotos = $award ? $award->attachments->where('category', 'image')->values() : collect();
    $existingDocs = $award
        ? $award->attachments->where('category', $docFieldName === 'certificates' ? 'certificate' : 'document')->values()
        : collect();
    $existingVideos = $award ? $award->attachments->where('category', 'video')->values() : collect();
    $photoMax = 10;
    $videoMax = 1;
    $photoRemain = $photoMax - $existingPhotos->count();
    $docRemain = $maxDocs - $existingDocs->count();
    $videoRemain = $videoMax - $existingVideos->count();
    $imageMaxMb = (int) config('uploads.max_size_mb.image', 10);
    $documentMaxMb = (int) config('uploads.max_size_mb.document', 5);
    $videoMaxMb = (int) config('uploads.max_size_mb.video', 30);
    $showClosedYearReason ??= false;
    $selectedYearId = old('academic_year_id', $award?->academic_year_id ?? optional($currentYear ?? null)->id);
    $selectedYear = $award?->academicYear ?? collect($academicYears ?? [])->firstWhere('id', (int) $selectedYearId);
    $requiresAttachmentReason = $showClosedYearReason && $selectedYear?->isClosed();
@endphp

<section class="student-award-form-surface mb-4" aria-labelledby="studentAwardEvidenceHeading">
    <div class="student-award-section-header">
        <span class="student-award-section-icon is-evidence" aria-hidden="true">
            <i class="bi bi-paperclip"></i>
        </span>
        <div>
            <h2 id="studentAwardEvidenceHeading" class="h6 fw-semibold mb-0">ไฟล์หลักฐานและสื่อ</h2>
            <span class="text-muted small">ภาพถ่าย เกียรติบัตร และวิดีโอ</span>
        </div>
    </div>

    <div class="student-award-section-body p-0">
        @if ($showClosedYearReason)
            <div id="closedYearAttachmentReason"
                 class="student-award-closed-year-reason {{ $requiresAttachmentReason ? '' : 'd-none' }}">
                <label for="closedYearAttachmentReasonInput" class="form-label fw-medium mb-1">
                    เหตุผลการแก้ไขไฟล์แนบในปีการศึกษาที่ปิดแล้ว
                </label>
                <textarea id="closedYearAttachmentReasonInput"
                          name="reason"
                          rows="2"
                          maxlength="1000"
                          class="form-control @error('reason') is-invalid @enderror">{{ old('reason') }}</textarea>
                @error('reason')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
        @endif

        <section class="student-award-form-attachment-group" aria-labelledby="studentAwardPhotoHeading">
            <div class="student-award-form-attachment-heading">
                <div class="d-flex align-items-center gap-2">
                    <span class="student-award-file-icon" aria-hidden="true">
                        <i class="bi bi-image-fill"></i>
                    </span>
                    <div>
                        <h3 id="studentAwardPhotoHeading" class="h6 fw-semibold mb-0">ภาพถ่าย</h3>
                        <span class="text-muted small">JPG, PNG หรือ WebP ไม่เกิน {{ $imageMaxMb }} MB ต่อภาพ</span>
                    </div>
                </div>
                <span class="badge text-bg-light border">{{ $existingPhotos->count() }} / {{ $photoMax }}</span>
            </div>

            @if ($existingPhotos->isNotEmpty())
                <div class="student-award-edit-image-grid mb-3">
                    @foreach ($existingPhotos as $attachment)
                        <div class="student-award-edit-image">
                            <a href="{{ route($downloadRouteName, [$award, $attachment]) }}"
                               class="student-award-edit-image-link"
                               target="_blank"
                               rel="noopener">
                                <img src="{{ route($downloadRouteName, [$award, $attachment]) }}"
                                     alt="{{ $attachment->title ?: $attachment->file->original_name }}"
                                     loading="lazy">
                            </a>
                            @if ($canManage)
                                <button type="button"
                                        class="btn btn-sm btn-danger student-award-remove-image"
                                        data-confirm-modal
                                        data-confirm-title="ยืนยันการลบภาพ"
                                        data-confirm-message="ต้องการลบภาพนี้หรือไม่"
                                        data-confirm-action="{{ route($destroyRouteName, [$award, $attachment]) }}"
                                        data-confirm-method="DELETE"
                                        title="ลบภาพ"
                                        aria-label="ลบภาพ {{ $attachment->title ?: $attachment->file->original_name }}"
                                        @if ($requiresAttachmentReason) data-confirm-reason-required="true" @endif>
                                    <i class="bi bi-x-lg" aria-hidden="true"></i>
                                </button>
                            @endif
                        </div>
                    @endforeach
                </div>
            @endif

            @if ($photoRemain > 0)
                @error('photos')
                    <div class="alert alert-danger py-2 mb-3">{{ $message }}</div>
                @enderror
                @error('photos.*')
                    <div class="alert alert-danger py-2 mb-3">{{ $message }}</div>
                @enderror
                <div id="photoQueue" class="student-award-upload-queue student-award-photo-queue mb-2"></div>
                <label class="btn btn-outline-primary btn-sm mb-1">
                    <i class="bi bi-images me-1" aria-hidden="true"></i>เลือกภาพ
                    <input type="file"
                           name="photos[]"
                           id="photoFileInput"
                           accept=".jpg,.jpeg,.png,.webp"
                           multiple
                           class="d-none"
                           data-queue="photoQueue"
                           data-max="{{ $photoRemain }}">
                </label>
                <span class="text-muted small ms-2">เพิ่มได้อีก {{ $photoRemain }} ภาพ</span>
            @elseif ($existingPhotos->isEmpty())
                <p class="text-muted small mb-0">ไม่สามารถเพิ่มภาพได้</p>
            @else
                <p class="text-muted small mb-0">ครบ {{ $photoMax }} ภาพแล้ว ลบภาพเดิมก่อนจึงจะเพิ่มได้</p>
            @endif
        </section>

        <section class="student-award-form-attachment-group" aria-labelledby="studentAwardDocumentHeading">
            <div class="student-award-form-attachment-heading">
                <div class="d-flex align-items-center gap-2">
                    <span class="student-award-file-icon is-document" aria-hidden="true">
                        <i class="bi bi-file-earmark-text-fill"></i>
                    </span>
                    <div>
                        <h3 id="studentAwardDocumentHeading" class="h6 fw-semibold mb-0">{{ $docLabel }}</h3>
                        <span class="text-muted small">ไฟล์ภาพไม่เกิน {{ $imageMaxMb }} MB · PDF, DOC หรือ DOCX ไม่เกิน {{ $documentMaxMb }} MB</span>
                    </div>
                </div>
                <span class="badge text-bg-light border">{{ $existingDocs->count() }} / {{ $maxDocs }}</span>
            </div>

            @if ($existingDocs->isNotEmpty())
                <div class="student-award-edit-file-list mb-3">
                    @foreach ($existingDocs as $attachment)
                        <div class="student-award-edit-file">
                            <span class="student-award-file-icon is-document" aria-hidden="true">
                                <i class="bi bi-file-earmark-text"></i>
                            </span>
                            <span class="min-w-0 flex-grow-1">
                                <span class="d-block text-truncate">
                                    {{ $attachment->title ?: $attachment->file->original_name }}
                                </span>
                                <span class="d-block text-muted small">{{ $attachment->file->size_in_mb }} MB</span>
                            </span>
                            <div class="d-flex gap-2 flex-shrink-0">
                                <a href="{{ route($downloadRouteName, [$award, $attachment]) }}"
                                   class="btn btn-sm btn-outline-primary student-award-file-action"
                                   target="_blank"
                                   rel="noopener"
                                   title="ดาวน์โหลดไฟล์"
                                   aria-label="ดาวน์โหลด {{ $attachment->title ?: $attachment->file->original_name }}">
                                    <i class="bi bi-download" aria-hidden="true"></i>
                                </a>
                                @if ($canManage)
                                    <button type="button"
                                            class="btn btn-sm btn-outline-danger student-award-file-action"
                                            data-confirm-modal
                                            data-confirm-title="ยืนยันการลบไฟล์"
                                            data-confirm-message="ต้องการลบไฟล์นี้หรือไม่"
                                            data-confirm-action="{{ route($destroyRouteName, [$award, $attachment]) }}"
                                            data-confirm-method="DELETE"
                                            title="ลบไฟล์"
                                            aria-label="ลบ {{ $attachment->title ?: $attachment->file->original_name }}"
                                            @if ($requiresAttachmentReason) data-confirm-reason-required="true" @endif>
                                        <i class="bi bi-trash" aria-hidden="true"></i>
                                    </button>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif

            @if ($docRemain > 0)
                @error($docFieldName)
                    <div class="alert alert-danger py-2 mb-3">{{ $message }}</div>
                @enderror
                @error($docFieldName.'.*')
                    <div class="alert alert-danger py-2 mb-3">{{ $message }}</div>
                @enderror
                <div id="docQueue" class="student-award-upload-queue mb-2"></div>
                <label class="btn btn-outline-primary btn-sm mb-1">
                    <i class="bi bi-file-earmark-arrow-up me-1" aria-hidden="true"></i>เลือกไฟล์
                    <input type="file"
                           name="{{ $docFieldName }}[]"
                           id="docFileInput"
                           accept=".jpg,.jpeg,.png,.webp,.pdf,.doc,.docx"
                           multiple
                           class="d-none"
                           data-queue="docQueue"
                           data-max="{{ $docRemain }}"
                           data-type="doc">
                </label>
                <span class="text-muted small ms-2">เพิ่มได้อีก {{ $docRemain }} ไฟล์</span>
            @elseif ($existingDocs->isEmpty())
                <p class="text-muted small mb-0">ไม่สามารถเพิ่มไฟล์ได้</p>
            @else
                <p class="text-muted small mb-0">ครบ {{ $maxDocs }} ไฟล์แล้ว ลบไฟล์เดิมก่อนจึงจะเพิ่มได้</p>
            @endif
        </section>

        <section class="student-award-form-attachment-group" aria-labelledby="studentAwardVideoHeading">
            <div class="student-award-form-attachment-heading">
                <div class="d-flex align-items-center gap-2">
                    <span class="student-award-file-icon is-video" aria-hidden="true">
                        <i class="bi bi-film"></i>
                    </span>
                    <div>
                        <h3 id="studentAwardVideoHeading" class="h6 fw-semibold mb-0">วิดีโอ</h3>
                        <span class="text-muted small">MP4 ไม่เกิน {{ $videoMaxMb }} MB</span>
                    </div>
                </div>
                <span class="badge text-bg-light border">{{ $existingVideos->count() }} / {{ $videoMax }}</span>
            </div>

            @if ($existingVideos->isNotEmpty())
                @php($video = $existingVideos->first())
                <div class="student-award-edit-file mb-3">
                    <span class="student-award-file-icon is-video" aria-hidden="true">
                        <i class="bi bi-film"></i>
                    </span>
                    <span class="min-w-0 flex-grow-1">
                        <span class="d-block text-truncate">{{ $video->title ?: $video->file->original_name }}</span>
                        <span class="d-block text-muted small">{{ $video->file->size_in_mb }} MB</span>
                    </span>
                    <div class="d-flex gap-2 flex-shrink-0">
                        <a href="{{ route($downloadRouteName, [$award, $video]) }}"
                           class="btn btn-sm btn-outline-primary student-award-file-action"
                           target="_blank"
                           rel="noopener"
                           title="ดูหรือดาวน์โหลดวิดีโอ"
                           aria-label="ดูหรือดาวน์โหลด {{ $video->title ?: $video->file->original_name }}">
                            <i class="bi bi-download" aria-hidden="true"></i>
                        </a>
                        @if ($canManage)
                            <button type="button"
                                    class="btn btn-sm btn-outline-danger student-award-file-action"
                                    data-confirm-modal
                                    data-confirm-title="ยืนยันการลบวิดีโอ"
                                    data-confirm-message="ต้องการลบวิดีโอนี้หรือไม่"
                                    data-confirm-action="{{ route($destroyRouteName, [$award, $video]) }}"
                                    data-confirm-method="DELETE"
                                    title="ลบวิดีโอ"
                                    aria-label="ลบ {{ $video->title ?: $video->file->original_name }}"
                                    @if ($requiresAttachmentReason) data-confirm-reason-required="true" @endif>
                                <i class="bi bi-trash" aria-hidden="true"></i>
                            </button>
                        @endif
                    </div>
                </div>
            @endif

            @if ($videoRemain > 0)
                @error('video')
                    <div class="alert alert-danger py-2 mb-3">{{ $message }}</div>
                @enderror
                <div id="videoQueue" class="student-award-upload-queue mb-2"></div>
                <label class="btn btn-outline-primary btn-sm mb-1">
                    <i class="bi bi-camera-video me-1" aria-hidden="true"></i>เลือกวิดีโอ
                    <input type="file"
                           name="video"
                           id="videoFileInput"
                           accept=".mp4"
                           class="d-none"
                           data-queue="videoQueue"
                           data-max="1"
                           data-type="video">
                </label>
            @else
                <p class="text-muted small mb-0">มีวิดีโอแล้ว 1 ไฟล์ ลบก่อนจึงจะเพิ่มได้</p>
            @endif
        </section>
    </div>
</section>
