<nav class="dt-employee-navigation" aria-label="Navigasi Dokumen">
    <a
        href="{{ route('operator.dokumen.sekolah') }}"
        class="dt-employee-navigation__link {{ request()->routeIs('operator.dokumen.sekolah') ? 'is-active' : '' }}"
        @if (request()->routeIs('operator.dokumen.sekolah')) aria-current="page" @endif
    >
        Dokumen Sekolah
    </a>
    <a
        href="{{ route('operator.dokumen.siswa') }}"
        class="dt-employee-navigation__link {{ request()->routeIs('operator.dokumen.siswa') ? 'is-active' : '' }}"
        @if (request()->routeIs('operator.dokumen.siswa')) aria-current="page" @endif
    >
        Dokumen Siswa
    </a>
</nav>
