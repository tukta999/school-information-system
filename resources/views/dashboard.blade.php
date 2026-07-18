@extends('layouts.app')

@section('title', 'แดชบอร์ด')

@section('content')
    <div class="card p-4">
        <div class="d-flex align-items-center gap-3">
            <div class="bg-primary bg-opacity-10 text-primary rounded-circle d-flex align-items-center justify-content-center" style="width: 56px; height: 56px;">
                <i class="bi bi-check-circle-fill fs-3"></i>
            </div>
            <div>
                <h1 class="h5 fw-semibold mb-1">เข้าสู่ระบบสำเร็จ</h1>
                <p class="text-muted mb-0">
                    ยินดีต้อนรับ <span class="fw-medium">{{ auth()->user()->name }}</span>
                    ({{ auth()->user()->email }})
                </p>
            </div>
        </div>

        <hr class="my-4">

        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button type="submit" class="btn btn-outline-danger d-flex align-items-center gap-2">
                <i class="bi bi-box-arrow-right"></i>
                <span>ออกจากระบบ</span>
            </button>
        </form>
    </div>
@endsection
