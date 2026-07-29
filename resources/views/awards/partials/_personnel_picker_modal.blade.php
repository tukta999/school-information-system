{{--
    Modal ค้นหาและเลือกครู/บุคลากรผู้รับผิดชอบหลายคน พร้อมบทบาท
    ต้องมี container #selectedPersonnelList ในฟอร์มหลัก (ชื่อ input personnel[i][personnel_id] / personnel[i][duty_role])
--}}
<div class="modal fade" id="personnelPickerModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">ค้นหาครู/บุคลากร</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="ปิด"></button>
            </div>
            <div class="modal-body">
                <div class="live-filter-search-control mb-3">
                    <i class="bi bi-search" aria-hidden="true"></i>
                    <input type="search" id="personnelPickerSearch" class="form-control" autocomplete="off"
                           placeholder="ค้นหารหัส ชื่อ หรือกลุ่มสาระ/ฝ่าย/งาน">
                    <button type="button" id="personnelPickerClearSearch" class="live-filter-clear-query d-none"
                            title="ล้างคำค้นหา" aria-label="ล้างคำค้นหา">
                        <i class="bi bi-x-lg" aria-hidden="true"></i>
                    </button>
                </div>
                <div id="personnelPickerResults" class="list-group picker-results"
                     style="max-height: 320px; overflow-y: auto;" aria-live="polite"></div>
                <div id="personnelPickerPagination" class="picker-pagination mt-3"
                     role="navigation" aria-label="การแบ่งหน้าผลการค้นหาบุคลากร"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">ปิด</button>
            </div>
        </div>
    </div>
</div>
