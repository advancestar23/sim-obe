<!DOCTYPE html>
<html lang="id" data-bs-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? 'SIM OBE' }} - Sistem Informasi Manajemen OBE</title>
    <link rel="icon" type="image/svg+xml" href="{{ asset('favicon.svg') }}">
    <link rel="alternate icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="layout-fixed sidebar-expand-lg bg-body-tertiary">
    <div class="app-wrapper">
        <!-- Header -->
        <nav class="app-header navbar navbar-expand bg-body border-bottom">
            <div class="container-fluid">
                <!-- Left navbar links -->
                <ul class="navbar-nav">
                    <li class="nav-item">
                        <a class="nav-link" data-lte-toggle="sidebar" href="#" role="button">
                            <i class="bi bi-list fs-4"></i>
                        </a>
                    </li>
                </ul>

                <!-- Right navbar links -->
                <ul class="navbar-nav ms-auto align-items-center">
                    @auth
                        @php
                            $user = auth()->user();
                            $initial = strtoupper(substr($user->username, 0, 1));
                            $roleLabel = match($user->role) {
                                'admin' => 'Admin',
                                'dosen' => 'Dosen',
                                'mahasiswa' => 'Mahasiswa',
                                default => ucfirst($user->role),
                            };
                        @endphp
                        <li class="nav-item dropdown user-menu">
                            <a href="#" class="nav-link dropdown-toggle d-flex align-items-center gap-2" data-bs-toggle="dropdown" aria-expanded="false">
                                <div class="rounded-circle bg-primary text-white d-flex align-items-center justify-content-center shadow-sm" style="width: 34px; height: 34px; font-weight: 600; font-size: 14px;">
                                    {{ $initial }}
                                </div>
                                <div class="d-none d-md-flex flex-column text-start lh-sm">
                                    <span class="fw-semibold text-dark">{{ $user->username }}</span>
                                    <small class="text-muted">{{ $roleLabel }}</small>
                                </div>
                            </a>
                            <ul class="dropdown-menu dropdown-menu-end shadow border-0 mt-2">
                                <li class="px-3 py-2 border-bottom d-md-none">
                                    <div class="fw-semibold">{{ $user->username }}</div>
                                    <small class="text-muted">{{ $roleLabel }}</small>
                                </li>
                                <li>
                                    <form action="{{ route('logout') }}" method="POST">
                                        @csrf
                                        <button type="submit" class="dropdown-item text-danger d-flex align-items-center gap-2 py-2">
                                            <i class="bi bi-box-arrow-right"></i>
                                            <span>Logout</span>
                                        </button>
                                    </form>
                                </li>
                            </ul>
                        </li>
                    @endauth
                </ul>
            </div>
        </nav>

        <!-- Sidebar -->
        <aside class="app-sidebar bg-body-secondary shadow" data-bs-theme="dark">
            <div class="sidebar-brand border-bottom">
                <a href="{{ route('dashboard') }}" class="brand-link text-decoration-none">
                    <span class="brand-text fw-bold">SIM OBE</span>
                </a>
            </div>

            <div class="sidebar-wrapper d-flex flex-column justify-content-between">
                <nav class="mt-2">
                    <ul class="nav sidebar-menu flex-column" data-lte-toggle="treeview" role="menu" data-accordion="false">
                        <li class="nav-item">
                            <a href="{{ route('dashboard') }}" class="nav-link {{ request()->routeIs('dashboard') ? 'active' : '' }}">
                                <i class="nav-icon bi bi-speedometer2"></i>
                                <p>Dashboard</p>
                            </a>
                        </li>

                        @auth
                            @php
                                $currentUser = auth()->user();
                            @endphp

                            {{-- Menu Admin --}}
                            @if ($currentUser->isAdmin())
                                <li class="nav-header text-uppercase text-muted px-3 mt-2" style="font-size: 11px;">Menu Admin</li>
                                <li class="nav-item">
                                    <a href="{{ route('mahasiswa.index') }}" class="nav-link {{ request()->routeIs('mahasiswa.*') ? 'active' : '' }}">
                                        <i class="nav-icon bi bi-people"></i>
                                        <p>Kelola Mahasiswa</p>
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href="{{ route('dosen.index') }}" class="nav-link {{ request()->routeIs('dosen.*') ? 'active' : '' }}">
                                        <i class="nav-icon bi bi-person-badge"></i>
                                        <p>Kelola Dosen</p>
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href="{{ route('pengguna.index') }}" class="nav-link {{ request()->routeIs('pengguna.*') ? 'active' : '' }}">
                                        <i class="nav-icon bi bi-person-gear"></i>
                                        <p>Kelola Pengguna</p>
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href="{{ route('cpl.index') }}" class="nav-link {{ request()->routeIs('cpl.*') ? 'active' : '' }}">
                                        <i class="nav-icon bi bi-journal-bookmark"></i>
                                        <p>Kelola CPL</p>
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href="{{ route('cpmk.index') }}" class="nav-link {{ request()->routeIs('cpmk.*') && !request()->routeIs('cpmk.dosen') ? 'active' : '' }}">
                                        <i class="nav-icon bi bi-card-checklist"></i>
                                        <p>Kelola CPMK</p>
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href="{{ route('matakuliah.index') }}" class="nav-link {{ request()->routeIs('matakuliah.*') ? 'active' : '' }}">
                                        <i class="nav-icon bi bi-book"></i>
                                        <p>Kelola Mata Kuliah</p>
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href="{{ route('kelas.index') }}" class="nav-link {{ request()->routeIs('kelas.*') ? 'active' : '' }}">
                                        <i class="nav-icon bi bi-door-open"></i>
                                        <p>Kelola Kelas</p>
                                    </a>
                                </li>
                                <li class="nav-item">
                                    <a href="{{ route('capaian-angkatan.index') }}" class="nav-link {{ request()->routeIs('capaian-angkatan.*') ? 'active' : '' }}">
                                        <i class="nav-icon bi bi-bar-chart-line"></i>
                                        <p>Lihat Capaian Angkatan</p>
                                    </a>
                                </li>
                            @endif

                            {{-- Menu Dosen Koordinator & Pengampu --}}
                            @if ($currentUser->isDosen())
                                @php
                                    $isKoordinator = $currentUser->isDosenKoordinator();
                                    $isPengampu = $currentUser->isDosenPengampu();
                                @endphp

                                @if ($isKoordinator || $isPengampu)
                                    <li class="nav-header text-uppercase text-muted px-3 mt-2" style="font-size: 11px;">Menu Dosen</li>
                                @endif

                                @if ($isKoordinator)
                                    <li class="nav-item">
                                        <a href="{{ route('cpmk.dosen') }}" class="nav-link {{ request()->routeIs('cpmk.dosen') ? 'active' : '' }}">
                                            <i class="nav-icon bi bi-card-checklist"></i>
                                            <p>CPMK</p>
                                        </a>
                                    </li>
                                    <li class="nav-item">
                                        <a href="{{ route('subcpmk.index') }}" class="nav-link {{ request()->routeIs('subcpmk.*') ? 'active' : '' }}">
                                            <i class="nav-icon bi bi-list-check"></i>
                                            <p>Kelola Sub-CPMK</p>
                                        </a>
                                    </li>
                                @endif

                                @if ($isPengampu)
                                    <li class="nav-item">
                                        <a href="{{ route('peserta-kelas.index') }}" class="nav-link {{ request()->routeIs('peserta-kelas.*') ? 'active' : '' }}">
                                            <i class="nav-icon bi bi-person-lines-fill"></i>
                                            <p>Kelola Peserta Kelas</p>
                                        </a>
                                    </li>
                                    <li class="nav-item">
                                        <a href="{{ route('nilai.index') }}" class="nav-link {{ request()->routeIs('nilai.*') ? 'active' : '' }}">
                                            <i class="nav-icon bi bi-pencil-square"></i>
                                            <p>Input Nilai Evaluasi Mahasiswa</p>
                                        </a>
                                    </li>
                                    <li class="nav-item">
                                        <a href="{{ route('rekap-capaian-kelas.index') }}" class="nav-link {{ request()->routeIs('rekap-capaian-kelas.*') ? 'active' : '' }}">
                                            <i class="nav-icon bi bi-table"></i>
                                            <p>Rekap Capaian Kelas</p>
                                        </a>
                                    </li>
                                @endif
                                {{-- Jika bukan koordinator dan bukan pengampu, tidak ada menu fitur (KF-AUTH-13) --}}
                            @endif

                            {{-- Menu Mahasiswa (KF-PESERTA-12: KRS ditiadakan, hanya Rapor OBE) --}}
                            @if ($currentUser->isMahasiswa())
                                <li class="nav-header text-uppercase text-muted px-3 mt-2" style="font-size: 11px;">Menu Mahasiswa</li>
                                <li class="nav-item">
                                    <a href="{{ route('rapor-obe.index') }}" class="nav-link {{ request()->routeIs('rapor-obe.*') ? 'active' : '' }}">
                                        <i class="nav-icon bi bi-file-earmark-bar-graph"></i>
                                        <p>Rapor OBE</p>
                                    </a>
                                </li>
                            @endif
                        @endauth
                    </ul>
                </nav>

                {{-- Bottom logout button in sidebar --}}
                <div class="p-3 border-top mt-auto">
                    <form action="{{ route('logout') }}" method="POST">
                        @csrf
                        <button type="submit" class="btn btn-danger w-100 d-flex align-items-center justify-content-center gap-2">
                            <i class="bi bi-box-arrow-right"></i>
                            <span>Log Out</span>
                        </button>
                    </form>
                </div>
            </div>
        </aside>

        <!-- Main content -->
        <main class="app-main">
            <div class="app-content-header py-3 border-bottom mb-3">
                <div class="container-fluid">
                    <div class="row align-items-center">
                        <div class="col-12">
                            <h3 class="mb-0 fw-bold">{{ $title ?? 'Dashboard' }}</h3>
                        </div>
                    </div>
                </div>
            </div>
            <div class="app-content">
                <div class="container-fluid">
                    {{ $slot }}
                </div>
            </div>
        </main>
    </div>
    @livewireScripts
</body>
</html>
