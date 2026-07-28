@extends('layouts.app')

@section('title', 'สร้างผู้ใช้งานใหม่')

@section('content')
    <div class="user-create-page">

        <nav aria-label="breadcrumb" class="mb-3">
            <ol class="breadcrumb">
                <li class="breadcrumb-item">
                    <a href="{{ route('settings.users.index') }}">จัดการผู้ใช้งาน</a>
                </li>
                <li class="breadcrumb-item active" aria-current="page">สร้างผู้ใช้งานใหม่</li>
            </ol>
        </nav>

        <header class="mb-4">
            <h1 class="h4 fw-semibold mb-0">สร้างผู้ใช้งานใหม่</h1>
        </header>

        <div class="card user-create-card">
            <div class="card-body">
                <form method="POST" action="{{ route('settings.users.store') }}" autocomplete="off">
                    @csrf

                    <div class="mb-3">
                        <label for="name" class="form-label fw-semibold">
                            ชื่อผู้ใช้ <span class="text-danger">*</span>
                        </label>
                        <input type="text" id="name" name="name"
                               class="form-control @error('name') is-invalid @enderror"
                               value="{{ old('name') }}"
                               maxlength="255" required autofocus
                               placeholder="ชื่อ-นามสกุล">
                        @error('name')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label for="email" class="form-label fw-semibold">
                            อีเมล <span class="text-danger">*</span>
                        </label>
                        <input type="email" id="email" name="email"
                               class="form-control @error('email') is-invalid @enderror"
                               value="{{ old('email') }}"
                               maxlength="255" required
                               placeholder="example@school.ac.th">
                        @error('email')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-3">
                        <label for="password" class="form-label fw-semibold">
                            รหัสผ่าน <span class="text-danger">*</span>
                        </label>
                        <div class="user-password-control">
                            <input type="password" id="password" name="password"
                                   class="form-control @error('password') is-invalid @enderror"
                                   minlength="8" required
                                   autocomplete="new-password">
                            <button type="button" class="user-password-toggle"
                                    data-target="password"
                                    aria-label="แสดง/ซ่อนรหัสผ่าน">
                                <i class="bi bi-eye"></i>
                            </button>
                        </div>
                        @error('password')
                            <div class="invalid-feedback d-block">{{ $message }}</div>
                        @enderror
                        <div class="form-text">อย่างน้อย 8 ตัวอักษร</div>
                    </div>

                    <div class="mb-4">
                        <label for="password_confirmation" class="form-label fw-semibold">
                            ยืนยันรหัสผ่าน <span class="text-danger">*</span>
                        </label>
                        <div class="user-password-control">
                            <input type="password" id="password_confirmation"
                                   name="password_confirmation"
                                   class="form-control @error('password_confirmation') is-invalid @enderror"
                                   minlength="8" required
                                   autocomplete="new-password">
                            <button type="button" class="user-password-toggle"
                                    data-target="password_confirmation"
                                    aria-label="แสดง/ซ่อนรหัสผ่าน">
                                <i class="bi bi-eye"></i>
                            </button>
                        </div>
                        @error('password_confirmation')
                            <div class="invalid-feedback d-block">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="mb-4">
                        <label for="role" class="form-label fw-semibold">
                            ระดับสิทธิ์ <span class="text-danger">*</span>
                        </label>
                        <select id="role" name="role"
                                class="form-select @error('role') is-invalid @enderror" required>
                            @foreach ($roles as $role)
                                <option value="{{ $role->name }}" @selected(old('role', 'general_user') === $role->name)>
                                    {{ $roleLabels[$role->name] ?? $role->name }}
                                </option>
                            @endforeach
                        </select>
                        @error('role')
                            <div class="invalid-feedback">{{ $message }}</div>
                        @enderror
                    </div>

                    <div class="d-flex gap-2">
                        <button type="submit" class="btn btn-primary">
                            <i class="bi bi-person-plus me-1" aria-hidden="true"></i>
                            สร้างบัญชีผู้ใช้
                        </button>
                        <a href="{{ route('settings.users.index') }}" class="btn btn-outline-secondary">
                            ยกเลิก
                        </a>
                    </div>
                </form>
            </div>
        </div>

    </div>
@endsection

@push('scripts')
<script>
document.querySelectorAll('.user-password-toggle').forEach(btn => {
    btn.addEventListener('click', () => {
        const input = document.getElementById(btn.dataset.target);
        const icon  = btn.querySelector('i');
        if (input.type === 'password') {
            input.type = 'text';
            icon.className = 'bi bi-eye-slash';
        } else {
            input.type = 'password';
            icon.className = 'bi bi-eye';
        }
    });
});
</script>
@endpush
