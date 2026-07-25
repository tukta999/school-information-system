@php
    $photos = $award->attachments->where('category', 'image')->sortBy('sort_order')->values();
    $documents = $award->attachments->where('category', 'document')->sortBy('sort_order')->values();
    $videos = $award->attachments->where('category', 'video')->sortBy('sort_order')->values();
    $attachmentCount = $photos->count() + $documents->count() + $videos->count();
@endphp

<section class="school-award-surface" aria-labelledby="schoolAwardEvidenceHeading">
    <div class="school-award-section-header school-award-section-header-with-count">
        <span class="school-award-section-icon is-evidence" aria-hidden="true">
            <i class="bi bi-paperclip"></i>
        </span>
        <div class="flex-grow-1">
            <h2 id="schoolAwardEvidenceHeading" class="h6 fw-semibold mb-0">หลักฐานประกอบ</h2>
            <span class="text-muted small">ภาพ เอกสาร และวิดีโอที่แนบกับรายการ</span>
        </div>
        <span class="badge text-bg-light border">{{ $attachmentCount }} ไฟล์</span>
    </div>

    <div class="school-award-section-body">
        @if ($attachmentCount === 0)
            <div class="school-award-empty-state">
                <span class="school-award-empty-icon" aria-hidden="true">
                    <i class="bi bi-folder2-open"></i>
                </span>
                <span>ยังไม่มีหลักฐานประกอบ</span>
            </div>
        @else
            @if ($photos->isNotEmpty())
                <section class="school-award-evidence-group" aria-labelledby="schoolAwardPhotosHeading">
                    <div class="school-award-evidence-heading">
                        <h3 id="schoolAwardPhotosHeading" class="h6 mb-0">
                            <i class="bi bi-images me-2 text-primary" aria-hidden="true"></i>ภาพถ่าย
                        </h3>
                        <span class="text-muted small">{{ $photos->count() }} ภาพ</span>
                    </div>

                    <div class="row g-3 align-items-start">
                        @php $featuredPhoto = $photos->first(); @endphp
                        <div class="col-12 {{ $photos->count() > 1 ? 'col-lg-8' : '' }}">
                            <button type="button"
                                    class="school-award-featured-image"
                                    data-bs-toggle="modal"
                                    data-bs-target="#schoolAwardImagePreviewModal"
                                    data-award-image-preview
                                    data-award-image-src="{{ route($downloadRouteName, [$award, $featuredPhoto]) }}"
                                    data-award-image-title="{{ $featuredPhoto->title ?: $featuredPhoto->file->original_name }}">
                                <img src="{{ route($downloadRouteName, [$award, $featuredPhoto]) }}"
                                     alt="{{ $featuredPhoto->title ?: $featuredPhoto->file->original_name }}"
                                     loading="eager">
                                <span class="school-award-image-caption text-truncate">
                                    {{ $featuredPhoto->title ?: $featuredPhoto->file->original_name }}
                                </span>
                            </button>
                        </div>

                        @if ($photos->count() > 1)
                            <div class="col-12 col-lg-4">
                                <div class="school-award-thumbnail-grid">
                                    @foreach ($photos->skip(1) as $photo)
                                        <button type="button"
                                                class="school-award-thumbnail"
                                                data-bs-toggle="modal"
                                                data-bs-target="#schoolAwardImagePreviewModal"
                                                data-award-image-preview
                                                data-award-image-src="{{ route($downloadRouteName, [$award, $photo]) }}"
                                                data-award-image-title="{{ $photo->title ?: $photo->file->original_name }}">
                                            <img src="{{ route($downloadRouteName, [$award, $photo]) }}"
                                                 alt="{{ $photo->title ?: $photo->file->original_name }}"
                                                 loading="lazy">
                                            <span class="visually-hidden">เปิดดูภาพ {{ $loop->iteration + 1 }}</span>
                                        </button>
                                    @endforeach
                                </div>
                            </div>
                        @endif
                    </div>
                </section>
            @endif

            @if ($documents->isNotEmpty())
                <section class="school-award-evidence-group" aria-labelledby="schoolAwardDocumentsHeading">
                    <div class="school-award-evidence-heading">
                        <h3 id="schoolAwardDocumentsHeading" class="h6 mb-0">
                            <i class="bi bi-file-earmark-text me-2 text-primary" aria-hidden="true"></i>เอกสาร / หลักฐาน
                        </h3>
                        <span class="text-muted small">{{ $documents->count() }} ไฟล์</span>
                    </div>

                    <div class="school-award-file-list">
                        @foreach ($documents as $document)
                            <div class="school-award-file-row">
                                <span class="school-award-file-icon" aria-hidden="true">
                                    <i class="bi bi-file-earmark-text"></i>
                                </span>
                                <span class="min-w-0 flex-grow-1">
                                    <span class="d-block fw-medium text-truncate">
                                        {{ $document->title ?: $document->file->original_name }}
                                    </span>
                                    <span class="d-block text-muted small">
                                        {{ strtoupper($document->file->extension) }} · {{ $document->file->size_in_mb }} MB
                                    </span>
                                </span>
                                <a href="{{ route($downloadRouteName, [$award, $document]) }}"
                                   class="btn btn-sm btn-outline-primary flex-shrink-0">
                                    <i class="bi bi-download me-1" aria-hidden="true"></i>ดาวน์โหลด
                                </a>
                            </div>
                        @endforeach
                    </div>
                </section>
            @endif

            @if ($videos->isNotEmpty())
                <section class="school-award-evidence-group" aria-labelledby="schoolAwardVideosHeading">
                    <div class="school-award-evidence-heading">
                        <h3 id="schoolAwardVideosHeading" class="h6 mb-0">
                            <i class="bi bi-film me-2 text-primary" aria-hidden="true"></i>วิดีโอ
                        </h3>
                        <span class="text-muted small">{{ $videos->count() }} ไฟล์</span>
                    </div>

                    @foreach ($videos as $video)
                        <div class="school-award-video-wrap">
                            <video controls preload="metadata" class="school-award-video">
                                <source src="{{ route($downloadRouteName, [$award, $video]) }}" type="{{ $video->file->mime_type }}">
                                เบราว์เซอร์ไม่รองรับการแสดงวิดีโอ
                            </video>
                            <div class="school-award-video-meta">
                                <span class="min-w-0 text-truncate">
                                    {{ $video->title ?: $video->file->original_name }}
                                </span>
                                <a href="{{ route($downloadRouteName, [$award, $video]) }}"
                                   class="btn btn-sm btn-outline-primary flex-shrink-0">
                                    <i class="bi bi-download me-1" aria-hidden="true"></i>ดาวน์โหลด
                                </a>
                            </div>
                        </div>
                    @endforeach
                </section>
            @endif
        @endif
    </div>
</section>

@if ($photos->isNotEmpty())
    <div class="modal fade" id="schoolAwardImagePreviewModal" tabindex="-1"
         aria-labelledby="schoolAwardImagePreviewTitle" aria-hidden="true">
        <div class="modal-dialog modal-xl modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h2 class="modal-title h6 text-truncate" id="schoolAwardImagePreviewTitle">ภาพหลักฐาน</h2>
                    <div class="d-flex align-items-center gap-2 ms-auto">
                        <a href="#" class="btn btn-sm btn-outline-primary" data-award-image-download>
                            <i class="bi bi-download me-1" aria-hidden="true"></i>ดาวน์โหลด
                        </a>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="ปิด"></button>
                    </div>
                </div>
                <div class="modal-body school-award-image-modal-body">
                    <img src="" alt="" data-award-image-modal-image>
                </div>
            </div>
        </div>
    </div>
@endif
