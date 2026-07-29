@extends('layouts.app')

@section('title', 'จัดการผู้ใช้งาน')

@section('content')
    <div class="users-index-page" data-live-filter data-live-filter-results="userResults">
        <header class="users-index-header mb-4">
            <div class="min-w-0">
                <h1 class="h4 fw-semibold mb-1">จัดการผู้ใช้งาน</h1>
                <div class="text-muted small">กำหนดสิทธิ์การเข้าถึงระบบสำหรับผู้ใช้แต่ละคน</div>
            </div>
            @can('users.create')
                <a href="{{ route('settings.users.create') }}" class="btn btn-primary flex-shrink-0">
                    <i class="bi bi-person-plus" aria-hidden="true"></i>
                    <span>สร้างผู้ใช้งาน</span>
                </a>
            @endcan
        </header>

        <form method="GET" action="{{ route('settings.users.index') }}"
              class="users-filter-bar live-filter-bar mb-3" role="search" data-live-filter-form>
            <div class="users-filter-search">
                <label for="users-search" class="form-label">ค้นหา</label>
                <div class="users-search-control">
                    <i class="bi bi-search" aria-hidden="true"></i>
                    <input type="search" id="users-search" name="q" value="{{ $search }}"
                           class="form-control" autocomplete="off" maxlength="100"
                           placeholder="ชื่อหรืออีเมล"
                           data-live-filter-query data-live-filter-primary-query>
                    <button type="button"
                            class="users-search-clear live-filter-clear-query {{ $search === '' ? 'd-none' : '' }}"
                            data-live-filter-clear-query title="ล้างคำค้นหา" aria-label="ล้างคำค้นหา">
                        <i class="bi bi-x-lg" aria-hidden="true"></i>
                    </button>
                </div>
            </div>
            <div class="users-filter-actions">
                <noscript>
                    <button type="submit" class="btn btn-primary">ค้นหา</button>
                </noscript>
            </div>
            <div class="live-filter-feedback w-100">
                <span data-live-filter-status role="status" aria-live="polite" aria-atomic="true">
                    {{ $users->total() > 0 ? 'พบ '.number_format($users->total()).' รายการ' : 'ไม่พบรายการที่ตรงกับตัวกรอง' }}
                </span>
            </div>
        </form>

        <section id="userResults" class="users-table-shell" data-live-filter-results
                 data-result-count="{{ $users->total() }}" aria-live="polite">
            <div class="table-responsive">
                <table class="table users-table align-middle mb-0">
                    <thead>
                        <tr>
                            <th>ผู้ใช้งาน</th>
                            <th>ระดับสิทธิ์</th>
                            <th class="text-end">จัดการสิทธิ์</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($users as $user)
                            @php
                                $isSuperAdmin = $user->hasRole('super_admin');
                                $isGeneralUser = $user->hasRole('general_user');
                            @endphp
                            <tr>
                                <td data-label="ผู้ใช้งาน">
                                    <div class="user-identity">
                                        <div class="user-list-avatar">
                                            {{ strtoupper(mb_substr($user->name, 0, 1, 'UTF-8')) }}
                                        </div>
                                        <div class="min-w-0">
                                            <div class="fw-semibold text-break">{{ $user->name }}</div>
                                            <div class="small text-muted text-break">{{ $user->email }}</div>
                                        </div>
                                    </div>
                                </td>
                                <td data-label="ระดับสิทธิ์">
                                    <div class="d-flex flex-wrap gap-1">
                                        @forelse ($user->roles as $role)
                                            <span class="badge user-role-badge is-{{ $role->name }}">{{ $roleLabels[$role->name] ?? $role->name }}</span>
                                        @empty
                                            <span class="text-muted small">ไม่มี Role</span>
                                        @endforelse
                                    </div>
                                </td>
                                <td class="text-end" data-label="จัดการสิทธิ์">
                                    @if ($isSuperAdmin)
                                        <span class="text-muted small">
                                            <i class="bi bi-shield-fill-check me-1" aria-hidden="true"></i>
                                            สิทธิ์ทุกอย่าง
                                        </span>
                                    @elseif ($isGeneralUser)
                                        <span class="text-muted small">
                                            <i class="bi bi-lock-fill me-1" aria-hidden="true"></i>
                                            สิทธิ์อ่านอย่างเดียว
                                        </span>
                                    @else
                                        @can('users.update')
                                            <a href="{{ route('settings.users.permissions.edit', $user) }}"
                                               class="btn btn-sm btn-outline-primary"
                                               title="กำหนดสิทธิ์"
                                               aria-label="กำหนดสิทธิ์ {{ $user->name }}">
                                                <i class="bi bi-shield-lock me-1" aria-hidden="true"></i>
                                                กำหนดสิทธิ์
                                            </a>
                                        @endcan
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3">
                                    <div class="users-empty-state">
                                        <i class="bi bi-people" aria-hidden="true"></i>
                                        <div class="fw-semibold">ไม่พบผู้ใช้งาน</div>
                                        <div class="small text-muted">ลองเปลี่ยนคำค้นหา</div>
                                    </div>
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($users->hasPages())
                <div class="users-pagination">
                    {{ $users->links() }}
                </div>
            @endif
        </section>
    </div>
@endsection
