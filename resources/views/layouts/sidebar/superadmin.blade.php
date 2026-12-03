@php
    $tahun = current_tahun();
@endphp

<div class="sidebar">

    @include('layouts.partials.tahun-ajaran')

    <div class="sidebar-title">
        KEPALA SEKOLAH
    </div>

    {{-- DASHBOARD --}}
    <a
        class="menu-item {{ request()->routeIs('kepsek.dashboard') ? 'active' : '' }}"
        href="{{ route('kepsek.dashboard') }}"
    >
        <div class="menu-left">
            <i class="bi bi-speedometer2"></i>
            <span>Dashboard</span>
        </div>
    </a>    

    {{-- Master Data --}}
    <button
        class="menu-item border-0 bg-transparent text-start"
        onclick="toggleMenu('menuAkademik','arrowAkademik')"
    >
        <div class="menu-left">
            <i class="bi bi-journal-text"></i>
            <span>Master Data</span>
        </div>
        <i
            class="bi bi-chevron-right dropdown-arrow"
            id="arrowAkademik"
        ></i>
    </button>

    <div
        class="submenu"
        id="menuAkademik"
    >
        <a
            class="menu-item {{ request()->routeIs('kepsek.mapel.*') ? 'active' : '' }}"
            href="{{ route('kepsek.mapel.index') }}"
        >
            <div class="menu-left">
                <i class="bi bi-book"></i>
                <span>Mata Pelajaran</span>
            </div>
        </a>
        <a
            class="menu-item {{ request()->routeIs('kepsek.guru.*') ? 'active' : '' }}"
            href="{{ route('kepsek.guru.index') }}"
        >
            <div class="menu-left">
                <i class="bi bi-people"></i>
                <span>Guru & Wali Kelas</span>
            </div>
        </a>
        <a
            class="menu-item {{ request()->routeIs('kepsek.siswa.*') ? 'active' : '' }}"
            href="{{ route('kepsek.siswa.index') }}"
        >
            <div class="menu-left">
                <i class="bi bi-mortarboard"></i>
                <span>Siswa</span>
            </div>
        </a>
        <a
            class="menu-item {{ request()->routeIs('kepsek.jadwal-final.*') ? 'active' : '' }}"
            href="{{ route('kepsek.jadwal-final.index') }}"
        >
            <div class="menu-left">
                <i class="bi bi-calendar2-check"></i>
                <span>Jadwal Kelas</span>
            </div>
        </a>
        <a
            class="menu-item
            {{
                request()->routeIs('kepsek.jadwal-final-ekskul.*')
                    ? 'active'
                    : ''
            }}"
            href="{{ route('kepsek.jadwal-final-ekskul.index') }}"
        >
            <div class="menu-left">
                <i class="bi bi-calendar4-week"></i>
                <span>
                    Jadwal Ekskul
                </span>
            </div>
        </a>
    </div>
    

    {{-- MONITORING AKADEMIK --}}
    <button
        class="menu-item border-0 bg-transparent text-start"
        onclick="toggleMenu('menuMonitoring','arrowMonitoring')"
    >

        <div class="menu-left">
            <i class="bi bi-bar-chart-line"></i>
            <span>Monitoring</span>
        </div>

        <i
            class="bi bi-chevron-right dropdown-arrow"
            id="arrowMonitoring"
        ></i>

    </button>

    <div
        class="submenu"
        id="menuMonitoring"
    >

        <a
            class="menu-item {{ request()->routeIs('kepsek.monitoring-jadwal.*') ? 'active' : '' }}"
            href="{{ route('kepsek.monitoring-jadwal.index') }}"
        >

            <div class="menu-left">
                <i class="bi bi-calendar-week"></i>
                <span>Monitoring Jadwal</span>
            </div>

        </a>        

        <a
            class="menu-item {{ request()->routeIs('kepsek.monitoring-kenaikan.*') ? 'active' : '' }}"
            href="{{ route('kepsek.monitoring-kenaikan.index') }}"
        >

            <div class="menu-left">
                <i class="bi bi-mortarboard"></i>
                <span>Monitoring Kenaikan Kelas</span>
            </div>

        </a>
        <a
            class="menu-item
            {{
                request()->routeIs('kepsek.monitoring-ekskul.*')
                    ? 'active'
                    : ''
            }}"
            href="{{ route('kepsek.monitoring-ekskul.index') }}"
        >

            <div class="menu-left">

                <i class="bi bi-calendar-week"></i>

                <span>

                    Monitoring Jadwal Ekskul

                </span>

            </div>

        </a>
    </div>

    {{-- MANAJEMEN KEPEGAWAIAN --}}
    @php
        $manajemenKepegawaianActive =
            request()->routeIs('kepsek.pegawai-changes.*', 'kepsek.datakepegawaian.*');
    @endphp
    <a
        class="menu-item {{ $manajemenKepegawaianActive ? 'active' : '' }}"
        href="{{ route('kepsek.pegawai-changes.employees') }}"
    >
        <div class="menu-left">
            <i class="bi bi-person-gear"></i>
            <span>Data Kepegawaian</span>
        </div>
    </a>

    <a
        class="menu-item {{ request()->routeIs('kepsek.manajemen-penugasan.*') ? 'active' : '' }}"
        href="{{ route('kepsek.manajemen-penugasan.index') }}"
    >
        <div class="menu-left">
            <i class="bi bi-sliders"></i>
            <span>Manajemen Penugasan</span>
        </div>
    </a>


        {{-- DOKUMEN --}}
                <button
                class="menu-item border-0 bg-transparent text-start"
                onclick="toggleMenu('menuDokumen','arrowDokumen')"
            >

                <div class="menu-left">
                    <i class="bi bi-folder2-open"></i>
                    <span>Dokumen</span>
                </div>

                <i
                    class="bi bi-chevron-right dropdown-arrow"
                    id="arrowDokumen"
                ></i>

            </button>

            <div
                class="submenu
                    {{ request()->routeIs('kepsek.dokumen.*')
                    ? 'show'
                    : '' }}"
                id="menuDokumen"
            >

                {{-- SURAT --}}
                <a
                    class="menu-item
                        {{ request()->routeIs('kepsek.dokumen.*') ? 'active' : '' }}"
                    href="{{ route('kepsek.dokumen.surat') }}"
                >

                    <div class="menu-left">
                        <i class="bi bi-file-earmark-text"></i>
                        <span>Arsip Dokumen</span>
                    </div>
    
                </a>                

                <a class="menu-item {{ request()->routeIs('kepsek.pengajuan-surat.*') ? 'active' : '' }}"
                    href="{{ route('kepsek.pengajuan-surat.index') }}">
                    <div class="menu-left">

                        <i class="bi bi-send-check"></i>

                        <span>Ajuan Surat</span>

                    </div>

                </a>
                <a
                    class="menu-item
                    {{ request()->routeIs('kepsek.nomor-surat.*') ? 'active' : '' }}"
                    href="{{ route('kepsek.nomor-surat.index') }}">

                    <div class="menu-left">
                        <i class="bi bi-hash"></i>
                        <span>Nomor Surat</span>
                    </div>

                </a>

            </div>

</div>