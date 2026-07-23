@extends('layouts.app')

@section('title', 'ตรวจสอบข้อมูลก่อนนำเข้า')

@section('content')
    @php
        $summary = $preview['summary'];
        $hasBlockingIssues = $summary['invalid'] > 0 || $summary['valid'] < 1;
        $actionLabels = [
            'create' => ['เพิ่มใหม่', 'text-bg-success'],
            'update' => ['อัปเดต', 'text-bg-warning'],
            'unchanged' => ['ไม่เปลี่ยนแปลง', 'text-bg-secondary'],
            'invalid' => ['ข้อมูลไม่ถูกต้อง', 'text-bg-danger'],
        ];
    @endphp

    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4">
        <div>
            <h1 class="h4 fw-semibold mb-1">ตรวจสอบข้อมูลก่อนนำเข้า</h1>
            <div class="small text-muted">{{ $preview['original_filename'] }}</div>
        </div>
        <button type="button" class="btn btn-outline-secondary"
                data-confirm-modal
                data-confirm-title="ยกเลิกการนำเข้า"
                data-confirm-message="ยืนยันการยกเลิกข้อมูลตัวอย่างชุดนี้หรือไม่"
                data-confirm-action="{{ route('settings.organizational-units.import.cancel', $token) }}"
                data-confirm-method="DELETE">
            <i class="bi bi-x-lg" aria-hidden="true"></i>
            <span>ยกเลิก</span>
        </button>
    </div>

    <div class="card p-3 mb-3">
        <div class="row g-3 text-center">
            <div class="col-6 col-md">
                <div class="small text-muted">ทั้งหมด</div>
                <div class="h5 mb-0">{{ number_format($summary['total']) }}</div>
            </div>
            <div class="col-6 col-md">
                <div class="small text-muted">เพิ่มใหม่</div>
                <div class="h5 mb-0 text-success">{{ number_format($summary['create']) }}</div>
            </div>
            <div class="col-6 col-md">
                <div class="small text-muted">อัปเดต</div>
                <div class="h5 mb-0 text-warning">{{ number_format($summary['update']) }}</div>
            </div>
            <div class="col-6 col-md">
                <div class="small text-muted">ไม่เปลี่ยนแปลง</div>
                <div class="h5 mb-0 text-muted">{{ number_format($summary['unchanged']) }}</div>
            </div>
            <div class="col-12 col-md">
                <div class="small text-muted">ไม่ถูกต้อง</div>
                <div class="h5 mb-0 {{ $summary['invalid'] > 0 ? 'text-danger' : 'text-success' }}">
                    {{ number_format($summary['invalid']) }}
                </div>
            </div>
        </div>
    </div>

    @if ($hasBlockingIssues)
        <div class="alert alert-danger" role="alert">
            พบข้อมูลที่ไม่ถูกต้อง กรุณาแก้ไขไฟล์แล้วอัปโหลดใหม่ก่อนยืนยันการนำเข้า
        </div>
    @endif

    <div class="card overflow-hidden mb-3">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th class="text-center" style="width:5rem">แถว</th>
                        <th style="width:9rem">ผลตรวจ</th>
                        <th style="width:9rem">รหัส</th>
                        <th style="width:8rem">ประเภท</th>
                        <th>ชื่อกลุ่มสาระ/งาน/ฝ่าย</th>
                        <th class="text-center" style="width:6rem">ลำดับ</th>
                        <th class="text-center" style="width:8rem">สถานะ</th>
                        <th style="min-width:15rem">ข้อผิดพลาด</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($preview['rows'] as $row)
                        @php([$actionLabel, $actionClass] = $actionLabels[$row['action']])
                        <tr class="{{ $row['errors'] !== [] ? 'table-danger' : '' }}">
                            <td class="text-center">{{ number_format($row['row_number']) }}</td>
                            <td><span class="badge {{ $actionClass }}">{{ $actionLabel }}</span></td>
                            <td><span class="font-monospace fw-semibold">{{ $row['code'] ?: '-' }}</span></td>
                            <td>{{ $row['type_label'] ?: '-' }}</td>
                            <td>{{ $row['name_th'] ?: '-' }}</td>
                            <td class="text-center">{{ $row['sort_order'] === null ? '-' : number_format($row['sort_order']) }}</td>
                            <td class="text-center">{{ $row['status_label'] }}</td>
                            <td>
                                @if ($row['errors'] !== [])
                                    <span class="text-danger">{{ implode(', ', $row['errors']) }}</span>
                                @else
                                    <span class="text-muted">-</span>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <div class="d-flex flex-wrap gap-2">
        <form method="POST" action="{{ route('settings.organizational-units.import.confirm', $token) }}">
            @csrf
            <button type="submit" class="btn btn-primary" @disabled($hasBlockingIssues)>
                <i class="bi bi-check-lg" aria-hidden="true"></i>
                <span>ยืนยันการนำเข้า</span>
            </button>
        </form>
        @if ($hasBlockingIssues)
            <a href="{{ route('settings.organizational-units.import.create') }}" class="btn btn-outline-primary">
                <i class="bi bi-arrow-repeat" aria-hidden="true"></i>
                <span>อัปโหลดไฟล์ใหม่</span>
            </a>
        @endif
    </div>
@endsection
