@extends('layouts.app')

@section('title', $school->name_th)

@section('content')

    {{-- Header --}}
    <div class="d-flex flex-wrap align-items-start justify-content-between gap-2 mb-4">
        <div class="d-flex align-items-center gap-2">
            <a href="{{ route('settings.schools.index') }}" class="btn btn-link text-decoration-none p-0">
                <i class="bi bi-arrow-left"></i>
            </a>
            <div>
                <h1 class="h4 fw-semibold mb-0">{{ $school->name_th }}</h1>
                @if ($school->short_name)
                    <div class="small text-muted">{{ $school->short_name }}</div>
                @endif
            </div>
        </div>
        @can('schools.manage')
            <div class="d-flex gap-2 flex-wrap">
                @unless ($school->is_default)
                    <form action="{{ route('settings.schools.set-default', $school) }}" method="POST" class="d-inline">
                        @csrf
                        <button type="submit" class="btn btn-outline-primary btn-sm"
                                onclick="return confirm('กำหนดให้ {{ $school->name_th }} เป็นสถานศึกษาหลักหรือไม่?')">
                            <i class="bi bi-star me-1"></i>กำหนดเป็นหลัก
                        </button>
                    </form>
                @endunless
                <a href="{{ route('settings.schools.edit', $school) }}" class="btn btn-outline-secondary btn-sm">
                    <i class="bi bi-pencil me-1"></i>แก้ไข
                </a>
                @unless ($school->is_default)
                    <form action="{{ route('settings.schools.destroy', $school) }}" method="POST" class="d-inline"
                          onsubmit="return confirm('ต้องการลบสถานศึกษา {{ $school->name_th }} หรือไม่?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="btn btn-outline-danger btn-sm">
                            <i class="bi bi-trash me-1"></i>ลบ
                        </button>
                    </form>
                @endunless
            </div>
        @endcan
    </div>

    <div class="row g-3">
        {{-- ข้อมูลหลัก --}}
        <div class="col-lg-8">
            <div class="card shadow-sm mb-3">
                <div class="card-header py-2">
                    <h6 class="mb-0 fw-semibold">ข้อมูลทั่วไป</h6>
                </div>
                <div class="card-body">
                    <dl class="row mb-0">
                        <dt class="col-sm-4 text-muted fw-normal">รหัสสถานศึกษา</dt>
                        <dd class="col-sm-8">{{ $school->school_code ?: '—' }}</dd>

                        <dt class="col-sm-4 text-muted fw-normal">ชื่อภาษาไทย</dt>
                        <dd class="col-sm-8 fw-semibold">{{ $school->name_th }}</dd>

                        <dt class="col-sm-4 text-muted fw-normal">ชื่อภาษาอังกฤษ</dt>
                        <dd class="col-sm-8">{{ $school->name_en ?: '—' }}</dd>

                        <dt class="col-sm-4 text-muted fw-normal">ชื่อย่อ</dt>
                        <dd class="col-sm-8">{{ $school->short_name ?: '—' }}</dd>

                        <dt class="col-sm-4 text-muted fw-normal">สังกัด</dt>
                        <dd class="col-sm-8">{{ $school->affiliation ?: '—' }}</dd>
                    </dl>
                </div>
            </div>

            <div class="card shadow-sm mb-3">
                <div class="card-header py-2">
                    <h6 class="mb-0 fw-semibold">ช่องทางติดต่อ</h6>
                </div>
                <div class="card-body">
                    <dl class="row mb-0">
                        <dt class="col-sm-4 text-muted fw-normal">เบอร์โทรศัพท์</dt>
                        <dd class="col-sm-8">{{ $school->phone ?: '—' }}</dd>

                        <dt class="col-sm-4 text-muted fw-normal">อีเมล</dt>
                        <dd class="col-sm-8">
                            @if ($school->email)
                                <a href="mailto:{{ $school->email }}">{{ $school->email }}</a>
                            @else
                                —
                            @endif
                        </dd>

                        <dt class="col-sm-4 text-muted fw-normal">เว็บไซต์</dt>
                        <dd class="col-sm-8">
                            @if ($school->website)
                                <a href="{{ $school->website }}" target="_blank" rel="noopener noreferrer">
                                    {{ $school->website }}
                                    <i class="bi bi-box-arrow-up-right ms-1 small"></i>
                                </a>
                            @else
                                —
                            @endif
                        </dd>
                    </dl>
                </div>
            </div>

        </div>

        {{-- ด้านขวา --}}
        <div class="col-lg-4">
            {{-- โลโก้ --}}
            <div class="card shadow-sm mb-3 text-center">
                <div class="card-body py-4">
                    @if ($school->logo_path)
                        <img src="{{ $school->logo_url }}" alt="โลโก้ {{ $school->name_th }}"
                             class="img-fluid rounded" style="max-width:180px;max-height:180px;">
                    @else
                        <div class="rounded-circle bg-light d-inline-flex align-items-center justify-content-center"
                             style="width:80px;height:80px;">
                            <i class="bi bi-building fs-2 text-muted"></i>
                        </div>
                        <div class="mt-2 small text-muted">ไม่มีโลโก้</div>
                    @endif
                </div>
            </div>

            {{-- สถานะ --}}
            <div class="card shadow-sm mb-3">
                <div class="card-body">
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="text-muted small">สถานะ</span>
                        @if ($school->is_active)
                            <span class="badge text-bg-success">ใช้งาน</span>
                        @else
                            <span class="badge text-bg-secondary">ปิดใช้งาน</span>
                        @endif
                    </div>
                    <div class="d-flex align-items-center justify-content-between mb-2">
                        <span class="text-muted small">สถานศึกษาหลัก</span>
                        @if ($school->is_default)
                            <span class="badge text-bg-primary">
                                <i class="bi bi-star-fill me-1"></i>ใช่
                            </span>
                        @else
                            <span class="text-muted small">—</span>
                        @endif
                    </div>
                    @if ($school->is_default && $school->defaultSetBy)
                        <div class="small text-muted mt-2 border-top pt-2">
                            กำหนดโดย {{ $school->defaultSetBy->name }}<br>
                            เมื่อ {{ $school->default_set_at?->format('d/m/') . ($school->default_set_at?->year + 543) }}
                        </div>
                    @endif
                </div>
            </div>

            {{-- ข้อมูลระบบ --}}
            <div class="card shadow-sm">
                <div class="card-body">
                    <div class="small text-muted">
                        <div class="mb-1">
                            สร้างโดย: {{ $school->creator?->name ?? '—' }}
                        </div>
                        <div class="mb-1">
                            สร้างเมื่อ:
                            {{ $school->created_at?->format('d/m/') . ($school->created_at?->year + 543) }}
                        </div>
                        <div class="mb-1">
                            แก้ไขโดย: {{ $school->updater?->name ?? '—' }}
                        </div>
                        <div>
                            แก้ไขล่าสุด:
                            {{ $school->updated_at?->format('d/m/') . ($school->updated_at?->year + 543) }}
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

@endsection
