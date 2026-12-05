@php
    $user = auth()->user();
    $canAccessMenu = static fn (string $menuKey): bool => $user
        && ($user->role === 'superadmin' || $user->hasAnyAssignmentMenu([$menuKey]));
@endphp

<nav class="dt-ppdb-navigation" aria-label="Navigasi Pendaftar Siswa Pindahan">
    @if ($canAccessMenu('operator.ppdb.pindahan_applicants'))
        <a
            href="{{ route('ppdb.pindahan.pendaftar.index') }}"
            class="dt-ppdb-navigation__link {{ $mode === 'all' ? 'is-active' : '' }}"
            @if ($mode === 'all') aria-current="page" @endif
        >
            Semua Pendaftar
        </a>
    @endif

    @if ($canAccessMenu('operator.ppdb.pindahan_verification'))
        <a
            href="{{ route('ppdb.pindahan.verifikasi.index') }}"
            class="dt-ppdb-navigation__link {{ $mode === 'verification' ? 'is-active' : '' }}"
            @if ($mode === 'verification') aria-current="page" @endif
        >
            Verifikasi
        </a>
    @endif

    @if ($canAccessMenu('operator.ppdb.pindahan_accepted'))
        <a
            href="{{ route('ppdb.pindahan.diterima.index') }}"
            class="dt-ppdb-navigation__link {{ $mode === 'accepted' ? 'is-active' : '' }}"
            @if ($mode === 'accepted') aria-current="page" @endif
        >
            Diterima
        </a>
    @endif

    @if ($canAccessMenu('operator.ppdb.pindahan_rejected'))
        <a
            href="{{ route('ppdb.pindahan.ditolak.index') }}"
            class="dt-ppdb-navigation__link {{ $mode === 'rejected' ? 'is-active' : '' }}"
            @if ($mode === 'rejected') aria-current="page" @endif
        >
            Ditolak
        </a>
    @endif

</nav>
