<nav class="dt-employee-navigation" aria-label="Navigasi Dokumen">
    <a
        href="{{ route('tu.dokumen.sekolah') }}"
        class="dt-employee-navigation__link {{ request()->routeIs('tu.dokumen.sekolah') ? 'is-active' : '' }}"
        @if (request()->routeIs('tu.dokumen.sekolah')) aria-current="page" @endif
    >
        Dokumen Sekolah
    </a>
    <a
        href="{{ route('tu.dokumen.siswa') }}"
        class="dt-employee-navigation__link {{ request()->routeIs('tu.dokumen.siswa') ? 'is-active' : '' }}"
        @if (request()->routeIs('tu.dokumen.siswa')) aria-current="page" @endif
    >
        Dokumen Siswa
    </a>
</nav>
