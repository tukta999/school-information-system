{{--
    รายการไฟล์แนบและฟอร์มอัปโหลด ใช้ร่วมกันทั้งรางวัลนักเรียนและรางวัลสถานศึกษา
    ตัวแปรที่ต้องส่งมา: $award, $downloadRouteName, $storeRouteName, $destroyRouteName, $canManage (bool)
--}}
<div class="card p-4 mb-3">
    <h2 class="h6 fw-semibold mb-3">ไฟล์แนบ</h2>

    @if ($award->attachments->isEmpty())
        <p class="text-muted mb-3">ยังไม่มีไฟล์แนบ</p>
    @else
        <ul class="list-group mb-3">
            @foreach ($award->attachments as $attachment)
                <li class="list-group-item d-flex align-items-center justify-content-between">
                    <div class="d-flex align-items-center gap-2">
                        <i class="bi {{ $attachment->category === 'image' ? 'bi-image' : ($attachment->category === 'video' ? 'bi-film' : 'bi-file-earmark-text') }}"></i>
                        <span>{{ $attachment->title ?: $attachment->file->original_name }}</span>
                        <span class="text-muted small">({{ $attachment->file->size_in_mb }} MB)</span>
                    </div>
                    <div class="d-flex gap-2">
                        <a href="{{ route($downloadRouteName, [$award, $attachment]) }}" class="btn btn-sm btn-outline-primary">
                            <i class="bi bi-download"></i> ดาวน์โหลด
                        </a>
                        @if ($canManage)
                            <button type="button" class="btn btn-sm btn-outline-danger" data-confirm-modal
                                data-confirm-title="ยืนยันการลบไฟล์แนบ"
                                data-confirm-message="ต้องการลบไฟล์แนบนี้หรือไม่"
                                data-confirm-action="{{ route($destroyRouteName, [$award, $attachment]) }}"
                                data-confirm-method="DELETE">
                                <i class="bi bi-trash"></i>
                            </button>
                        @endif
                    </div>
                </li>
            @endforeach
        </ul>
    @endif

    @if ($canManage)
        <form method="POST" action="{{ route($storeRouteName, $award) }}" enctype="multipart/form-data" class="row g-2 align-items-end">
            @csrf
            <div class="col-12 col-md-3">
                <label class="form-label small text-muted">ประเภทไฟล์</label>
                <select name="category" class="form-select" required>
                    <option value="image">รูปภาพ</option>
                    <option value="document">เอกสาร (PDF/DOC/DOCX)</option>
                    <option value="video">วิดีโอ (MP4)</option>
                </select>
            </div>
            <div class="col-12 col-md-4">
                <label class="form-label small text-muted">ไฟล์</label>
                <input type="file" name="file" class="form-control" required>
            </div>
            <div class="col-12 col-md-3">
                <label class="form-label small text-muted">ชื่อไฟล์ (ถ้ามี)</label>
                <input type="text" name="title" class="form-control">
            </div>
            <div class="col-12 col-md-2">
                <button type="submit" class="btn btn-primary w-100">
                    <i class="bi bi-upload"></i> อัปโหลด
                </button>
            </div>
        </form>
        <div class="form-text mt-2">รูปภาพสูงสุด 10 ไฟล์ (5MB/ไฟล์), เอกสาร PDF/DOC/DOCX สูงสุด 5 ไฟล์, วิดีโอ MP4 สูงสุด 1 ไฟล์ (100MB)</div>
    @endif
</div>
