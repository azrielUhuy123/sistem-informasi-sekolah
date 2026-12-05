@php
    $tahun = current_tahun();
@endphp

@php

    $user = auth()->user();
    $assignmentPrefix = $assignmentMode === 'wali' ? 'walikelas' : 'guru-bidang';
    $modeMenus = array_keys(config("assignment_menus.types.{$assignmentMode}.menus", []));
    $canMenu = fn (string $menu) => in_array($menu, $modeMenus, true) && $user->hasFeature($menu);
    $canAnyMenu = fn (array $menus) => collect($menus)->contains($canMenu);
    $canSchedule = $canAnyMenu($assignmentMode === 'wali'
        ? ['wali.schedule', 'wali.schedule_status']
        : ['guru.schedule', 'guru.schedule_status']);
    $canClass = $canAnyMenu([
        'wali.classes', 'guru.classes', 'guru.attendance', 'wali.attendance',
        'guru.grades', 'wali.grades', 'guru.development', 'wali.development',
        'wali.promotion',
    ]);
    $canReports = $canAnyMenu($assignmentMode === 'wali'
        ? ['wali.monthly_report', 'wali.semester_report']
        : ['guru.monthly_report', 'guru.semester_report']);
    $canDocuments = $canAnyMenu($assignmentMode === 'wali'
        ? ['wali.documents', 'wali.letters', 'wali.letter_numbers']
        : ['guru.documents', 'guru.letters', 'guru.letter_numbers']);

@endphp

@if(empty($sidebarEmbedded))
<div class="sidebar">
    @include('layouts.partials.tahun-ajaran')
@endif

<div class="sidebar-title">MAIN GURU</div>

    @if($canMenu('guru.dashboard'))
    <a
        class="menu-item
        {{ request()->routeIs('guru-bidang.dashboard') ? 'active' : '' }}"
        href="{{ route('guru-bidang.dashboard') }}"
    >

        <div class="menu-left">
            <i class="bi bi-speedometer2"></i>
            <span>Dashboard Guru Bidang</span>
        </div>

    </a>
    @endif

    @if($canMenu('wali.dashboard'))
    <a
        class="menu-item
        {{ request()->routeIs('walikelas.dashboard') ? 'active' : '' }}"
        href="{{ route('walikelas.dashboard') }}"
    >

        <div class="menu-left">
            <i class="bi bi-speedometer2"></i>
            <span>Dashboard Wali Kelas</span>
        </div>

    </a>
    @endif

    @if($canMenu($assignmentMode === 'wali' ? 'wali.elearning' : 'guru.elearning'))
    <a
        class="menu-item {{ request()->routeIs($assignmentPrefix . '.e-learning.*') ? 'active' : '' }}"
        href="{{ route($assignmentPrefix . '.e-learning.index') }}">

        <div class="menu-left">
            <i class="bi bi-mortarboard"></i>
            <span>E-Learning</span>
        </div>

    </a>
    @endif

    @if($canSchedule)
    <button class="menu-item border-0 bg-transparent text-start"
            onclick="toggleMenu('menuJadwal','arrowJadwal')">
        <div class="menu-left">
            <i class="bi bi-calendar-week"></i>
            <span>Jadwal</span>
        </div>

        <i class="bi bi-chevron-right dropdown-arrow" id="arrowJadwal"></i>
    </button>

    <div class="submenu" id="menuJadwal">

        @if($canMenu($assignmentMode === 'wali' ? 'wali.schedule' : 'guru.schedule'))
        <a class="menu-item {{ request()->routeIs($assignmentPrefix . '.jadwal-saya.*') ? 'active' : '' }}"
           href="{{ route($assignmentPrefix . '.jadwal-saya.index') }}">
            <div class="menu-left">
                <i class="bi bi-calendar3"></i>
                <span>Jadwal Saya</span>
            </div>
        </a>
        @endif

        @if($canMenu($assignmentMode === 'wali' ? 'wali.schedule_status' : 'guru.schedule_status'))
        <a class="menu-item {{ request()->routeIs($assignmentPrefix . '.status-validasi.*') ? 'active' : '' }}"
           href="{{ route($assignmentPrefix . '.status-validasi.index') }}">
            <div class="menu-left">
                <i class="bi bi-patch-check"></i>
                <span>Status Validasi Jadwal</span>
            </div>
        </a>
        @endif

    </div>
    @endif

    @if($canClass)
    <button class="menu-item border-0 bg-transparent text-start"
            onclick="toggleMenu('menuKelas','arrowKelas')">
        <div class="menu-left">
            <i class="bi bi-people"></i>
            <span>Kelas</span>
        </div>

        <i class="bi bi-chevron-right dropdown-arrow" id="arrowKelas"></i>
    </button>

    <div class="submenu" id="menuKelas">
        @if($canMenu($assignmentMode === 'wali' ? 'wali.classes' : 'guru.classes'))
            <a class="menu-item {{ request()->routeIs($assignmentPrefix . '.kelas-saya*') ? 'active' : '' }}"
            href="{{ $assignmentMode === 'wali' ? route('walikelas.kelas-saya') : route('guru-bidang.kelas-saya.index') }}">
                <div class="menu-left">
                    <i class="bi bi-person"></i>
                    <span>Kelas Saya</span>
                </div>
            </a>
        @endif
        @if($canAnyMenu(['guru.attendance', 'wali.attendance']))
        <a class="menu-item {{ request()->routeIs($assignmentPrefix . '.absensi.*') ? 'active' : '' }}"
           href="{{ route($assignmentPrefix . '.absensi.index') }}">
            <div class="menu-left">
                <i class="bi bi-send-check"></i>
                <span>Absensi Kelas</span>
            </div>
        </a>
        @endif

        @if($canMenu($assignmentMode === 'wali' ? 'wali.monthly_report' : 'guru.monthly_report'))
        <a
            class="menu-item
            {{ request()->routeIs($assignmentPrefix . '.absensi.rekap-bulanan') ? 'active' : '' }}"
            href="{{ route($assignmentPrefix . '.absensi.rekap-bulanan') }}"
        >
            <div class="menu-left">
                <i class="bi bi-calendar3"></i>
                <span>Rekap Absensi</span>
            </div>
        </a>
        @endif

        @if($canAnyMenu(['guru.grades', 'wali.grades']))
        <a class="menu-item {{ request()->routeIs($assignmentPrefix . '.nilai.*') ? 'active' : '' }}"
           href="{{ route($assignmentPrefix . '.nilai.index') }}">
            <div class="menu-left">
                <i class="bi bi-journal-check"></i>
                <span>Nilai</span>
            </div>
        </a>
        @endif

        @if($canAnyMenu(['guru.development', 'wali.development']))
        <a class="menu-item {{ request()->routeIs($assignmentPrefix . '.perkembangan.*') ? 'active' : '' }}"
           href="{{ route($assignmentPrefix . '.perkembangan.index') }}">
            <div class="menu-left">
                <i class="bi bi-graph-up-arrow"></i>
                <span>Pengembangan Siswa</span>
            </div>
        </a>
        @endif

        @if($canMenu('wali.promotion'))
            <a class="menu-item {{ request()->routeIs('walikelas.kenaikan.*') ? 'active' : '' }}"
            href="{{ route('walikelas.kenaikan.index') }}">
                <div class="menu-left">
                    <i class="bi bi-mortarboard"></i>
                    <span>Kenaikan Kelas</span>
                </div>
            </a>
        @endif

    </div>
    @endif

    

    {{-- DOKUMEN --}}
    @if($canDocuments)
    <button
        class="menu-item border-0 bg-transparent text-start"
        onclick="toggleMenu('menuDokumen','arrowDokumen')"
    >

        <div class="menu-left">
            <i class="bi bi-folder2-open"></i>
            <span>Dokumen</span>
        </div>
        <i class="bi bi-chevron-right dropdown-arrow"
        id="arrowDokumen"></i>

    </button>

    <div class="submenu show"
        id="menuDokumen">

        @if($canMenu($assignmentMode === 'wali' ? 'wali.documents' : 'guru.documents'))
        <a
            class="menu-item
            {{ request()->routeIs($assignmentPrefix . '.dokumen.*') ? 'active' : '' }}"
            href="{{ route($assignmentPrefix . '.dokumen.surat') }}"
        >

            <div class="menu-left">
                <i class="bi bi-file-earmark-text"></i>
                <span>Arsip Dokumen</span>
            </div>

        </a>
        @endif

        @if($canMenu($assignmentMode === 'wali' ? 'wali.letters' : 'guru.letters'))
            <a
                class="menu-item
                {{ request()->routeIs($assignmentPrefix . '.pengajuan-surat.*') ? 'active' : '' }}"
                href="{{ route($assignmentPrefix . '.pengajuan-surat.index') }}"
            >

                <div class="menu-left">
                    <i class="bi bi-send"></i>
                    <span>Pengajuan Surat</span>
                </div>

            </a>
        @endif

        @if($canMenu($assignmentMode === 'wali' ? 'wali.letter_numbers' : 'guru.letter_numbers'))
            <a
                class="menu-item
                {{ request()->routeIs($assignmentPrefix . '.nomor-surat.*') ? 'active' : '' }}"
                href="{{ route($assignmentPrefix . '.nomor-surat.index') }}">

                <div class="menu-left">
                    <i class="bi bi-hash"></i>
                    <span>Nomor Surat</span>
                </div>

            </a>
        @endif

    </div>
    @endif

@if(empty($sidebarEmbedded))
</div>
@endif