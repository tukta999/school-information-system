@extends('layouts.auth')

@section('title', 'เข้าสู่ระบบ')

@section('content')
    <div class="text-center mb-4">
        <i class="bi bi-mortarboard-fill fs-1 auth-brand"></i>
        <h1 class="h4 mt-2 mb-1 fw-semibold">ระบบสารสนเทศโรงเรียน</h1>
        <p class="text-muted small mb-0">เข้าสู่ระบบสำหรับผู้ดูแลระบบ ครู บุคลากร และผู้บริหาร</p>
    </div>

    @if ($errors->any())
        <div class="alert alert-danger py-2 small">
            <ul class="mb-0 ps-3">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('login.store') }}" novalidate>
        @csrf

        <div class="mb-3">
            <label for="email" class="form-label small fw-medium">อีเมล</label>
            <div class="input-group">
                <span class="input-group-text bg-white"><i class="bi bi-envelope"></i></span>
                <input
                    id="email"
                    type="email"
                    name="email"
                    value="{{ old('email') }}"
                    class="form-control @error('email') is-invalid @enderror"
                    required
                    autofocus
                    autocomplete="username"
                >
            </div>
            @error('email')
                <div class="text-danger small mt-1">{{ $message }}</div>
            @enderror
        </div>

        <div class="mb-3">
            <label for="password" class="form-label small fw-medium">รหัสผ่าน</label>
            <div class="input-group">
                <span class="input-group-text bg-white"><i class="bi bi-lock"></i></span>
                <input
                    id="password"
                    type="password"
                    name="password"
                    class="form-control @error('password') is-invalid @enderror"
                    required
                    autocomplete="current-password"
                >
                <button
                    type="button"
                    class="btn btn-outline-secondary"
                    data-toggle-password="password"
                    aria-label="แสดงหรือซ่อนรหัสผ่าน"
                >
                    <i class="bi bi-eye"></i>
                </button>
            </div>
            @error('password')
                <div class="text-danger small mt-1">{{ $message }}</div>
            @enderror
        </div>

        <div class="mb-4 form-check">
            <input type="checkbox" name="remember" id="remember" class="form-check-input">
            <label for="remember" class="form-check-label small">จำการเข้าสู่ระบบ</label>
        </div>

        <button type="submit" class="btn btn-primary w-100 py-2 fw-medium">
            เข้าสู่ระบบ
        </button>
    </form>
@endsection
