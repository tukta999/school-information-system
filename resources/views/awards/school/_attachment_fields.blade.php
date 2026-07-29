@php
    $award ??= null;
    $existingPhotos = $award
        ? $award->attachments->where('category', 'image')->sortBy('sort_order')->values()
        : collect();
    $existingDocuments = $award
        ? $award->attachments->where('category', 'document')->sortBy('sort_order')->values()
        : collect();
    $existingVideos = $award
        ? $award->attachments->where('category', 'video')->sortBy('sort_order')->values()
        : collect();
    $removedAttachmentIds = collect(old('removed_attachment_ids', []))
        ->map(fn ($id) => (int) $id)
        ->unique();

    $photoMax = (int) config('uploads.max_count.image', 10);
    $documentMax = (int) config('uploads.max_count.document', 5);
    $videoMax = (int) config('uploads.max_count.video', 1);
    $imageMaxMb = (int) config('uploads.max_size_mb.image', 10);
    $documentMaxMb = (int) config('uploads.max_size_mb.document', 5);
    $videoMaxMb = (int) config('uploads.max_size_mb.video', 30);

    $photoPendingCount = $existingPhotos->whereIn('id', $removedAttachmentIds)->count();
    $documentPendingCount = $existingDocuments->whereIn('id', $removedAttachmentIds)->count();
    $videoPendingCount = $existingVideos->whereIn('id', $removedAttachmentIds)->count();
    $photoCapacity = max(0, $photoMax - $existingPhotos->count() + $photoPendingCount);
    $documentCapacity = max(0, $documentMax - $existingDocuments->count() + $documentPendingCount);
    $videoCapacity = max(0, $videoMax - $existingVideos->count() + $videoPendingCount);

    $selectedYearId = old('academic_year_id', $award?->academic_year_id ?? optional($currentYear ?? null)->id);
    $selectedYear = $award?->academicYear
        ?? collect($academicYears ?? [])->firstWhere('id', (int) $selectedYearId);
    $requiresAttachmentReason = $selectedYear?->isClosed() ?? false;
@endphp

<section class="school-award-form-surface mb-4" aria-labelledby="schoolAwardAttachmentHeading"
         data-school-award-attachments>
    <div class="school-award-section-header">
        <span class="school-award-section-icon is-evidence" aria-hidden="true">
            <i class="bi bi-paperclip"></i>
        </span>
        <div>
            <h2 id="schoolAwardAttachmentHeading" class="h6 fw-semibold mb-0">หลักฐานประกอบ</h2>
            <span class="text-muted small">ไม่บังคับ</span>
        </div>
    </div>

    <div class="school-award-section-body p-0">
        <div id="closedYearAttachmentReason"
             class="school-award-closed-year-reason {{ $requiresAttachmentReason ? '' : 'd-none' }}">
            <label for="closedYearAttachmentReasonInput" class="form-label fw-medium mb-1">
                เหตุผลการเปลี่ยนแปลงหลักฐานในปีการศึกษาที่ปิดแล้ว
                <span class="text-danger">*</span>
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

        @error('removed_attachment_ids')
            <div class="alert alert-danger rounded-0 border-start-0 border-end-0 mb-0">{{ $message }}</div>
        @enderror
        @error('removed_attachment_ids.*')
            <div class="alert alert-danger rounded-0 border-start-0 border-end-0 mb-0">{{ $message }}</div>
        @enderror

        <section class="school-award-form-attachment-group"
                 data-attachment-category="image"
                 data-attachment-max="{{ $photoMax }}"
                 data-existing-count="{{ $existingPhotos->count() }}">
            <div class="school-award-form-attachment-heading">
                <span class="d-flex align-items-center gap-2 fw-semibold">
                    <i class="bi bi-images text-primary" aria-hidden="true"></i>ภาพถ่าย
                </span>
                <span class="badge text-bg-light border" data-attachment-count>
                    {{ $existingPhotos->count() - $photoPendingCount }} / {{ $photoMax }}
                </span>
            </div>

            @if ($existingPhotos->isNotEmpty())
                <div class="school-award-edit-image-grid mb-3">
                    @foreach ($existingPhotos as $attachment)
                        @php $pendingRemoval = $removedAttachmentIds->contains($attachment->id); @endphp
                        <div class="school-award-edit-image {{ $pendingRemoval ? 'is-pending-removal' : '' }}"
                             data-attachment-removal-item>
                            <a href="{{ route('awards.school.attachments.download', [$award, $attachment]) }}"
                               class="school-award-edit-image-link"
                               target="_blank"
                               rel="noopener">
                                <img src="{{ route('awards.school.attachments.download', [$award, $attachment]) }}"
                                     alt="{{ $attachment->title ?: $attachment->file->original_name }}"
                                     loading="lazy">
                            </a>
                            <span class="school-award-pending-removal-label">
                                <i class="bi bi-clock-history me-1" aria-hidden="true"></i>รอลบเมื่อบันทึก
                            </span>
                            <input type="checkbox"
                                   name="removed_attachment_ids[]"
                                   value="{{ $attachment->id }}"
                                   class="d-none"
                                   data-attachment-removal-input
                                   @checked($pendingRemoval)>
                            <button type="button"
                                    class="btn btn-sm {{ $pendingRemoval ? 'btn-outline-secondary' : 'btn-outline-danger' }} school-award-remove-media"
                                    data-attachment-removal-toggle
                                    aria-pressed="{{ $pendingRemoval ? 'true' : 'false' }}">
                                <i class="bi {{ $pendingRemoval ? 'bi-arrow-counterclockwise' : 'bi-trash' }}" data-removal-icon aria-hidden="true"></i>
                                <span class="visually-hidden" data-removal-label>
                                    {{ $pendingRemoval ? 'ยกเลิกการนำภาพออก' : 'นำภาพออก' }}
                                </span>
                            </button>
                        </div>
                    @endforeach
                </div>
            @endif

            @error('photos') <div class="alert alert-danger py-2">{{ $message }}</div> @enderror
            @error('photos.*') <div class="alert alert-danger py-2">{{ $message }}</div> @enderror
            <div id="schoolAwardPhotoQueue" class="mb-2"></div>
            <div class="d-flex flex-wrap align-items-center gap-2">
                <label class="btn btn-sm btn-outline-primary mb-0 {{ $photoCapacity === 0 ? 'disabled' : '' }}"
                       data-attachment-picker
                       aria-disabled="{{ $photoCapacity === 0 ? 'true' : 'false' }}">
                    <i class="bi bi-plus-lg me-1" aria-hidden="true"></i>เลือกภาพ
                    <input type="file"
                           name="photos[]"
                           id="schoolAwardPhotoInput"
                           accept=".jpg,.jpeg,.png,.webp"
                           multiple
                           class="d-none"
                           data-queue="schoolAwardPhotoQueue"
                           data-type="image"
                           data-preview-fit="contain"
                           data-max="{{ $photoCapacity }}"
                           @disabled($photoCapacity === 0)>
                </label>
                <span class="form-text mt-0">JPG, PNG, WEBP · ไม่เกิน {{ $imageMaxMb }} MB ต่อภาพ</span>
            </div>
            <div class="small text-danger d-none mt-2" data-attachment-capacity-error>
                นำไฟล์ใหม่ออกจากคิวก่อนยกเลิกการลบไฟล์เดิม
            </div>
        </section>

        <section class="school-award-form-attachment-group"
                 data-attachment-category="document"
                 data-attachment-max="{{ $documentMax }}"
                 data-existing-count="{{ $existingDocuments->count() }}">
            <div class="school-award-form-attachment-heading">
                <span class="d-flex align-items-center gap-2 fw-semibold">
                    <i class="bi bi-file-earmark-text text-primary" aria-hidden="true"></i>เอกสาร / หลักฐาน
                </span>
                <span class="badge text-bg-light border" data-attachment-count>
                    {{ $existingDocuments->count() - $documentPendingCount }} / {{ $documentMax }}
                </span>
            </div>

            @if ($existingDocuments->isNotEmpty())
                <div class="school-award-edit-file-list mb-3">
                    @foreach ($existingDocuments as $attachment)
                        @php $pendingRemoval = $removedAttachmentIds->contains($attachment->id); @endphp
                        <div class="school-award-edit-file {{ $pendingRemoval ? 'is-pending-removal' : '' }}"
                             data-attachment-removal-item>
                            <span class="school-award-file-icon" aria-hidden="true">
                                <i class="bi bi-file-earmark-text"></i>
                            </span>
                            <span class="min-w-0 flex-grow-1">
                                <span class="d-block fw-medium text-truncate">
                                    {{ $attachment->title ?: $attachment->file->original_name }}
                                </span>
                                <span class="d-block text-muted small">
                                    {{ strtoupper($attachment->file->extension) }} · {{ $attachment->file->size_in_mb }} MB
                                </span>
                                <span class="school-award-pending-removal-text">
                                    <i class="bi bi-clock-history me-1" aria-hidden="true"></i>รอลบเมื่อบันทึก
                                </span>
                            </span>
                            <a href="{{ route('awards.school.attachments.download', [$award, $attachment]) }}"
                               class="btn btn-sm btn-outline-primary flex-shrink-0"
                               target="_blank"
                               rel="noopener"
                               aria-label="ดาวน์โหลด {{ $attachment->file->original_name }}">
                                <i class="bi bi-download" aria-hidden="true"></i>
                            </a>
                            <input type="checkbox"
                                   name="removed_attachment_ids[]"
                                   value="{{ $attachment->id }}"
                                   class="d-none"
                                   data-attachment-removal-input
                                   @checked($pendingRemoval)>
                            <button type="button"
                                    class="btn btn-sm {{ $pendingRemoval ? 'btn-outline-secondary' : 'btn-outline-danger' }} flex-shrink-0"
                                    data-attachment-removal-toggle
                                    aria-pressed="{{ $pendingRemoval ? 'true' : 'false' }}">
                                <i class="bi {{ $pendingRemoval ? 'bi-arrow-counterclockwise' : 'bi-trash' }} me-1" data-removal-icon aria-hidden="true"></i>
                                <span data-removal-label>{{ $pendingRemoval ? 'ยกเลิก' : 'นำออก' }}</span>
                            </button>
                        </div>
                    @endforeach
                </div>
            @endif

            @error('documents') <div class="alert alert-danger py-2">{{ $message }}</div> @enderror
            @error('documents.*') <div class="alert alert-danger py-2">{{ $message }}</div> @enderror
            <div id="schoolAwardDocumentQueue" class="mb-2"></div>
            <div class="d-flex flex-wrap align-items-center gap-2">
                <label class="btn btn-sm btn-outline-primary mb-0 {{ $documentCapacity === 0 ? 'disabled' : '' }}"
                       data-attachment-picker
                       aria-disabled="{{ $documentCapacity === 0 ? 'true' : 'false' }}">
                    <i class="bi bi-plus-lg me-1" aria-hidden="true"></i>เลือกเอกสาร
                    <input type="file"
                           name="documents[]"
                           id="schoolAwardDocumentInput"
                           accept=".jpg,.jpeg,.png,.webp,.pdf,.doc,.docx"
                           multiple
                           class="d-none"
                           data-queue="schoolAwardDocumentQueue"
                           data-type="doc"
                           data-max="{{ $documentCapacity }}"
                           @disabled($documentCapacity === 0)>
                </label>
                <span class="form-text mt-0">JPG, PNG, WEBP ไม่เกิน {{ $imageMaxMb }} MB · PDF, DOC, DOCX ไม่เกิน {{ $documentMaxMb }} MB</span>
            </div>
            <div class="small text-danger d-none mt-2" data-attachment-capacity-error>
                นำไฟล์ใหม่ออกจากคิวก่อนยกเลิกการลบไฟล์เดิม
            </div>
        </section>

        <section class="school-award-form-attachment-group"
                 data-attachment-category="video"
                 data-attachment-max="{{ $videoMax }}"
                 data-existing-count="{{ $existingVideos->count() }}">
            <div class="school-award-form-attachment-heading">
                <span class="d-flex align-items-center gap-2 fw-semibold">
                    <i class="bi bi-film text-primary" aria-hidden="true"></i>วิดีโอ
                </span>
                <span class="badge text-bg-light border" data-attachment-count>
                    {{ $existingVideos->count() - $videoPendingCount }} / {{ $videoMax }}
                </span>
            </div>

            @foreach ($existingVideos as $attachment)
                @php $pendingRemoval = $removedAttachmentIds->contains($attachment->id); @endphp
                <div class="school-award-edit-file mb-3 {{ $pendingRemoval ? 'is-pending-removal' : '' }}"
                     data-attachment-removal-item>
                    <span class="school-award-file-icon" aria-hidden="true">
                        <i class="bi bi-film"></i>
                    </span>
                    <span class="min-w-0 flex-grow-1">
                        <span class="d-block fw-medium text-truncate">
                            {{ $attachment->title ?: $attachment->file->original_name }}
                        </span>
                        <span class="d-block text-muted small">MP4 · {{ $attachment->file->size_in_mb }} MB</span>
                        <span class="school-award-pending-removal-text">
                            <i class="bi bi-clock-history me-1" aria-hidden="true"></i>รอลบเมื่อบันทึก
                        </span>
                    </span>
                    <a href="{{ route('awards.school.attachments.download', [$award, $attachment]) }}"
                       class="btn btn-sm btn-outline-primary flex-shrink-0"
                       target="_blank"
                       rel="noopener"
                       aria-label="ดาวน์โหลด {{ $attachment->file->original_name }}">
                        <i class="bi bi-download" aria-hidden="true"></i>
                    </a>
                    <input type="checkbox"
                           name="removed_attachment_ids[]"
                           value="{{ $attachment->id }}"
                           class="d-none"
                           data-attachment-removal-input
                           @checked($pendingRemoval)>
                    <button type="button"
                            class="btn btn-sm {{ $pendingRemoval ? 'btn-outline-secondary' : 'btn-outline-danger' }} flex-shrink-0"
                            data-attachment-removal-toggle
                            aria-pressed="{{ $pendingRemoval ? 'true' : 'false' }}">
                        <i class="bi {{ $pendingRemoval ? 'bi-arrow-counterclockwise' : 'bi-trash' }} me-1" data-removal-icon aria-hidden="true"></i>
                        <span data-removal-label>{{ $pendingRemoval ? 'ยกเลิก' : 'นำออก' }}</span>
                    </button>
                </div>
            @endforeach

            @error('video') <div class="alert alert-danger py-2">{{ $message }}</div> @enderror
            <div id="schoolAwardVideoQueue" class="mb-2"></div>
            <div class="d-flex flex-wrap align-items-center gap-2">
                <label class="btn btn-sm btn-outline-primary mb-0 {{ $videoCapacity === 0 ? 'disabled' : '' }}"
                       data-attachment-picker
                       aria-disabled="{{ $videoCapacity === 0 ? 'true' : 'false' }}">
                    <i class="bi bi-plus-lg me-1" aria-hidden="true"></i>เลือกวิดีโอ
                    <input type="file"
                           name="video"
                           id="schoolAwardVideoInput"
                           accept=".mp4"
                           class="d-none"
                           data-queue="schoolAwardVideoQueue"
                           data-type="video"
                           data-max="{{ $videoCapacity }}"
                           @disabled($videoCapacity === 0)>
                </label>
                <span class="form-text mt-0">MP4 · ไม่เกิน {{ $videoMaxMb }} MB</span>
            </div>
            <div class="small text-danger d-none mt-2" data-attachment-capacity-error>
                นำไฟล์ใหม่ออกจากคิวก่อนยกเลิกการลบไฟล์เดิม
            </div>
        </section>
    </div>
</section>
