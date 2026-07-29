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
                <div class="live-filter-search-control mb-3">
                    <i class="bi bi-search" aria-hidden="true"></i>
                    <input type="search" id="studentPickerSearch" class="form-control" autocomplete="off"
                           placeholder="ค้นหาด้วยห้อง เช่น 101 เลขประจำตัว ชื่อ หรือนามสกุล">
                    <button type="button" id="studentPickerClearSearch" class="live-filter-clear-query d-none"
                            title="ล้างคำค้นหา" aria-label="ล้างคำค้นหา">
                        <i class="bi bi-x-lg" aria-hidden="true"></i>
                    </button>
                </div>
                <div id="studentPickerResults" class="list-group picker-results"
                     style="max-height: 320px; overflow-y: auto;" aria-live="polite"></div>
                <div id="studentPickerPagination" class="picker-pagination mt-3"
                     role="navigation" aria-label="การแบ่งหน้าผลการค้นหานักเรียน"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">ปิด</button>
            </div>
        </div>
    </div>
</div>
