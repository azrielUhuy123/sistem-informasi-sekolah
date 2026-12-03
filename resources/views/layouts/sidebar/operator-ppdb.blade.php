@php
    $user = auth()->user();
    $canDashboard = $user->hasFeature('operator.ppdb.dashboard');
    $canApplicants = $user->hasFeature('operator.ppdb.applicants');
    $canAccepted = $user->hasFeature('operator.ppdb.accepted');
    $canRejected = $user->hasFeature('operator.ppdb.rejected');
    $canReenrollment = $user->hasFeature('operator.ppdb.reenrollment');
    $canPlacement = $user->hasFeature('operator.ppdb.class_placement');
    $canVerification = $user->hasFeature('operator.ppdb.verification');
    $canSettings = $user->hasFeature('operator.ppdb.settings');
    $showPpdbMenu = $canDashboard || $canApplicants || $canAccepted || $canRejected || $canReenrollment || $canPlacement || $canVerification || $canSettings;

    $canPindahanDashboard = $user->hasFeature('operator.ppdb.pindahan_dashboard');
    $canPindahanApplicants = $user->hasFeature('operator.ppdb.pindahan_applicants');
    $canPindahanAccepted = $user->hasFeature('operator.ppdb.pindahan_accepted');
    $canPindahanRejected = $user->hasFeature('operator.ppdb.pindahan_rejected');
    $canPindahanReenrollment = $user->hasFeature('operator.ppdb.pindahan_reenrollment');
    $canPindahanPlacement = $user->hasFeature('operator.ppdb.pindahan_class_placement');
    $canPindahanVerification = $user->hasFeature('operator.ppdb.pindahan_verification');
    $canPindahanSettings = $user->hasFeature('operator.ppdb.pindahan_settings');
    $showPindahanMenu = $canPindahanDashboard || $canPindahanApplicants || $canPindahanAccepted || $canPindahanRejected || $canPindahanReenrollment || $canPindahanPlacement || $canPindahanVerification || $canPindahanSettings;
    $ppdbMenuActive = request()->routeIs(
        'ppdb.dashboard',
        'ppdb.pendaftar.*',
        'ppdb.diterima.*',
        'ppdb.ditolak.*',
        'ppdb.verifikasi.*',
        'ppdb.daftar-ulang.*',
        'ppdb.penempatan-kelas.*',
        'ppdb.pengaturan.*'
    );
    $pindahanMenuActive = request()->routeIs('ppdb.pindahan.*');

    $hasPpdbAccess = $user->hasAnyAssignmentMenu(array_keys(config('assignment_menus.types.ppdb.menus', [])));
@endphp

@if(empty($sidebarEmbedded))
<div class="sidebar">
    @include('layouts.partials.tahun-ajaran')
    @include('layouts.partials.assignment-mode', ['user' => $user])
@endif

@if($hasPpdbAccess)
    <div class="sidebar-title">PPDB & Pindahan</div>

    @if($showPpdbMenu)
        <button class="menu-item border-0 bg-transparent text-start" onclick="toggleMenu('menuPpdb','arrowPpdb')">
            <div class="menu-left"><i class="bi bi-mortarboard"></i><span>PPDB</span></div>
            <i class="bi bi-chevron-right dropdown-arrow" id="arrowPpdb"></i>
        </button>

        <div class="submenu {{ $ppdbMenuActive ? 'show' : '' }}" id="menuPpdb">
            @if($canDashboard)
                <a class="menu-item {{ request()->routeIs('ppdb.dashboard') ? 'active' : '' }}" href="{{ route('ppdb.dashboard') }}">
                    <div class="menu-left"><i class="bi bi-speedometer2"></i><span>Dashboard PPDB</span></div>
                </a>
            @endif
            @if($canApplicants)
                <a class="menu-item {{ request()->routeIs('ppdb.pendaftar.*') ? 'active' : '' }}" href="{{ route('ppdb.pendaftar.index') }}">
                    <div class="menu-left"><i class="bi bi-people"></i><span>Data Pendaftar</span></div>
                </a>
            @endif
            @if($canAccepted)
                <a class="menu-item {{ request()->routeIs('ppdb.diterima.*') ? 'active' : '' }}" href="{{ route('ppdb.diterima.index') }}">
                    <div class="menu-left"><i class="bi bi-check-circle"></i><span>Data Diterima</span></div>
                </a>
            @endif
            @if($canRejected)
                <a class="menu-item {{ request()->routeIs('ppdb.ditolak.*') ? 'active' : '' }}" href="{{ route('ppdb.ditolak.index') }}">
                    <div class="menu-left"><i class="bi bi-x-circle"></i><span>Data Ditolak</span></div>
                </a>
            @endif
            @if($canVerification)
                <a class="menu-item {{ request()->routeIs('ppdb.verifikasi.*') ? 'active' : '' }}" href="{{ route('ppdb.verifikasi.index') }}">
                    <div class="menu-left"><i class="bi bi-clipboard-check"></i><span>Verifikasi Pendaftar</span></div>
                </a>
            @endif
            @if($canReenrollment)
                <a class="menu-item {{ request()->routeIs('ppdb.daftar-ulang.*') ? 'active' : '' }}" href="{{ route('ppdb.daftar-ulang.index') }}">
                    <div class="menu-left"><i class="bi bi-arrow-repeat"></i><span>Daftar Ulang</span></div>
                </a>
            @endif
            @if($canPlacement)
                <a class="menu-item {{ request()->routeIs('ppdb.penempatan-kelas.*') ? 'active' : '' }}" href="{{ route('ppdb.penempatan-kelas.index') }}">
                    <div class="menu-left"><i class="bi bi-building"></i><span>Penempatan Kelas</span></div>
                </a>
            @endif
            @if($canSettings)
                <a class="menu-item {{ request()->routeIs('ppdb.pengaturan.*') ? 'active' : '' }}" href="{{ route('ppdb.pengaturan.index') }}">
                    <div class="menu-left"><i class="bi bi-sliders"></i><span>Pengaturan PPDB</span></div>
                </a>
            @endif
        </div>
    @endif

    @if($showPindahanMenu)
        <button class="menu-item border-0 bg-transparent text-start" onclick="toggleMenu('menuPindahan','arrowPindahan')">
            <div class="menu-left"><i class="bi bi-person-plus"></i><span>Siswa Pindahan</span></div>
            <i class="bi bi-chevron-right dropdown-arrow" id="arrowPindahan"></i>
        </button>

        <div class="submenu {{ $pindahanMenuActive ? 'show' : '' }}" id="menuPindahan">
            @if($canPindahanDashboard)
                <a class="menu-item {{ request()->routeIs('ppdb.pindahan.dashboard') ? 'active' : '' }}" href="{{ route('ppdb.pindahan.dashboard') }}">
                    <div class="menu-left"><i class="bi bi-speedometer2"></i><span>Dashboard Pindahan</span></div>
                </a>
            @endif
            @if($canPindahanApplicants)
                <a class="menu-item {{ request()->routeIs('ppdb.pindahan.pendaftar.*') ? 'active' : '' }}" href="{{ route('ppdb.pindahan.pendaftar.index') }}">
                    <div class="menu-left"><i class="bi bi-people"></i><span>Data Pendaftar</span></div>
                </a>
            @endif
            @if($canPindahanAccepted)
                <a class="menu-item {{ request()->routeIs('ppdb.pindahan.diterima.*') ? 'active' : '' }}" href="{{ route('ppdb.pindahan.diterima.index') }}">
                    <div class="menu-left"><i class="bi bi-check-circle"></i><span>Data Diterima</span></div>
                </a>
            @endif
            @if($canPindahanRejected)
                <a class="menu-item {{ request()->routeIs('ppdb.pindahan.ditolak.*') ? 'active' : '' }}" href="{{ route('ppdb.pindahan.ditolak.index') }}">
                    <div class="menu-left"><i class="bi bi-x-circle"></i><span>Data Ditolak</span></div>
                </a>
            @endif
            @if($canPindahanVerification)
                <a class="menu-item {{ request()->routeIs('ppdb.pindahan.verifikasi.*') ? 'active' : '' }}" href="{{ route('ppdb.pindahan.verifikasi.index') }}">
                    <div class="menu-left"><i class="bi bi-clipboard-check"></i><span>Verifikasi Pendaftar</span></div>
                </a>
            @endif
            @if($canPindahanReenrollment)
                <a class="menu-item {{ request()->routeIs('ppdb.pindahan.daftar-ulang.*') ? 'active' : '' }}" href="{{ route('ppdb.pindahan.daftar-ulang.index') }}">
                    <div class="menu-left"><i class="bi bi-arrow-repeat"></i><span>Daftar Ulang</span></div>
                </a>
            @endif
            @if($canPindahanPlacement)
                <a class="menu-item {{ request()->routeIs('ppdb.pindahan.penempatan-kelas.*') ? 'active' : '' }}" href="{{ route('ppdb.pindahan.penempatan-kelas.index') }}">
                    <div class="menu-left"><i class="bi bi-building"></i><span>Penempatan Kelas</span></div>
                </a>
            @endif
            @if($canPindahanSettings)
                <a class="menu-item {{ request()->routeIs('ppdb.pindahan.pengaturan.*') ? 'active' : '' }}" href="{{ route('ppdb.pindahan.pengaturan.index') }}">
                    <div class="menu-left"><i class="bi bi-sliders"></i><span>Pengaturan Pindahan</span></div>
                </a>
            @endif
        </div>
    @endif
@endif

@if(empty($sidebarEmbedded))
</div>
@endif
