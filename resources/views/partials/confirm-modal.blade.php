{{--
    Modal ยืนยันทั่วไป ใช้ร่วมกันทั้งระบบ เปิดผ่านปุ่มที่มี data-confirm-modal
    ตัวอย่าง:
    <button type="button" data-confirm-modal data-confirm-title="ยืนยันการลบ" data-confirm-message="ต้องการลบรายการนี้หรือไม่"
        data-confirm-action="{{ route('...') }}" data-confirm-method="DELETE">ลบ</button>
--}}
<div class="modal fade" id="confirmModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <form id="confirmModalForm" method="POST">
                @csrf
                <input type="hidden" id="confirmModalMethod" name="_method" value="">
                <div class="modal-header">
                    <h5 class="modal-title" id="confirmModalTitle">ยืนยันการทำรายการ</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="ปิด"></button>
                </div>
                <div class="modal-body">
                    <p id="confirmModalMessage" class="mb-0">ต้องการดำเนินการนี้หรือไม่</p>
                    <div id="confirmModalReasonWrap" class="d-none mt-3">
                        <label for="confirmModalReason" class="form-label">เหตุผล</label>
                        <textarea id="confirmModalReason" name="reason" class="form-control"
                                  rows="3" maxlength="1000"></textarea>
                    </div>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">ยกเลิก</button>
                    <button type="submit" class="btn btn-danger">ยืนยัน</button>
                </div>
            </form>
        </div>
    </div>
</div>
