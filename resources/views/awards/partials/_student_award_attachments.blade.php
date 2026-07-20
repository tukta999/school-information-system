{{--
    ไฟล์แนบรางวัลนักเรียน (photo / certificate / video)
    ตัวแปรที่ต้องส่งมา: $award, $downloadRouteName, $storeRouteName, $destroyRouteName, $canManage (bool)
--}}
@php
    $photos       = $award->attachments->where('category', 'image')->values();
    $certificates = $award->attachments->where('category', 'certificate')->values();
    $videos       = $award->attachments->where('category', 'video')->values();
    $photoMax     = 10;
    $certMax      = 10;
    $videoMax     = 1;
@endphp

{{-- ============ ภาพถ่าย ============ --}}
<div class="card mb-4">
    <div class="card-header bg-white d-flex align-items-center justify-content-between py-3">
        <span class="d-flex align-items-center gap-2 fw-semibold">
            <i class="bi bi-image-fill text-primary"></i> ภาพถ่าย
        </span>
        <span class="badge text-bg-light border">{{ $photos->count() }} / {{ $photoMax }}</span>
    </div>
    <div class="card-body">

    @if ($photos->isNotEmpty())
        <div class="row g-2 mb-3" id="savedPhotoGrid">
            @foreach ($photos as $att)
                <div class="col-6 col-sm-4 col-md-3 col-lg-2">
                    <div class="position-relative border rounded overflow-hidden" style="aspect-ratio:1">
                        <a href="{{ route($downloadRouteName, [$award, $att]) }}" target="_blank">
                            <img src="{{ route($downloadRouteName, [$award, $att]) }}" class="w-100 h-100 object-fit-cover" alt="{{ $att->title ?: $att->file->original_name }}" loading="lazy">
                        </a>
                        @if ($canManage)
                            <button type="button" class="btn btn-sm btn-danger position-absolute top-0 end-0 m-1 p-0 lh-1"
                                style="width:1.5rem;height:1.5rem"
                                data-confirm-modal
                                data-confirm-title="ยืนยันการลบภาพ"
                                data-confirm-message="ต้องการลบภาพนี้หรือไม่"
                                data-confirm-action="{{ route($destroyRouteName, [$award, $att]) }}"
                                data-confirm-method="DELETE">
                                <i class="bi bi-x"></i>
                            </button>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    @else
        <p class="text-muted mb-3">ยังไม่มีภาพถ่าย</p>
    @endif

    @if ($canManage && $photos->count() < $photoMax)
        <div id="studentPhotoUpload"
            data-store-url="{{ route($storeRouteName, $award) }}"
            data-csrf="{{ csrf_token() }}"
            data-remaining="{{ $photoMax - $photos->count() }}">
            <div id="photoPreviewQueue" class="row g-2 mb-2"></div>
            <div class="d-flex gap-2 align-items-center">
                <label class="btn btn-outline-primary btn-sm mb-0">
                    <i class="bi bi-images"></i> เลือกภาพ (สูงสุด {{ $photoMax - $photos->count() }} ภาพ)
                    <input type="file" id="photoFileInput" accept=".jpg,.jpeg,.png,.webp" multiple class="d-none">
                </label>
                <button type="button" id="photoUploadBtn" class="btn btn-primary btn-sm d-none">
                    <i class="bi bi-upload"></i> อัปโหลดทั้งหมด
                </button>
                <span id="photoUploadStatus" class="text-muted small"></span>
            </div>
            <div class="form-text">jpg, jpeg, png, webp · ไม่เกิน 5 MB ต่อภาพ · ไม่บังคับ</div>
        </div>
    @elseif ($canManage)
        <p class="text-muted small mb-0">ครบ {{ $photoMax }} ภาพแล้ว ลบภาพเดิมก่อนจึงจะเพิ่มได้</p>
    @endif
    </div>
</div>

{{-- ============ เกียรติบัตร/หลักฐาน ============ --}}
<div class="card mb-4">
    <div class="card-header bg-white d-flex align-items-center justify-content-between py-3">
        <span class="d-flex align-items-center gap-2 fw-semibold">
            <i class="bi bi-file-earmark-text-fill text-primary"></i> เกียรติบัตร / หลักฐาน
        </span>
        <span class="badge text-bg-light border">{{ $certificates->count() }} / {{ $certMax }}</span>
    </div>
    <div class="card-body">

    @if ($certificates->isNotEmpty())
        <ul class="list-group mb-3">
            @foreach ($certificates as $att)
                <li class="list-group-item d-flex align-items-center justify-content-between">
                    <div class="d-flex align-items-center gap-2">
                        <i class="bi bi-file-earmark-text text-secondary"></i>
                        <span>{{ $att->title ?: $att->file->original_name }}</span>
                        <span class="text-muted small">({{ $att->file->size_in_mb }} MB)</span>
                    </div>
                    <div class="d-flex gap-2">
                        <a href="{{ route($downloadRouteName, [$award, $att]) }}" class="btn btn-sm btn-outline-primary">
                            <i class="bi bi-download"></i> ดาวน์โหลด
                        </a>
                        @if ($canManage)
                            <button type="button" class="btn btn-sm btn-outline-danger"
                                data-confirm-modal
                                data-confirm-title="ยืนยันการลบไฟล์"
                                data-confirm-message="ต้องการลบไฟล์นี้หรือไม่"
                                data-confirm-action="{{ route($destroyRouteName, [$award, $att]) }}"
                                data-confirm-method="DELETE">
                                <i class="bi bi-trash"></i>
                            </button>
                        @endif
                    </div>
                </li>
            @endforeach
        </ul>
    @else
        <p class="text-muted mb-3">ยังไม่มีเกียรติบัตร/หลักฐาน</p>
    @endif

    @if ($canManage && $certificates->count() < $certMax)
        <form method="POST" action="{{ route($storeRouteName, $award) }}" enctype="multipart/form-data" class="row g-2 align-items-end">
            @csrf
            <input type="hidden" name="category" value="certificate">
            <div class="col-12 col-md-5">
                <label class="form-label small text-muted">ไฟล์</label>
                <input type="file" name="file" class="form-control" accept=".jpg,.jpeg,.png,.webp,.pdf,.doc,.docx" required>
            </div>
            <div class="col-12 col-md-4">
                <label class="form-label small text-muted">ชื่อไฟล์ (ถ้ามี)</label>
                <input type="text" name="title" class="form-control">
            </div>
            <div class="col-12 col-md-3">
                <button type="submit" class="btn btn-primary w-100">
                    <i class="bi bi-upload"></i> อัปโหลด
                </button>
            </div>
        </form>
        <div class="form-text mt-1">jpg, jpeg, png, webp, pdf, doc, docx · ไม่เกิน 10 MB · ไม่บังคับ · เหลือได้อีก {{ $certMax - $certificates->count() }} ไฟล์</div>
    @elseif ($canManage)
        <p class="text-muted small mb-0">ครบ {{ $certMax }} ไฟล์แล้ว ลบไฟล์เดิมก่อนจึงจะเพิ่มได้</p>
    @endif
    </div>
</div>

{{-- ============ วิดีโอ ============ --}}
<div class="card mb-4">
    <div class="card-header bg-white d-flex align-items-center justify-content-between py-3">
        <span class="d-flex align-items-center gap-2 fw-semibold">
            <i class="bi bi-film text-primary"></i> วิดีโอ
        </span>
        <span class="badge text-bg-light border">{{ $videos->count() }} / {{ $videoMax }}</span>
    </div>
    <div class="card-body">

    @if ($videos->isNotEmpty())
        @php $vid = $videos->first(); @endphp
        <div class="d-flex align-items-center justify-content-between border rounded p-3 mb-3">
            <div class="d-flex align-items-center gap-2">
                <i class="bi bi-film text-secondary"></i>
                <span>{{ $vid->title ?: $vid->file->original_name }}</span>
                <span class="text-muted small">({{ $vid->file->size_in_mb }} MB)</span>
            </div>
            <div class="d-flex gap-2">
                <a href="{{ route($downloadRouteName, [$award, $vid]) }}" class="btn btn-sm btn-outline-primary">
                    <i class="bi bi-download"></i> ดาวน์โหลด / ดู
                </a>
                @if ($canManage)
                    <button type="button" class="btn btn-sm btn-outline-danger"
                        data-confirm-modal
                        data-confirm-title="ยืนยันการลบวิดีโอ"
                        data-confirm-message="ต้องการลบวิดีโอนี้หรือไม่"
                        data-confirm-action="{{ route($destroyRouteName, [$award, $vid]) }}"
                        data-confirm-method="DELETE">
                        <i class="bi bi-trash"></i>
                    </button>
                @endif
            </div>
        </div>
    @else
        <p class="text-muted mb-3">ยังไม่มีวิดีโอ</p>
    @endif

    @if ($canManage && $videos->isEmpty())
        <form method="POST" action="{{ route($storeRouteName, $award) }}" enctype="multipart/form-data" class="row g-2 align-items-end">
            @csrf
            <input type="hidden" name="category" value="video">
            <div class="col-12 col-md-5">
                <label class="form-label small text-muted">ไฟล์วิดีโอ</label>
                <input type="file" name="file" class="form-control" accept=".mp4" required>
            </div>
            <div class="col-12 col-md-4">
                <label class="form-label small text-muted">ชื่อไฟล์ (ถ้ามี)</label>
                <input type="text" name="title" class="form-control">
            </div>
            <div class="col-12 col-md-3">
                <button type="submit" class="btn btn-primary w-100">
                    <i class="bi bi-upload"></i> อัปโหลด
                </button>
            </div>
        </form>
        <div class="form-text mt-1">MP4 เท่านั้น · ไม่เกิน 50 MB · ไม่บังคับ</div>
    @elseif ($canManage)
        <p class="text-muted small mb-0">มีวิดีโอแล้ว 1 ไฟล์ ลบก่อนจึงจะเพิ่มได้</p>
    @endif
    </div>
</div>
