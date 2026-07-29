@php
    $photos = $award->attachments->where('category', 'image')->values();
    $certificates = $award->attachments->where('category', 'certificate')->values();
    $videos = $award->attachments->where('category', 'video')->values();
    $photoMax = (int) config('uploads.max_count.image', 10);
    $certificateMax = (int) config('uploads.max_count.certificate', 10);
    $videoMax = (int) config('uploads.max_count.video', 1);
    $imageMaxMb = (int) config('uploads.max_size_mb.image', 10);
    $documentMaxMb = (int) config('uploads.max_size_mb.document', 5);
    $videoMaxMb = (int) config('uploads.max_size_mb.video', 30);
    $isClosedYear = $award->academicYear?->isClosed() ?? false;
    $canOverrideClosedYear = auth()->user()?->can('academic-years.attachments.override') ?? false;
    $canModifyAttachments = $canManage && (! $isClosedYear || $canOverrideClosedYear);
    $requiresAttachmentReason = $canModifyAttachments && $isClosedYear;
@endphp

<section class="student-award-surface mb-4" aria-labelledby="studentAwardAttachmentsHeading">
    <div class="student-award-section-header">
        <span class="student-award-section-icon is-evidence" aria-hidden="true">
            <i class="bi bi-paperclip"></i>
        </span>
        <h2 id="studentAwardAttachmentsHeading" class="h6 fw-semibold mb-0">ไฟล์หลักฐานและสื่อ</h2>
    </div>

    <div class="student-award-section-body p-0">
        @if ($errors->hasAny(['category', 'file', 'title', 'reason']))
            <div class="alert alert-danger rounded-0 border-start-0 border-end-0 mb-0" role="alert">
                {{ $errors->first() }}
            </div>
        @endif

        @if ($isClosedYear && $canManage && ! $canModifyAttachments)
            <div class="alert alert-warning rounded-0 border-start-0 border-end-0 mb-0" role="alert">
                ปีการศึกษานี้ปิดแล้ว บัญชีของคุณไม่มีสิทธิ์เพิ่มหรือลบไฟล์แนบ
            </div>
        @endif

        <section class="student-award-evidence-group" aria-labelledby="studentAwardSavedPhotosHeading">
            <div class="student-award-evidence-heading">
                <div class="d-flex align-items-center gap-2">
                    <span class="student-award-file-icon" aria-hidden="true">
                        <i class="bi bi-image-fill"></i>
                    </span>
                    <h3 id="studentAwardSavedPhotosHeading" class="h6 fw-semibold mb-0">ภาพถ่าย</h3>
                </div>
                <span class="badge text-bg-light border">{{ $photos->count() }} / {{ $photoMax }}</span>
            </div>

            @if ($photos->isNotEmpty())
                <div class="student-award-photo-gallery mb-3" id="savedPhotoGrid">
                    @foreach ($photos as $attachment)
                        <div class="student-award-photo-item">
                            <a href="{{ route($downloadRouteName, [$award, $attachment]) }}"
                               class="student-award-photo-link"
                               target="_blank"
                               rel="noopener">
                                <img src="{{ route($downloadRouteName, [$award, $attachment]) }}"
                                     alt="{{ $attachment->title ?: $attachment->file->original_name }}"
                                     loading="lazy">
                            </a>
                            @if ($canModifyAttachments)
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
            @else
                <p class="text-muted small mb-3">ยังไม่มีภาพถ่าย</p>
            @endif

            @if ($canModifyAttachments && $photos->count() < $photoMax)
                <div id="studentPhotoUpload"
                     class="student-award-inline-upload"
                     data-store-url="{{ route($storeRouteName, $award) }}"
                     data-csrf="{{ csrf_token() }}"
                     data-remaining="{{ $photoMax - $photos->count() }}"
                     data-reason-required="{{ $requiresAttachmentReason ? 'true' : 'false' }}"
                     @if ($requiresAttachmentReason) data-reason-input="studentAwardPhotoReason" @endif>
                    @if ($requiresAttachmentReason)
                        <div class="mb-3">
                            <label for="studentAwardPhotoReason" class="form-label small fw-medium">
                                เหตุผลในการเพิ่มภาพในปีการศึกษาที่ปิดแล้ว <span class="text-danger">*</span>
                            </label>
                            <textarea id="studentAwardPhotoReason"
                                      rows="2"
                                      maxlength="1000"
                                      class="form-control"
                                      required>{{ old('reason') }}</textarea>
                        </div>
                    @endif
                    <div id="photoPreviewQueue" class="row g-2 student-award-photo-queue mb-2"></div>
                    <div class="d-flex flex-wrap gap-2 align-items-center">
                        <label class="btn btn-outline-primary btn-sm mb-0">
                            <i class="bi bi-images me-1" aria-hidden="true"></i>เลือกภาพ
                            <input type="file"
                                   id="photoFileInput"
                                   accept=".jpg,.jpeg,.png,.webp"
                                   multiple
                                   class="d-none">
                        </label>
                        <button type="button" id="photoUploadBtn" class="btn btn-primary btn-sm d-none">
                            <i class="bi bi-upload me-1" aria-hidden="true"></i>อัปโหลดทั้งหมด
                        </button>
                        <span id="photoUploadStatus" class="text-muted small"></span>
                        <span class="text-muted small">ไม่เกิน {{ $imageMaxMb }} MB ต่อภาพ · เพิ่มได้อีก {{ $photoMax - $photos->count() }} ภาพ</span>
                    </div>
                </div>
            @elseif ($canModifyAttachments)
                <p class="text-muted small mb-0">ครบ {{ $photoMax }} ภาพแล้ว ลบภาพเดิมก่อนจึงจะเพิ่มได้</p>
            @endif
        </section>

        <section class="student-award-evidence-group" aria-labelledby="studentAwardCertificatesHeading">
            <div class="student-award-evidence-heading">
                <div class="d-flex align-items-center gap-2">
                    <span class="student-award-file-icon is-document" aria-hidden="true">
                        <i class="bi bi-file-earmark-text-fill"></i>
                    </span>
                    <h3 id="studentAwardCertificatesHeading" class="h6 fw-semibold mb-0">เกียรติบัตร / หลักฐาน</h3>
                </div>
                <span class="badge text-bg-light border">{{ $certificates->count() }} / {{ $certificateMax }}</span>
            </div>

            @if ($certificates->isNotEmpty())
                <div class="student-award-file-list mb-3">
                    @foreach ($certificates as $attachment)
                        <div class="student-award-file-row">
                            <span class="student-award-file-icon is-document" aria-hidden="true">
                                <i class="bi bi-file-earmark-text"></i>
                            </span>
                            <span class="min-w-0 flex-grow-1">
                                <span class="d-block text-break">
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
                                @if ($canModifyAttachments)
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
            @else
                <p class="text-muted small mb-3">ยังไม่มีเกียรติบัตรหรือหลักฐาน</p>
            @endif

            @if ($canModifyAttachments && $certificates->count() < $certificateMax)
                <form method="POST"
                      action="{{ route($storeRouteName, $award) }}"
                      enctype="multipart/form-data"
                      class="row g-3 align-items-end student-award-inline-upload">
                    @csrf
                    <input type="hidden" name="category" value="certificate">
                    @if ($requiresAttachmentReason)
                        <div class="col-12">
                            <label for="studentAwardCertificateReason" class="form-label small fw-medium">
                                เหตุผลในการเพิ่มไฟล์ในปีการศึกษาที่ปิดแล้ว <span class="text-danger">*</span>
                            </label>
                            <textarea name="reason"
                                      id="studentAwardCertificateReason"
                                      rows="2"
                                      maxlength="1000"
                                      class="form-control @error('reason') is-invalid @enderror"
                                      required>{{ old('reason') }}</textarea>
                            @error('reason')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    @endif
                    <div class="col-12 col-lg-5">
                        <label for="studentAwardCertificateFile" class="form-label small text-muted">ไฟล์</label>
                        <input type="file"
                               name="file"
                               id="studentAwardCertificateFile"
                               class="form-control"
                               accept=".jpg,.jpeg,.png,.webp,.pdf,.doc,.docx"
                               required>
                    </div>
                    <div class="col-12 col-sm-8 col-lg-5">
                        <label for="studentAwardCertificateTitle" class="form-label small text-muted">ชื่อไฟล์</label>
                        <input type="text"
                               name="title"
                               id="studentAwardCertificateTitle"
                               class="form-control"
                               maxlength="255">
                    </div>
                    <div class="col-12 col-sm-4 col-lg-2">
                        <button type="submit" class="btn btn-primary w-100">
                            <i class="bi bi-upload me-1" aria-hidden="true"></i>อัปโหลด
                        </button>
                    </div>
                </form>
                <div class="text-muted small mt-2">
                    ไฟล์ภาพไม่เกิน {{ $imageMaxMb }} MB · PDF, DOC หรือ DOCX ไม่เกิน {{ $documentMaxMb }} MB · เพิ่มได้อีก {{ $certificateMax - $certificates->count() }} ไฟล์
                </div>
            @elseif ($canModifyAttachments)
                <p class="text-muted small mb-0">ครบ {{ $certificateMax }} ไฟล์แล้ว ลบไฟล์เดิมก่อนจึงจะเพิ่มได้</p>
            @endif
        </section>

        <section class="student-award-evidence-group" aria-labelledby="studentAwardSavedVideoHeading">
            <div class="student-award-evidence-heading">
                <div class="d-flex align-items-center gap-2">
                    <span class="student-award-file-icon is-video" aria-hidden="true">
                        <i class="bi bi-film"></i>
                    </span>
                    <h3 id="studentAwardSavedVideoHeading" class="h6 fw-semibold mb-0">วิดีโอ</h3>
                </div>
                <span class="badge text-bg-light border">{{ $videos->count() }} / {{ $videoMax }}</span>
            </div>

            @if ($videos->isNotEmpty())
                @php($video = $videos->first())
                <div class="student-award-file-row student-award-video-row mb-3">
                    <span class="student-award-file-icon is-video" aria-hidden="true">
                        <i class="bi bi-film"></i>
                    </span>
                    <span class="min-w-0 flex-grow-1">
                        <span class="d-block text-break">{{ $video->title ?: $video->file->original_name }}</span>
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
                        @if ($canModifyAttachments)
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
            @else
                <p class="text-muted small mb-3">ยังไม่มีวิดีโอ</p>
            @endif

            @if ($canModifyAttachments && $videos->isEmpty())
                <form method="POST"
                      action="{{ route($storeRouteName, $award) }}"
                      enctype="multipart/form-data"
                      class="row g-3 align-items-end student-award-inline-upload">
                    @csrf
                    <input type="hidden" name="category" value="video">
                    @if ($requiresAttachmentReason)
                        <div class="col-12">
                            <label for="studentAwardVideoReason" class="form-label small fw-medium">
                                เหตุผลในการเพิ่มวิดีโอในปีการศึกษาที่ปิดแล้ว <span class="text-danger">*</span>
                            </label>
                            <textarea name="reason"
                                      id="studentAwardVideoReason"
                                      rows="2"
                                      maxlength="1000"
                                      class="form-control @error('reason') is-invalid @enderror"
                                      required>{{ old('reason') }}</textarea>
                            @error('reason')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>
                    @endif
                    <div class="col-12 col-lg-5">
                        <label for="studentAwardVideoFile" class="form-label small text-muted">ไฟล์วิดีโอ</label>
                        <input type="file"
                               name="file"
                               id="studentAwardVideoFile"
                               class="form-control"
                               accept=".mp4"
                               required>
                    </div>
                    <div class="col-12 col-sm-8 col-lg-5">
                        <label for="studentAwardVideoTitle" class="form-label small text-muted">ชื่อไฟล์</label>
                        <input type="text"
                               name="title"
                               id="studentAwardVideoTitle"
                               class="form-control"
                               maxlength="255">
                    </div>
                    <div class="col-12 col-sm-4 col-lg-2">
                        <button type="submit" class="btn btn-primary w-100">
                            <i class="bi bi-upload me-1" aria-hidden="true"></i>อัปโหลด
                        </button>
                    </div>
                </form>
                <div class="text-muted small mt-2">MP4 ไม่เกิน {{ $videoMaxMb }} MB</div>
            @elseif ($canModifyAttachments)
                <p class="text-muted small mb-0">มีวิดีโอแล้ว 1 ไฟล์ ลบก่อนจึงจะเพิ่มได้</p>
            @endif
        </section>
    </div>
</section>
