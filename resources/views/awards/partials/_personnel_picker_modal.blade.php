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
                <input type="text" id="personnelPickerSearch" class="form-control mb-3" placeholder="ค้นหารหัส ชื่อ หรือกลุ่มสาระ/ฝ่าย/งาน">
                <div id="personnelPickerResults" class="list-group" style="max-height: 320px; overflow-y: auto;"></div>
                <div id="personnelPickerPagination" class="d-flex justify-content-center gap-2 mt-3"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">ปิด</button>
            </div>
        </div>
    </div>
</div>
