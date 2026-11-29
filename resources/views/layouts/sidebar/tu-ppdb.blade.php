@php
    $user = auth()->user();
    $canDashboard = $user->hasFeature('ppdb.dashboard');
    $canApplicants = $user->hasFeature('ppdb.applicants');
    $canAccepted = $user->hasFeature('ppdb.accepted');
    $canRejected = $user->hasFeature('ppdb.rejected');
    $canReenrollment = $user->hasFeature('ppdb.reenrollment');
    $canPlacement = $user->hasFeature('ppdb.class_placement');
    $canVerification = $user->hasFeature('ppdb.verification');
    $canSettings = $user->hasFeature('ppdb.settings');
    $showPpdbMenu = $canDashboard || $canApplicants || $canAccepted || $canRejected || $canReenrollment || $canPlacement || $canVerification || $canSettings;

    $canPindahanDashboard = $user->hasFeature('ppdb.pindahan_dashboard');
    $canPindahanApplicants = $user->hasFeature('ppdb.pindahan_applicants');
    $canPindahanAccepted = $user->hasFeature('ppdb.pindahan_accepted');
    $canPindahanRejected = $user->hasFeature('ppdb.pindahan_rejected');
    $canPindahanReenrollment = $user->hasFeature('ppdb.pindahan_reenrollment');
    $canPindahanPlacement = $user->hasFeature('ppdb.pindahan_class_placement');
    $canPindahanVerification = $user->hasFeature('ppdb.pindahan_verification');
    $canPindahanSettings = $user->hasFeature('ppdb.pindahan_settings');
    $showPindahanMenu = $canPindahanDashboard || $canPindahanApplicants || $canPindahanAccepted || $canPindahanRejected || $canPindahanReenrollment || $canPindahanPlacement || $canPindahanVerification || $canPindahanSettings;

    $hasPpdbAccess = $user->hasAnyAssignmentMenu(array_keys(config('assignment_menus.types.ppdb.menus', [])));
@endphp

@if(empty($sidebarEmbedded))
<div class="sidebar">
    @include('layouts.partials.tahun-ajaran')
    @include('layouts.partials.tu-mode')
@endif

@if($hasPpdbAccess)
    <div class="sidebar-title">PPDB & Pindahan</div>

    @if($showPpdbMenu)
        <button class="menu-item border-0 bg-transparent text-start" onclick="toggleMenu('menuPpdb','arrowPpdb')">
            <div class="menu-left"><i class="bi bi-mortarboard"></i><span>PPDB</span></div>
            <i class="bi bi-chevron-right dropdown-arrow" id="arrowPpdb"></i>
        </button>

        <div class="submenu {{ request()->is('tu/ppdb*') ? 'show' : '' }}" id="menuPpdb">
            @if($canDashboard)
                <a class="menu-item {{ request()->is('tu/ppdb/dashboard*') ? 'active' : '' }}" href="{{ route('tu.ppdb.dashboard') }}">
                    <div class="menu-left"><i class="bi bi-speedometer2"></i><span>Dashboard PPDB</span></div>
                </a>
            @endif
            @if($canApplicants)
                <a class="menu-item {{ request()->is('tu/ppdb/pendaftar*') ? 'active' : '' }}" href="{{ route('tu.ppdb.pendaftar.index') }}">
                    <div class="menu-left"><i class="bi bi-people"></i><span>Data Pendaftar</span></div>
                </a>
            @endif
            @if($canAccepted)
                <a class="menu-item {{ request()->is('tu/ppdb/diterima*') ? 'active' : '' }}" href="{{ route('tu.ppdb.diterima.index') }}">
                    <div class="menu-left"><i class="bi bi-check-circle"></i><span>Data Diterima</span></div>
                </a>
            @endif
            @if($canRejected)
                <a class="menu-item {{ request()->is('tu/ppdb/ditolak*') ? 'active' : '' }}" href="{{ route('tu.ppdb.ditolak.index') }}">
                    <div class="menu-left"><i class="bi bi-x-circle"></i><span>Data Ditolak</span></div>
                </a>
            @endif
            @if($canVerification)
                <a class="menu-item {{ request()->is('tu/ppdb/verifikasi*') ? 'active' : '' }}" href="{{ route('tu.ppdb.verifikasi.index') }}">
                    <div class="menu-left"><i class="bi bi-clipboard-check"></i><span>Verifikasi Pendaftar</span></div>
                </a>
            @endif
            @if($canReenrollment)
                <a class="menu-item {{ request()->is('tu/ppdb/daftar-ulang*') ? 'active' : '' }}" href="{{ route('tu.ppdb.daftar-ulang.index') }}">
                    <div class="menu-left"><i class="bi bi-arrow-repeat"></i><span>Daftar Ulang</span></div>
                </a>
            @endif
            @if($canPlacement)
                <a class="menu-item {{ request()->is('tu/ppdb/penempatan-kelas*') ? 'active' : '' }}" href="{{ route('tu.ppdb.penempatan-kelas.index') }}">
                    <div class="menu-left"><i class="bi bi-building"></i><span>Penempatan Kelas</span></div>
                </a>
            @endif
            @if($canSettings)
                <a class="menu-item {{ request()->is('tu/ppdb/pengaturan*') ? 'active' : '' }}" href="{{ route('tu.ppdb.pengaturan.index') }}">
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

        <div class="submenu {{ request()->is('tu/pindahan*') ? 'show' : '' }}" id="menuPindahan">
            @if($canPindahanDashboard)
                <a class="menu-item {{ request()->is('tu/pindahan/dashboard*') ? 'active' : '' }}" href="{{ route('tu.pindahan.dashboard') }}">
                    <div class="menu-left"><i class="bi bi-speedometer2"></i><span>Dashboard Pindahan</span></div>
                </a>
            @endif
            @if($canPindahanApplicants)
                <a class="menu-item {{ request()->is('tu/pindahan/pendaftar*') ? 'active' : '' }}" href="{{ route('tu.pindahan.pendaftar.index') }}">
                    <div class="menu-left"><i class="bi bi-people"></i><span>Data Pendaftar</span></div>
                </a>
            @endif
            @if($canPindahanAccepted)
                <a class="menu-item {{ request()->is('tu/pindahan/diterima*') ? 'active' : '' }}" href="{{ route('tu.pindahan.diterima.index') }}">
                    <div class="menu-left"><i class="bi bi-check-circle"></i><span>Data Diterima</span></div>
                </a>
            @endif
            @if($canPindahanRejected)
                <a class="menu-item {{ request()->is('tu/pindahan/ditolak*') ? 'active' : '' }}" href="{{ route('tu.pindahan.ditolak.index') }}">
                    <div class="menu-left"><i class="bi bi-x-circle"></i><span>Data Ditolak</span></div>
                </a>
            @endif
            @if($canPindahanVerification)
                <a class="menu-item {{ request()->is('tu/pindahan/verifikasi*') ? 'active' : '' }}" href="{{ route('tu.pindahan.verifikasi.index') }}">
                    <div class="menu-left"><i class="bi bi-clipboard-check"></i><span>Verifikasi Pendaftar</span></div>
                </a>
            @endif
            @if($canPindahanReenrollment)
                <a class="menu-item {{ request()->is('tu/pindahan/daftar-ulang*') ? 'active' : '' }}" href="{{ route('tu.pindahan.daftar-ulang.index') }}">
                    <div class="menu-left"><i class="bi bi-arrow-repeat"></i><span>Daftar Ulang</span></div>
                </a>
            @endif
            @if($canPindahanPlacement)
                <a class="menu-item {{ request()->is('tu/pindahan/penempatan-kelas*') ? 'active' : '' }}" href="{{ route('tu.pindahan.penempatan-kelas.index') }}">
                    <div class="menu-left"><i class="bi bi-building"></i><span>Penempatan Kelas</span></div>
                </a>
            @endif
            @if($canPindahanSettings)
                <a class="menu-item {{ request()->is('tu/pindahan/pengaturan*') ? 'active' : '' }}" href="{{ route('tu.pindahan.pengaturan.index') }}">
                    <div class="menu-left"><i class="bi bi-sliders"></i><span>Pengaturan Pindahan</span></div>
                </a>
            @endif
        </div>
    @endif
@endif

@if(empty($sidebarEmbedded))
</div>
@endif
