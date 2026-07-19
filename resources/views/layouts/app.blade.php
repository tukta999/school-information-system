<!DOCTYPE html>
<html lang="th">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'แดชบอร์ด') - ระบบสารสนเทศโรงเรียน</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Prompt:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">

    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body>
    <div class="app-shell">
        <aside class="app-sidebar p-3">
            <div class="d-flex align-items-center gap-2 mb-4 px-2">
                <i class="bi bi-mortarboard-fill fs-4 text-primary"></i>
                <span class="fw-semibold text-white">ระบบสารสนเทศโรงเรียน</span>
            </div>
            <nav class="nav flex-column gap-1">
                <a href="{{ route('dashboard') }}" class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }} d-flex align-items-center gap-2 px-3 py-2">
                    <i class="bi bi-grid-1x2-fill"></i>
                    <span>แดชบอร์ด</span>
                </a>
                @can('students.view')
                    <a href="{{ route('students.index') }}" class="nav-link {{ request()->routeIs('students.*') ? 'active' : '' }} d-flex align-items-center gap-2 px-3 py-2">
                        <i class="bi bi-mortarboard"></i>
                        <span>นักเรียน</span>
                    </a>
                @endcan
                @canany(['awards.students.view', 'awards.school.view'])
                    <div class="px-3 pt-3 pb-1 text-uppercase small text-white-50">รางวัล</div>
                    @can('awards.students.view')
                        <a href="{{ route('awards.students.index') }}" class="nav-link {{ request()->routeIs('awards.students.*') ? 'active' : '' }} d-flex align-items-center gap-2 px-3 py-2">
                            <i class="bi bi-award"></i>
                            <span>รางวัลนักเรียน</span>
                        </a>
                    @endcan
                    @can('awards.school.view')
                        <a href="{{ route('awards.school.index') }}" class="nav-link {{ request()->routeIs('awards.school.*') ? 'active' : '' }} d-flex align-items-center gap-2 px-3 py-2">
                            <i class="bi bi-award"></i>
                            <span>รางวัลสถานศึกษา</span>
                        </a>
                    @endcan
                @endcanany
            </nav>
        </aside>

        <div class="app-main">
            <header class="app-topbar d-flex align-items-center justify-content-between px-3 py-2">
                <button type="button" class="btn btn-light d-lg-none" data-sidebar-toggle aria-label="เปิดเมนู">
                    <i class="bi bi-list fs-5"></i>
                </button>

                <div class="ms-auto d-flex align-items-center gap-3">
                    <div class="text-end d-none d-sm-block">
                        <div class="fw-semibold small">{{ auth()->user()->name }}</div>
                        <div class="text-muted small">{{ auth()->user()->email }}</div>
                    </div>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button type="submit" class="btn btn-outline-danger btn-sm d-flex align-items-center gap-1">
                            <i class="bi bi-box-arrow-right"></i>
                            <span>ออกจากระบบ</span>
                        </button>
                    </form>
                </div>
            </header>

            <main class="app-content">
                @yield('content')
            </main>
        </div>
    </div>

    @include('partials.flash-toast')
    @include('partials.confirm-modal')
</body>
</html>
