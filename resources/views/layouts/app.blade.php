<!DOCTYPE html>
<html lang="th" data-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'แดชบอร์ด') - ระบบสารสนเทศโรงเรียน</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Sarabun:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <script>
        (function () {
            var savedTheme = localStorage.getItem('theme');
            var t = savedTheme === 'dark' || savedTheme === 'light'
                ? savedTheme
                : (window.matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light');
            document.documentElement.setAttribute('data-theme', t);
        }());
    </script>
</head>
<body>

<div class="app-shell" id="appShell">

    {{-- Sidebar backdrop (mobile overlay) --}}
    <div class="sidebar-backdrop" id="sidebarBackdrop"></div>

    {{-- ===== Sidebar ===== --}}
    <aside class="app-sidebar" id="appSidebar">
        <div class="sidebar-header">
            @php($brandSchool = app(\App\Services\SchoolContextService::class)->getDefaultSchool())
            <div class="sidebar-brand">
                <span class="sidebar-logo-frame">
                    @if($brandSchool?->logo_url)
                        <img src="{{ $brandSchool->logo_url }}" alt="{{ $brandSchool->display_name }}"
                             class="sidebar-logo-image">
                    @else
                        <i class="bi bi-mortarboard-fill sidebar-logo-placeholder" aria-hidden="true"></i>
                    @endif
                </span>
                <span class="sidebar-brand-text"
                      title="{{ $brandSchool?->display_name ?? config('school.name', config('app.name')) }}">
                    {{ $brandSchool?->display_name ?? config('school.name', config('app.name')) }}
                </span>
            </div>
        </div>

        <div class="sidebar-nav">
            <nav class="nav flex-column gap-1">
                <a href="{{ auth()->check() && auth()->user()->can('dashboard.view') ? route('dashboard') : route('public.dashboard') }}"
                   class="nav-link {{ request()->routeIs('public.dashboard', 'dashboard') ? 'active' : '' }}"
                   data-label="แดชบอร์ด">
                    <i class="bi bi-grid-1x2-fill"></i>
                    <span class="nav-label">แดชบอร์ด</span>
                </a>

                @canany(['students.view', 'personnel.manage'])
                    <button type="button"
                            class="sidebar-section-toggle"
                            data-bs-toggle="collapse"
                            data-bs-target="#sidebarSectionPerson"
                            aria-expanded="true"
                            aria-controls="sidebarSectionPerson">
                        <span>บุคคล</span>
                        <i class="bi bi-chevron-down sidebar-chevron"></i>
                    </button>
                    <div class="collapse show sidebar-section-items" id="sidebarSectionPerson">
                        @can('students.view')
                            <a href="{{ route('students.index') }}"
                               class="nav-link {{ request()->routeIs('students.*') ? 'active' : '' }}"
                               data-label="นักเรียน">
                                <i class="bi bi-mortarboard"></i>
                                <span class="nav-label">นักเรียน</span>
                            </a>
                        @endcan
                        @can('personnel.manage')
                            <a href="{{ route('settings.personnel.index') }}"
                               class="nav-link {{ request()->routeIs('settings.personnel.*') ? 'active' : '' }}"
                               data-label="บุคลากร">
                                <i class="bi bi-person-vcard"></i>
                                <span class="nav-label">บุคลากร</span>
                            </a>
                        @endcan
                    </div>
                @endcanany

                @canany(['awards.students.view', 'awards.school.view'])
                    <button type="button"
                            class="sidebar-section-toggle"
                            data-bs-toggle="collapse"
                            data-bs-target="#sidebarSectionAwards"
                            aria-expanded="true"
                            aria-controls="sidebarSectionAwards">
                        <span>รางวัล</span>
                        <i class="bi bi-chevron-down sidebar-chevron"></i>
                    </button>
                    <div class="collapse show sidebar-section-items" id="sidebarSectionAwards">
                        @can('awards.students.view')
                            <a href="{{ route('awards.students.index') }}"
                               class="nav-link {{ request()->routeIs('awards.students.*') ? 'active' : '' }}"
                               data-label="รางวัลนักเรียน">
                                <i class="bi bi-award"></i>
                                <span class="nav-label">รางวัลนักเรียน</span>
                            </a>
                        @endcan
                        @can('awards.school.view')
                            <a href="{{ route('awards.school.index') }}"
                               class="nav-link {{ request()->routeIs('awards.school.*') ? 'active' : '' }}"
                               data-label="รางวัลสถานศึกษา">
                                <i class="bi bi-award-fill"></i>
                                <span class="nav-label">รางวัลสถานศึกษา</span>
                            </a>
                        @endcan
                    </div>
                @endcanany

                @canany(['schools.view', 'academic-years.manage', 'organizational-units.manage', 'positions.manage', 'academic-ranks.manage', 'users.view'])
                    <button type="button"
                            class="sidebar-section-toggle"
                            data-bs-toggle="collapse"
                            data-bs-target="#sidebarSectionSettings"
                            aria-expanded="true"
                            aria-controls="sidebarSectionSettings">
                        <span>การตั้งค่า</span>
                        <i class="bi bi-chevron-down sidebar-chevron"></i>
                    </button>
                    <div class="collapse show sidebar-section-items" id="sidebarSectionSettings">
                        @can('users.view')
                            <a href="{{ route('settings.users.index') }}"
                               class="nav-link {{ request()->routeIs('settings.users.*') ? 'active' : '' }}"
                               data-label="ผู้ใช้งาน">
                                <i class="bi bi-people"></i>
                                <span class="nav-label">ผู้ใช้งาน</span>
                            </a>
                        @endcan
                        @can('academic-years.manage')
                            <a href="{{ route('settings.academic-years.index') }}"
                               class="nav-link {{ request()->routeIs('settings.academic-years.*') ? 'active' : '' }}"
                               data-label="ปีการศึกษา">
                                <i class="bi bi-calendar3"></i>
                                <span class="nav-label">ปีการศึกษา</span>
                            </a>
                        @endcan
                        @can('organizational-units.manage')
                            <a href="{{ route('settings.organizational-units.index') }}"
                               class="nav-link {{ request()->routeIs('settings.organizational-units.*') ? 'active' : '' }}"
                               data-label="กลุ่มสาระ/งาน/ฝ่าย">
                                <i class="bi bi-diagram-3"></i>
                                <span class="nav-label">กลุ่มสาระ/งาน/ฝ่าย</span>
                            </a>
                        @endcan
                        @can('positions.manage')
                            <a href="{{ route('settings.positions.index') }}"
                               class="nav-link {{ request()->routeIs('settings.positions.*') ? 'active' : '' }}"
                               data-label="ข้อมูลตำแหน่ง">
                                <i class="bi bi-person-badge"></i>
                                <span class="nav-label">ข้อมูลตำแหน่ง</span>
                            </a>
                        @endcan
                        @can('academic-ranks.manage')
                            <a href="{{ route('settings.academic-ranks.index') }}"
                               class="nav-link {{ request()->routeIs('settings.academic-ranks.*') ? 'active' : '' }}"
                               data-label="วิทยฐานะข้าราชการ">
                                <i class="bi bi-mortarboard"></i>
                                <span class="nav-label">วิทยฐานะข้าราชการ</span>
                            </a>
                        @endcan
                        @can('schools.view')
                            <a href="{{ route('settings.schools.index') }}"
                               class="nav-link {{ request()->routeIs('settings.schools.*') ? 'active' : '' }}"
                               data-label="ข้อมูลสถานศึกษา">
                                <i class="bi bi-building"></i>
                                <span class="nav-label">ข้อมูลสถานศึกษา</span>
                            </a>
                        @endcan
                    </div>
                @endcanany
            </nav>
        </div>
    </aside>

    {{-- ===== Main Area ===== --}}
    <div class="app-main">

        {{-- Topbar --}}
        <header class="app-topbar">
            {{-- Mobile sidebar toggle --}}
            <button type="button" class="topbar-toggle d-lg-none"
                    data-sidebar-toggle aria-label="เปิดเมนู">
                <i class="bi bi-list fs-5"></i>
            </button>
            {{-- Desktop sidebar collapse --}}
            <button type="button" class="topbar-toggle d-none d-lg-flex align-items-center"
                    id="sidebarCollapseDesktop" aria-label="ย่อ/ขยายเมนู"
                    aria-controls="appSidebar" aria-expanded="true">
                <i class="bi bi-list fs-5"></i>
            </button>

            <div class="ms-auto d-flex align-items-center gap-2">
                {{-- Dark / Light mode toggle --}}
                <button type="button" class="topbar-icon-btn" id="themeToggleBtn"
                        aria-label="สลับโหมดสว่าง/มืด" aria-pressed="false" title="สลับโหมด">
                    <i class="bi bi-moon-fill" id="themeIcon"></i>
                </button>

                @auth
                    {{-- Profile dropdown --}}
                    <div class="dropdown">
                        <button type="button" class="profile-btn dropdown-toggle"
                                data-bs-toggle="dropdown" aria-expanded="false" aria-label="เมนูผู้ใช้">
                            <span class="avatar" aria-hidden="true">
                                {{ strtoupper(mb_substr(auth()->user()->name, 0, 1, 'UTF-8')) }}
                            </span>
                            <span class="profile-meta d-none d-sm-flex flex-column align-items-start">
                                <span class="profile-name">
                                    {{ auth()->user()->name }}
                                </span>
                                <span class="profile-email">
                                    {{ auth()->user()->email }}
                                </span>
                            </span>
                            <i class="bi bi-chevron-down caret d-none d-sm-inline"></i>
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end py-2" style="min-width:200px">
                            <li class="px-3 py-1 mb-1 border-bottom" style="border-color:var(--clr-border)!important">
                                <div class="fw-semibold small" style="color:var(--clr-text)">{{ auth()->user()->name }}</div>
                                <div class="small" style="color:var(--clr-muted)">{{ auth()->user()->email }}</div>
                            </li>
                            <li>
                                <form method="POST" action="{{ route('logout') }}" class="px-2">
                                    @csrf
                                    <button type="submit"
                                            class="dropdown-item d-flex align-items-center gap-2 rounded-2 text-danger">
                                        <i class="bi bi-box-arrow-right"></i>
                                        <span>ออกจากระบบ</span>
                                    </button>
                                </form>
                            </li>
                        </ul>
                    </div>
                @else
                    <a href="{{ route('login') }}" class="btn btn-primary d-flex align-items-center gap-2">
                        <i class="bi bi-box-arrow-in-right" aria-hidden="true"></i>
                        <span>เข้าสู่ระบบ</span>
                    </a>
                @endauth
            </div>
        </header>

        <main class="app-content">
            @yield('content')
            @stack('modals')
        </main>
    </div>
</div>

@include('partials.flash-toast')
@include('partials.confirm-modal')

@stack('scripts')
</body>
</html>
