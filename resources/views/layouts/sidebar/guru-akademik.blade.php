@php
    $tahun = current_tahun();
@endphp

@php

    $user = auth()->user();
    $assignmentPrefix = $assignmentMode === 'wali' ? 'walikelas' : 'guru-bidang';
    $modeMenus = array_keys(config("assignment_menus.types.{$assignmentMode}.menus", []));
    $canMenu = fn (string $menu) => in_array($menu, $modeMenus, true) && $user->hasFeature($menu);
    $canAnyMenu = fn (array $menus) => collect($menus)->contains($canMenu);
    $canSchedule = $canAnyMenu(['guru.schedule', 'guru.schedule_status']);
    $canClass = $canAnyMenu([
        'wali.classes', 'guru.attendance', 'wali.attendance',
        'guru.grades', 'wali.grades', 'guru.development', 'wali.development',
        'wali.promotion',
    ]);
    $canReports = $canAnyMenu(['guru.monthly_report', 'guru.semester_report']);
    $canDocuments = $canAnyMenu(['guru.documents', 'guru.letters', 'guru.letter_numbers']);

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

    @if($canMenu('guru.elearning'))
    <a
        class="menu-item
        {{ request()->routeIs('guru-bidang.e-learning.*') ? 'active' : '' }}"
        href="{{ route('guru-bidang.e-learning.index') }}">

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

        @if($canMenu('guru.schedule'))
        <a class="menu-item {{ request()->routeIs('guru-bidang.jadwal-saya.*') ? 'active' : '' }}"
           href="{{ route('guru-bidang.jadwal-saya.index') }}">
            <div class="menu-left">
                <i class="bi bi-calendar3"></i>
                <span>Jadwal Saya</span>
            </div>
        </a>
        @endif

        @if($canMenu('guru.schedule_status'))
        <a class="menu-item {{ request()->routeIs('guru-bidang.status-validasi.*') ? 'active' : '' }}"
           href="{{ route('guru-bidang.status-validasi.index') }}">
            <div class="menu-left">
                <i class="bi bi-patch-check"></i>
                <span>Status Validasi</span>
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
        @if($canMenu('wali.classes'))
            <a class="menu-item {{ request()->routeIs('walikelas.kelas-saya*') ? 'active' : '' }}"
            href="{{ route('walikelas.kelas-saya') }}">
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

    @if($canReports)
    <button class="menu-item border-0 bg-transparent text-start"
            onclick="toggleMenu('menuAbsen','arrowAbsen')">
        <div class="menu-left">
            <i class="bi bi-journal-text"></i>
            <span>Rekapitulasi Absen</span>
        </div>

        <i class="bi bi-chevron-right dropdown-arrow" id="arrowAbsen"></i>
    </button>
    <div class="submenu" id="menuAbsen">
        @if($canMenu('guru.monthly_report'))
        <a
            class="menu-item
            {{ request()->routeIs('guru-bidang.absensi.rekap-bulanan') ? 'active' : '' }}"
            href="{{ route('guru-bidang.absensi.rekap-bulanan') }}"
        >
            <div class="menu-left">
                <i class="bi bi-calendar3"></i>
                <span>Rekap Bulanan</span>
            </div>
        </a>
        @endif
        @if($canMenu('guru.semester_report'))
        <a
            class="menu-item
            {{ request()->routeIs('guru-bidang.absensi.rekap-semester') ? 'active' : '' }}"
            href="{{ route('guru-bidang.absensi.rekap-semester') }}"
        >
            <div class="menu-left">
                <i class="bi bi-calendar-range"></i>
                <span>Rekap Semester</span>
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

        @if($canMenu('guru.documents'))
        <a
            class="menu-item
            {{ request()->routeIs('guru-bidang.dokumen.*') ? 'active' : '' }}"
            href="{{ route('guru-bidang.dokumen.surat') }}"
        >

            <div class="menu-left">
                <i class="bi bi-file-earmark-text"></i>
                <span>Arsip Dokumen</span>
            </div>

        </a>
        @endif

        @if($canMenu('guru.letters'))
            <a
                class="menu-item
                {{ request()->routeIs('guru-bidang.pengajuan-surat.*') ? 'active' : '' }}"
                href="{{ route('guru-bidang.pengajuan-surat.index') }}"
            >

                <div class="menu-left">
                    <i class="bi bi-send"></i>
                    <span>Pengajuan Surat</span>
                </div>

            </a>
        @endif

        @if($canMenu('guru.letter_numbers'))
            <a
                class="menu-item
                {{ request()->routeIs('guru-bidang.nomor-surat.*') ? 'active' : '' }}"
                href="{{ route('guru-bidang.nomor-surat.index') }}">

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