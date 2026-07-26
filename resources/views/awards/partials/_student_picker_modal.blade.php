{{--
    Modal ค้นหาและเลือกนักเรียนหลายคน (แบ่งหน้า, เรียก JSON endpoint)
    ต้องมี input hidden ชื่อ student_enrollment_ids[] และ container #selectedStudentsList ในฟอร์มหลัก
    ต้องกำหนด data-search-url บนปุ่มเปิด modal ให้ตรงกับ route('awards.students.search-students')
--}}
<div class="modal fade" id="studentPickerModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-lg">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title">ค้นหานักเรียน</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="ปิด"></button>
            </div>
            <div class="modal-body">
                <input type="text" id="studentPickerSearch" class="form-control mb-3" placeholder="ค้นหาด้วยห้อง เช่น 101 เลขประจำตัว ชื่อ หรือนามสกุล">
                <div id="studentPickerResults" class="list-group" style="max-height: 320px; overflow-y: auto;"></div>
                <div id="studentPickerPagination" class="d-flex justify-content-center gap-2 mt-3"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">ปิด</button>
            </div>
        </div>
    </div>
</div>
