@extends('layouts.app')

@section('title', 'วิทยฐานะข้าราชการ')

@section('content')
    <div data-live-filter data-live-filter-results="academicRankResults">
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4">
        <h1 class="h4 fw-semibold mb-0">วิทยฐานะข้าราชการ</h1>
        <a href="{{ route('settings.academic-ranks.create') }}" class="btn btn-primary">
            <i class="bi bi-plus-lg" aria-hidden="true"></i>
            <span>เพิ่มวิทยฐานะ</span>
        </a>
    </div>

    <form method="GET" action="{{ route('settings.academic-ranks.index') }}" class="live-filter-bar mb-3"
          role="search" data-live-filter-form>
        <div class="row g-2 align-items-end">
            <div class="col-12 col-lg-7">
                <label for="academic-rank-search" class="form-label">ค้นหา</label>
                <div class="live-filter-search-control">
                    <i class="bi bi-search" aria-hidden="true"></i>
                    <input type="search" id="academic-rank-search" name="q" value="{{ $search }}"
                           class="form-control" placeholder="ค้นหาจากรหัสหรือชื่อวิทยฐานะ" autocomplete="off"
                           data-live-filter-query data-live-filter-primary-query>
                    <button type="button" class="live-filter-clear-query {{ $search === '' ? 'd-none' : '' }}"
                            data-live-filter-clear-query title="ล้างคำค้นหา" aria-label="ล้างคำค้นหา">
                        <i class="bi bi-x-lg" aria-hidden="true"></i>
                    </button>
                </div>
            </div>
            <div class="col-6 col-lg-3">
                <label for="academic-rank-status-filter" class="form-label">สถานะ</label>
                <select id="academic-rank-status-filter" name="status" class="form-select" data-live-filter-control>
                    <option value="">ทั้งหมด</option>
                    <option value="active" @selected($status === 'active')>เปิดใช้งาน</option>
                    <option value="inactive" @selected($status === 'inactive')>ปิดใช้งาน</option>
                </select>
            </div>
            <div class="col-6 col-lg-2 live-filter-actions">
                <button type="button"
                        class="btn btn-outline-secondary {{ $search === '' && $status === '' ? 'd-none' : '' }}"
                        data-live-filter-clear>
                    <i class="bi bi-arrow-counterclockwise" aria-hidden="true"></i>
                    <span>ล้างตัวกรอง</span>
                </button>
                <noscript>
                    <button type="submit" class="btn btn-primary">ค้นหา</button>
                </noscript>
            </div>
        </div>
        <div class="live-filter-feedback">
            <span data-live-filter-status role="status" aria-live="polite" aria-atomic="true">
                {{ $academicRanks->total() > 0 ? 'พบ '.number_format($academicRanks->total()).' รายการ' : 'ไม่พบรายการที่ตรงกับตัวกรอง' }}
            </span>
        </div>
    </form>

    <section id="academicRankResults" class="card overflow-hidden" data-live-filter-results
             data-result-count="{{ $academicRanks->total() }}" aria-live="polite">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th style="width:10rem">รหัส</th>
                        <th>ชื่อวิทยฐานะ</th>
                        <th class="text-center" style="width:8rem">ลำดับระดับ</th>
                        <th class="text-center" style="width:9rem">รายการอ้างอิง</th>
                        <th class="text-center" style="width:8rem">สถานะ</th>
                        <th class="text-end" style="width:7rem">จัดการ</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($academicRanks as $academicRank)
                        <tr>
                            <td><span class="font-monospace fw-semibold">{{ $academicRank->code }}</span></td>
                            <td class="fw-semibold">{{ $academicRank->name_th }}</td>
                            <td class="text-center">{{ number_format($academicRank->rank_order) }}</td>
                            <td class="text-center">
                                <span class="badge rounded-pill {{ $academicRank->reference_count > 0 ? 'text-bg-info' : 'text-bg-light' }}">
                                    {{ number_format($academicRank->reference_count) }}
                                </span>
                            </td>
                            <td class="text-center">
                                @if ($academicRank->is_active)
                                    <span class="badge text-bg-success">เปิดใช้งาน</span>
                                @else
                                    <span class="badge text-bg-secondary">ปิดใช้งาน</span>
                                @endif
                            </td>
                            <td class="text-end text-nowrap">
                                <a href="{{ route('settings.academic-ranks.edit', $academicRank) }}"
                                   class="btn btn-sm btn-outline-primary" title="แก้ไข"
                                   aria-label="แก้ไข {{ $academicRank->name_th }}">
                                    <i class="bi bi-pencil-square" aria-hidden="true"></i>
                                </a>
                                <button type="button"
                                        class="btn btn-sm {{ $academicRank->is_active ? 'btn-outline-secondary' : 'btn-outline-success' }}"
                                        title="{{ $academicRank->is_active ? 'ปิดใช้งาน' : 'เปิดใช้งาน' }}"
                                        aria-label="{{ $academicRank->is_active ? 'ปิดใช้งาน' : 'เปิดใช้งาน' }} {{ $academicRank->name_th }}"
                                        data-confirm-modal
                                        data-confirm-title="{{ $academicRank->is_active ? 'ปิดใช้งานวิทยฐานะ' : 'เปิดใช้งานวิทยฐานะ' }}"
                                        data-confirm-message="ยืนยันการ{{ $academicRank->is_active ? 'ปิดใช้งาน' : 'เปิดใช้งาน' }} {{ $academicRank->name_th }} หรือไม่"
                                        data-confirm-action="{{ route('settings.academic-ranks.toggle-active', $academicRank) }}"
                                        data-confirm-method="PATCH">
                                    <i class="bi {{ $academicRank->is_active ? 'bi-toggle-on' : 'bi-toggle-off' }}" aria-hidden="true"></i>
                                </button>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center text-muted py-5">
                                <i class="bi bi-inbox fs-2 d-block mb-2 opacity-50" aria-hidden="true"></i>
                                ไม่พบข้อมูลวิทยฐานะ
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($academicRanks->hasPages())
            <div class="px-3 py-2">{{ $academicRanks->links() }}</div>
        @endif
    </section>
    </div>
@endsection
