@extends('layouts.app')

@section('title', 'กำหนดสิทธิ์ — ' . $user->name)

@section('content')
    <div class="user-permissions-page">

        <nav aria-label="breadcrumb" class="mb-3">
            <ol class="breadcrumb">
                <li class="breadcrumb-item">
                    <a href="{{ route('settings.users.index') }}">จัดการผู้ใช้งาน</a>
                </li>
                <li class="breadcrumb-item active" aria-current="page">กำหนดสิทธิ์</li>
            </ol>
        </nav>

        <header class="mb-4">
            <h1 class="h4 fw-semibold mb-0">กำหนดสิทธิ์ผู้ใช้งาน</h1>
        </header>

        {{-- User info card --}}
        <div class="card user-info-card mb-4">
            <div class="card-body">
                <div class="d-flex align-items-center gap-3">
                    <div class="user-permissions-avatar" aria-hidden="true">
                        {{ strtoupper(mb_substr($user->name, 0, 1, 'UTF-8')) }}
                    </div>
                    <div class="min-w-0">
                        <div class="fw-semibold fs-6 text-break">{{ $user->name }}</div>
                        <div class="small text-muted text-break">{{ $user->email }}</div>
                        <div class="d-flex flex-wrap gap-1 mt-1">
                            @forelse ($user->roles as $role)
                                <span class="badge user-role-badge is-{{ $role->name }}">{{ $roleLabels[$role->name] ?? $role->name }}</span>
                            @empty
                                <span class="text-muted small">ไม่มี Role</span>
                            @endforelse
                        </div>
                    </div>
                </div>
                @if (count($rolePermissionNames) > 0)
                    <div class="alert alert-info mb-0 mt-3 py-2 small">
                        <i class="bi bi-info-circle me-1" aria-hidden="true"></i>
                        สิทธิ์ที่แสดง <strong>สีเทา</strong> มาจาก Role ของผู้ใช้ — ไม่สามารถแก้ไขจากหน้านี้ได้
                        (ต้องการเปลี่ยนต้องแก้ไขที่ Role)
                    </div>
                @endif
            </div>
        </div>

        {{-- Permission form --}}
        <form method="POST" action="{{ route('settings.users.permissions.update', $user) }}"
              id="permissionsForm">
            @csrf
            @method('PUT')

            @foreach ($permissionGroups as $groupName => $permissions)
                <div class="card perm-group-card mb-3">
                    <div class="perm-group-header">
                        <span class="perm-group-title">{{ $groupName }}</span>
                        <span class="perm-group-count">
                            @php
                                $checkedCount = collect(array_keys($permissions))
                                    ->filter(fn ($p) => in_array($p, $rolePermissionNames) || in_array($p, $directPermissionNames))
                                    ->count();
                            @endphp
                            @if ($checkedCount > 0)
                                <span class="badge bg-primary">{{ $checkedCount }}/{{ count($permissions) }}</span>
                            @else
                                <span class="badge bg-secondary text-white opacity-50">0/{{ count($permissions) }}</span>
                            @endif
                        </span>
                    </div>
                    <div class="table-responsive">
                        <table class="table perm-table mb-0">
                            <tbody>
                                @foreach ($permissions as $permName => $permLabel)
                                    @php
                                        $viaRole  = in_array($permName, $rolePermissionNames);
                                        $isDirect = in_array($permName, $directPermissionNames);
                                        $isActive = $viaRole || $isDirect;
                                        $canManage = in_array($permName, $manageablePermissionNames);
                                        $checkId  = 'perm_'.str_replace(['.', '-'], '_', $permName);
                                    @endphp
                                    <tr class="{{ $viaRole ? 'perm-row-via-role' : '' }} {{ $isActive && !$viaRole ? 'perm-row-direct' : '' }}">
                                        <td class="perm-cell-check">
                                            @if ($viaRole || ! $canManage)
                                                <input type="checkbox" class="form-check-input perm-checkbox"
                                                       id="{{ $checkId }}"
                                                       disabled {{ $isActive ? 'checked' : '' }}
                                                       aria-label="{{ $permLabel }}">
                                            @else
                                                <input type="checkbox" class="form-check-input perm-checkbox"
                                                       id="{{ $checkId }}"
                                                       name="permissions[]"
                                                       value="{{ $permName }}"
                                                       {{ $isDirect ? 'checked' : '' }}
                                                       aria-label="{{ $permLabel }}">
                                            @endif
                                        </td>
                                        <td class="perm-cell-label">
                                            <label for="{{ $checkId }}" class="perm-label {{ $viaRole ? 'perm-label-role' : '' }}">
                                                {{ $permLabel }}
                                            </label>
                                            @if ($viaRole)
                                                <span class="perm-source-badge">
                                                    <i class="bi bi-shield-fill" aria-hidden="true"></i>
                                                    จาก Role
                                                </span>
                                            @elseif ($isDirect && ! $canManage)
                                                <span class="perm-source-badge">
                                                    <i class="bi bi-lock-fill" aria-hidden="true"></i>
                                                    สงวนสิทธิ์เดิม
                                                </span>
                                            @endif
                                        </td>
                                        <td class="perm-cell-key">
                                            <code class="perm-key">{{ $permName }}</code>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endforeach

            <div class="d-flex gap-2 mb-5">
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-floppy me-1" aria-hidden="true"></i>
                    บันทึกสิทธิ์
                </button>
                <a href="{{ route('settings.users.index') }}" class="btn btn-outline-secondary">
                    ยกเลิก
                </a>
            </div>
        </form>

    </div>
@endsection
