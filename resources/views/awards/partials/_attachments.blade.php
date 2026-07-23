{{--
    ไฟล์แนบรางวัลสถานศึกษา (image / document / video) — ใช้ในหน้า show
    ตัวแปรที่ต้องส่งมา: $award, $downloadRouteName, $storeRouteName, $destroyRouteName, $canManage (bool)
--}}
@php
    $photos    = $award->attachments->where('category', 'image')->values();
    $documents = $award->attachments->where('category', 'document')->values();
    $videos    = $award->attachments->where('category', 'video')->values();
    $photoMax  = 10;
    $docMax    = 5;
    $videoMax  = 1;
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
        <div class="row g-2 mb-3">
            @foreach ($photos as $att)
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
        <form method="POST" action="{{ route($storeRouteName, $award) }}" enctype="multipart/form-data" class="row g-2 align-items-end">
            @csrf
            <input type="hidden" name="category" value="image">
            <div class="col-12 col-md-6">
                <label class="form-label small text-muted">ไฟล์ภาพ (สูงสุด 1 ภาพต่อครั้ง)</label>
                <input type="file" name="file" class="form-control" accept=".jpg,.jpeg,.png,.webp" required>
            </div>
            <div class="col-12 col-md-3">
                <button type="submit" class="btn btn-primary w-100">
                    <i class="bi bi-upload"></i> อัปโหลด
                </button>
            </div>
        </form>
        <div class="form-text mt-1">jpg, jpeg, png, webp · ไม่เกิน 5 MB · เหลืออีก {{ $photoMax - $photos->count() }} ภาพ</div>
    @elseif ($canManage)
        <p class="text-muted small mb-0">ครบ {{ $photoMax }} ภาพแล้ว ลบภาพเดิมก่อนจึงจะเพิ่มได้</p>
    @endif
    </div>
</div>

{{-- ============ เอกสาร / หลักฐาน ============ --}}
<div class="card mb-4">
    <div class="card-header bg-white d-flex align-items-center justify-content-between py-3">
        <span class="d-flex align-items-center gap-2 fw-semibold">
            <i class="bi bi-file-earmark-text-fill text-primary"></i> เอกสาร / หลักฐาน
        </span>
        <span class="badge text-bg-light border">{{ $documents->count() }} / {{ $docMax }}</span>
    </div>
    <div class="card-body">

    @if ($documents->isNotEmpty())
        <ul class="list-group mb-3">
            @foreach ($documents as $att)
                <li class="list-group-item d-flex align-items-center justify-content-between gap-2">
                    <div class="d-flex align-items-center gap-2 min-w-0">
                        <i class="bi bi-file-earmark-text text-secondary flex-shrink-0"></i>
                        <span class="text-truncate">{{ $att->title ?: $att->file->original_name }}</span>
                        <span class="text-muted small flex-shrink-0">({{ $att->file->size_in_mb }} MB)</span>
                    </div>
                    <div class="d-flex gap-2 flex-shrink-0">
                        <a href="{{ route($downloadRouteName, [$award, $att]) }}" class="btn btn-sm btn-outline-primary" target="_blank" rel="noopener">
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
        <p class="text-muted mb-3">ยังไม่มีเอกสาร/หลักฐาน</p>
    @endif

    @if ($canManage && $documents->count() < $docMax)
        <form method="POST" action="{{ route($storeRouteName, $award) }}" enctype="multipart/form-data" class="row g-2 align-items-end">
            @csrf
            <input type="hidden" name="category" value="document">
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
        <div class="form-text mt-1">jpg, jpeg, png, webp, pdf, doc, docx · ไม่เกิน 10 MB · เหลืออีก {{ $docMax - $documents->count() }} ไฟล์</div>
    @elseif ($canManage)
        <p class="text-muted small mb-0">ครบ {{ $docMax }} ไฟล์แล้ว ลบไฟล์เดิมก่อนจึงจะเพิ่มได้</p>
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
        <div class="mb-3">
            <video class="w-100 rounded" style="max-height:360px" controls preload="none">
                <source src="{{ route($downloadRouteName, [$award, $vid]) }}" type="video/mp4">
                <p class="text-muted">เบราว์เซอร์ไม่รองรับ HTML5 video
                    <a href="{{ route($downloadRouteName, [$award, $vid]) }}" class="btn btn-sm btn-outline-primary ms-2">ดาวน์โหลด</a>
                </p>
            </video>
            <div class="d-flex align-items-center justify-content-between mt-2 gap-2">
                <div class="d-flex align-items-center gap-2 min-w-0">
                    <i class="bi bi-film text-secondary flex-shrink-0"></i>
                    <span class="text-truncate">{{ $vid->title ?: $vid->file->original_name }}</span>
                    <span class="text-muted small flex-shrink-0">({{ $vid->file->size_in_mb }} MB)</span>
                </div>
                <div class="d-flex gap-2 flex-shrink-0">
                    <a href="{{ route($downloadRouteName, [$award, $vid]) }}" class="btn btn-sm btn-outline-primary">
                        <i class="bi bi-download"></i> ดาวน์โหลด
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
