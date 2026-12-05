@extends('layouts.app')

@php
    $page = match ($mode) {
        'verification' => [
            'title' => 'Verifikasi Pendaftar',
            'description' => 'Tinjau berkas pendaftar yang menunggu keputusan.',
            'cardTitle' => 'Antrean Verifikasi Pendaftar',
            'subtitle' => 'Pendaftar berstatus belum diputuskan atau tahap verifikasi.',
            'empty' => 'Tidak ada pendaftar yang menunggu verifikasi.',
        ],
        'accepted' => [
            'title' => 'Data Pendaftar Diterima',
            'description' => 'Pantau dan kelola pendaftar yang diterima pada tahun ajaran aktif.',
            'cardTitle' => 'Pendaftar Diterima',
            'subtitle' => $tahunAjaran
                ? 'Pendaftar yang telah diterima pada Tahun Ajaran ' . $tahunAjaran->tahun . '.'
                : 'Tahun ajaran aktif belum ditetapkan.',
            'empty' => $tahunAjaran
                ? 'Belum ada pendaftar yang diterima untuk tahun ajaran aktif.'
                : 'Tahun ajaran aktif belum ditetapkan.',
        ],
        'rejected' => [
            'title' => 'Data Pendaftar Ditolak',
            'description' => 'Lihat pendaftar dengan keputusan ditolak.',
            'cardTitle' => 'Pendaftar Ditolak',
            'subtitle' => 'Daftar pendaftar dengan status ditolak.',
            'empty' => 'Belum ada pendaftar berstatus ditolak.',
        ],
        default => [
            'title' => 'Data Pendaftar PPDB',
            'description' => 'Kelola dan pantau seluruh data pendaftar peserta didik baru.',
            'cardTitle' => 'Semua Pendaftar',
            'subtitle' => 'Seluruh pendaftar peserta didik baru pada SDN Mekar Jaya.',
            'empty' => 'Belum ada data pendaftar PPDB.',
        ],
    };
    $statusLabels = [
        'pending' => 'Belum Diputuskan',
        'verifikasi' => 'Tahap Verifikasi',
        'diterima' => 'Diterima',
        'ditolak' => 'Ditolak',
    ];
    $filterCriteria = [
        ['name' => 'search', 'label' => 'Search', 'value' => $search],
    ];
    if ($mode === 'all') {
        foreach ($selectedStatuses as $status) {
            $filterCriteria[] = [
                'name' => 'status',
                'label' => 'Status',
                'value' => $status,
                'display' => $statusLabels[$status],
            ];
        }
    } elseif ($mode === 'rejected') {
        $filterCriteria[] = [
            'name' => 'status',
            'label' => 'Status',
            'value' => 'ditolak',
            'display' => $statusLabels['ditolak'],
            'removable' => false,
        ];
    }
    $tableId = 'dt-ppdb-pendaftar-' . $mode;
    $hasStatusFilter = $mode === 'all' && $selectedStatuses !== [];
    $emptyState = $search !== '' || $hasStatusFilter || $tahunAjaranId
        ? 'no-results'
        : 'empty';
    $emptyTitle = match (true) {
        $search !== '' => 'Tidak ada pendaftar yang sesuai dengan pencarian.',
        $mode === 'accepted' => $page['empty'],
        $hasStatusFilter => 'Tidak ada pendaftar yang sesuai dengan filter.',
        default => $page['empty'],
    };
@endphp

@section('title', $page['title'])

@section('content')
<x-table.page>
    <x-table.breadcrumb
        :items="[
            ['label' => 'PPDB'],
            ['label' => $page['title']],
        ]"
    />

    <x-table.page-header
        title="{{ $page['title'] }}"
        description="{{ $page['description'] }}"
    />

    <x-alert.flash key="success" type="success"/>
    <x-alert.flash key="error" type="danger"/>
    <x-alert.flash key="warning" type="warning"/>

    <x-table.card
        :title="$page['cardTitle']"
        :subtitle="$page['subtitle']"
        :count="$data->total()"
        count-label="pendaftar"
    >
        <x-slot:headerActions>
            @include('ppdb.pendaftar.partials.navigation', ['mode' => $mode])
        </x-slot:headerActions>

        <x-slot:toolbar>
            <x-table.toolbar
                :table-id="$tableId"
                :action="request()->url()"
                :searchable="true"
                search-name="search"
                :search-value="$search"
                search-label="Cari pendaftar"
                search-placeholder="Cari nama, nomor pendaftaran, NIK, atau email..."
                :columns="$columns"
                :filter-options="$mode === 'all' ? $statusOptions : []"
                filter-name="status"
                :filter-value="$selectedStatuses"
                filter-label="Filter"
                filter-menu-title="Status Pendaftar"
                :column-toggle="true"
                :refreshable="true"
                :refresh-url="request()->fullUrl()"
                :exportable="$mode === 'accepted' && $data->total() > 0"
                :export-url="$mode === 'accepted' ? route('ppdb.diterima.export', request()->except('page')) : null"
                export-label="Export Excel"
            >
            </x-table.toolbar>
        </x-slot:toolbar>

        <x-table.chips :criteria="$filterCriteria" :clearable="$mode !== 'rejected'"/>

        <x-table.container
            :id="$tableId"
            label="Daftar pendaftar PPDB"
            caption="{{ $page['cardTitle'] }}"
            :columns="$columns"
            :fixed="true"
            :min-width="$mode === 'accepted' ? '70rem' : '68rem'"
        >
            <tbody>
                @forelse ($data as $row)
                    <tr>
                        <td data-dt-column="registration">
                            {{ $row->no_pendaftaran }}
                        </td>
                        <th scope="row" data-dt-column="name">
                            <span class="fw-semibold">{{ $row->nama }}</span>
                        </th>
                        <td data-dt-column="gender">                            
                            {{ $row->jenis_kelamin === 'L' ? 'Laki-laki' : 'Perempuan' }}                            
                        </td>

                        @if ($mode === 'accepted')
                            <td data-dt-column="email">
                                <div class="d-flex flex-column align-items-start gap-2">
                                    <button
                                        type="button"
                                        class="btn btn-sm btn-outline-secondary dt-btn-detail resend-email-toggle"
                                        data-pendaftar-id="{{ $row->id }}"
                                    >
                                        <i class="bi bi-envelope-arrow-up me-1" aria-hidden="true"></i>
                                        Kirim Ulang Email
                                    </button>
                                    <form
                                        class="d-none resend-email-form w-100"
                                        data-url="{{ route('ppdb.diterima.resend-email', $row) }}"
                                    >
                                        @csrf
                                        <div class="d-flex flex-column flex-sm-row align-items-sm-start gap-2 w-100">
                                            <input
                                                type="email"
                                                name="email"
                                                class="form-control form-control-sm flex-grow-1"
                                                value="{{ $row->email }}"
                                                maxlength="255"
                                                required
                                                aria-label="Alamat email pendaftar"
                                            >
                                            <button type="submit" class="btn btn-primary btn-sm flex-shrink-0 resend-email-submit">
                                                Kirim
                                            </button>
                                        </div>
                                        <small class="resend-email-feedback d-none" role="status" aria-live="polite"></small>
                                    </form>
                                    <small class="resend-email-row-feedback d-none text-success" role="status" aria-live="polite">
                                        <span>Email berhasil dikirim</span>
                                        <span class="d-block">Kirim ulang tersedia dalam <span class="resend-email-countdown">30</span> detik</span>
                                    </small>
                                </div>
                            </td>
                        @else
                            <td data-dt-column="date">{{ $row->tanggal_pendaftaran }}</td>
                            <td data-dt-column="status">
                                @php
                                    $statusClass = match ($row->status) {
                                        'pending' => 'pending',
                                        'verifikasi' => 'verifikasi',
                                        'diterima' => 'aktif',
                                        'ditolak' => 'nonaktif',
                                        default => 'pending',
                                    };
                                @endphp
                                <span class="badge-status {{ $statusClass }}">
                                    {{ $statusLabels[$row->status] ?? ucfirst($row->status) }}
                                </span>
                            </td>
                        @endif

                        <td data-dt-column="action">
                            <a
                                href="{{ route('ppdb.pendaftar.show', $row) }}"
                                class="btn btn-sm btn-outline-secondary dt-siswa-detail"
                            >
                                {{ $mode === 'verification' ? 'Tinjau Berkas' : 'Detail' }}
                                <i class="bi bi-arrow-up-right ms-1" aria-hidden="true"></i>
                            </a>
                        </td>
                    </tr>
                @empty
                    <x-table.empty
                        :colspan="count($columns)"
                        :state="$emptyState"
                        :title="$emptyTitle"
                        :description="$search !== '' ? 'Ubah kata kunci lalu coba lagi.' : ''"
                    />
                @endforelse
            </tbody>
        </x-table.container>

        <x-table.pagination :paginator="$data" :show-summary="true"/>
    </x-table.card>
</x-table.page>

@if ($mode === 'accepted')
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            const csrfToken = document.querySelector('meta[name="csrf-token"]')?.content;

            document.querySelectorAll('.resend-email-toggle').forEach(function (toggle) {
                toggle.addEventListener('click', function () {
                    const row = toggle.closest('tr');
                    const form = row?.querySelector('.resend-email-form');

                    if (!form) return;

                    toggle.classList.add('d-none');
                    form.classList.remove('d-none');
                    form.querySelector('input[name="email"]')?.focus();
                });
            });

            document.querySelectorAll('.resend-email-form').forEach(function (form) {
                form.addEventListener('submit', async function (event) {
                    event.preventDefault();

                    const row = form.closest('tr');
                    const toggle = row?.querySelector('.resend-email-toggle');
                    const input = form.querySelector('input[name="email"]');
                    const submitButton = form.querySelector('.resend-email-submit');
                    const feedback = form.querySelector('.resend-email-feedback');
                    const rowFeedback = row?.querySelector('.resend-email-row-feedback');

                    if (!input || !submitButton || !feedback) return;

                    submitButton.disabled = true;
                    feedback.classList.remove('d-none', 'text-success', 'text-danger');
                    feedback.textContent = '';
                    rowFeedback?.classList.add('d-none');

                    try {
                        const response = await fetch(form.dataset.url, {
                            method: 'POST',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': csrfToken,
                            },
                            body: JSON.stringify({ email: input.value }),
                        });
                        const data = await response.json();

                        if (response.ok && data.success) {
                            form.classList.add('d-none');

                            const countdown = rowFeedback?.querySelector('.resend-email-countdown');
                            if (toggle && rowFeedback && countdown) {
                                let secondsRemaining = 30;

                                toggle.classList.add('d-none');
                                rowFeedback.classList.remove('d-none');
                                countdown.textContent = secondsRemaining;

                                const cooldownTimer = window.setInterval(function () {
                                    secondsRemaining -= 1;

                                    if (secondsRemaining <= 0) {
                                        window.clearInterval(cooldownTimer);
                                        rowFeedback.classList.add('d-none');
                                        toggle.classList.remove('d-none');
                                        return;
                                    }

                                    countdown.textContent = secondsRemaining;
                                }, 1000);
                            }
                        } else {
                            feedback.classList.add('text-danger');
                            feedback.textContent = data.errors?.email?.[0]
                                || data.message
                                || 'Email gagal dikirim.';
                        }
                    } catch (error) {
                        feedback.classList.add('text-danger');
                        feedback.textContent = 'Email gagal dikirim. Periksa koneksi lalu coba lagi.';
                    } finally {
                        submitButton.disabled = false;
                    }
                });
            });
        });
    </script>
@endif
@endsection
