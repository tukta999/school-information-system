@extends('layouts.app')

@section('title', 'รางวัลนักเรียน')

@section('content')
    <div class="d-flex flex-wrap align-items-center justify-content-between gap-2 mb-4">
        <h1 class="h4 fw-semibold mb-0">รางวัลนักเรียน</h1>
        @can('awards.students.manage-own')
            <a href="{{ route('awards.students.create') }}" class="btn btn-primary d-flex align-items-center gap-2">
                <i class="bi bi-plus-lg"></i>
                <span>เพิ่มรางวัลนักเรียน</span>
            </a>
        @endcan
    </div>

    <div class="card p-3 mb-3">
        <form method="GET" action="{{ route('awards.students.index') }}" class="row g-2 align-items-end">
            <div class="col-12 col-md-2">
                <label class="form-label small text-muted">ปีการศึกษา</label>
                <select name="academic_year_id" class="form-select" onchange="this.form.submit()">
                    @foreach ($academicYears as $year)
                        <option value="{{ $year->id }}" @selected(optional($selectedYear)->id === $year->id)>
                            พ.ศ. {{ $year->year_be }} @if ($year->isClosed()) (ปิดแล้ว) @endif
                        </option>
                    @endforeach
                </select>
            </div>
            <div class="col-12 col-md-3">
                <label class="form-label small text-muted">ค้นหา</label>
                <input type="text" name="q" value="{{ $filters['q'] ?? '' }}" class="form-control" placeholder="ชื่อรางวัล การแข่งขัน นักเรียน หรือครู">
            </div>
            <div class="col-12 col-md-2">
                <label class="form-label small text-muted">ระดับรางวัล</label>
                <select name="award_level" class="form-select">
                    <option value="">ทั้งหมด</option>
                    @foreach (\App\Models\Award::ALLOWED_AWARD_LEVELS as $level)
                        <option value="{{ $level }}" @selected(($filters['award_level'] ?? '') === $level)>{{ \App\Models\Award::LEVEL_LABELS[$level] }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label small text-muted">จากวันที่</label>
                <input type="date" name="date_from" value="{{ $filters['date_from'] ?? '' }}" class="form-control">
            </div>
            <div class="col-6 col-md-2">
                <label class="form-label small text-muted">ถึงวันที่</label>
                <input type="date" name="date_to" value="{{ $filters['date_to'] ?? '' }}" class="form-control">
            </div>
            <div class="col-12">
                <button type="submit" class="btn btn-primary"><i class="bi bi-search"></i> ค้นหา</button>
                <a href="{{ route('awards.students.index', ['academic_year_id' => optional($selectedYear)->id]) }}" class="btn btn-outline-secondary">ล้างตัวกรอง</a>
            </div>
        </form>
    </div>

    <div class="card">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>ชื่อรางวัล</th>
                        <th>ระดับ</th>
                        <th>นักเรียน</th>
                        <th>วันที่ได้รับรางวัล</th>
                        <th class="text-end">การจัดการ</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($awards as $award)
                        <tr>
                            <td>{{ $award->title }}</td>
                            <td><span class="badge text-bg-light border">{{ $award->award_level_label }}</span></td>
                            <td>{{ $award->studentRecipients->pluck('first_name')->implode(', ') }}</td>
                            <td>{{ $award->award_date ? $award->award_date->format('d/m/').($award->award_date->year + 543) : '' }}</td>
                            <td class="text-end">
                                <a href="{{ route('awards.students.show', $award) }}" class="btn btn-sm btn-outline-primary">
                                    <i class="bi bi-eye"></i> ดูข้อมูล
                                </a>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="text-center text-muted py-4">ไม่พบข้อมูลรางวัลนักเรียน</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="p-3">
            {{ $awards->links() }}
        </div>
    </div>
@endsection
