@extends('layouts.app')

@php
    $page = match ($mode) {
        'verification' => [
            'title' => 'Verifikasi Pendaftar Siswa Pindahan',
            'description' => 'Tinjau kelengkapan dokumen sebelum memutuskan pendaftaran.',
            'cardTitle' => 'Antrean Verifikasi Pindahan',
            'subtitle' => 'Pendaftar yang masih menunggu pemeriksaan dan keputusan.',
            'empty' => 'Tidak ada pendaftar yang menunggu verifikasi.',
        ],
        'accepted' => [
            'title' => 'Pendaftar Siswa Pindahan Diterima',
            'description' => 'Pantau pendaftar yang diterima serta status daftar ulangnya.',
            'cardTitle' => 'Pendaftar Pindahan Diterima',
            'subtitle' => $tahunAjaran
                ? 'Pendaftar yang diterima pada Tahun Ajaran ' . $tahunAjaran->tahun . '.'
                : 'Tahun ajaran aktif belum ditetapkan.',
            'empty' => $tahunAjaran
                ? 'Belum ada pendaftar siswa pindahan yang diterima untuk tahun ajaran aktif.'
                : 'Tahun ajaran aktif belum ditetapkan.',
        ],
        'rejected' => [
            'title' => 'Pendaftar Siswa Pindahan Ditolak',
            'description' => 'Lihat riwayat pendaftar yang telah diputuskan ditolak.',
            'cardTitle' => 'Pendaftar Pindahan Ditolak',
            'subtitle' => 'Pendaftar dengan keputusan ditolak.',
            'empty' => 'Belum ada pendaftar siswa pindahan yang ditolak.',
        ],
        default => [
            'title' => 'Data Pendaftar Siswa Pindahan',
            'description' => 'Kelola dan pantau seluruh proses pendaftaran siswa pindahan.',
            'cardTitle' => 'Semua Pendaftar Pindahan',
            'subtitle' => 'Seluruh data pendaftar siswa pindahan.',
            'empty' => 'Belum ada data pendaftar siswa pindahan.',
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
    } elseif ($mode === 'accepted' && $tahunAjaranId) {
        $filterCriteria[] = [
            'name' => 'tahun_ajaran_id',
            'label' => 'Tahun Ajaran',
            'value' => $tahunAjaranId,
            'display' => $tahunAjaran->tahun,
            'removable' => false,
        ];
    }
    $tableId = 'dt-pindahan-pendaftar-' . $mode;
    $hasStatusFilter = $mode === 'all' && $selectedStatuses !== [];
    $emptyState = $search !== '' || $hasStatusFilter || ($mode === 'accepted' && $tahunAjaranId)
        ? 'no-results'
        : 'empty';
    $emptyTitle = $search !== ''
        ? 'Tidak ada pendaftar yang sesuai dengan pencarian.'
        : ($hasStatusFilter
            ? 'Tidak ada pendaftar yang sesuai dengan filter status.'
            : $page['empty']);
@endphp

@section('title', $page['title'])

@section('content')
<x-table.page>
    <x-table.breadcrumb
        :items="[
            ['label' => 'PPDB'],
            ['label' => 'Siswa Pindahan'],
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
            @include('ppdb.pindahan.admin.pendaftar.partials.navigation', ['mode' => $mode])
        </x-slot:headerActions>

        <x-slot:toolbar>
            <x-table.toolbar
                :table-id="$tableId"
                :action="request()->url()"
                :searchable="true"
                search-name="search"
                :search-value="$search"
                search-label="Cari pendaftar"
                search-placeholder="Cari nama, nomor pendaftaran, NIK, NISN, atau email..."
                :columns="$columns"
                :filter-options="$mode === 'all' ? $statusOptions : []"
                filter-name="status"
                :filter-value="$selectedStatuses"
                filter-label="Filter"
                filter-menu-title="Status Pendaftar"
                :column-toggle="true"
                :refreshable="true"
                :refresh-url="request()->fullUrl()"
            />
        </x-slot:toolbar>

        <x-table.chips :criteria="$filterCriteria" :clearable="$mode !== 'rejected'"/>

        <x-table.container
            :id="$tableId"
            label="Daftar pendaftar siswa pindahan"
            :caption="$page['cardTitle']"
            :columns="$columns"
            :fixed="true"
            :min-width="$mode === 'accepted' ? '78rem' : '68rem'"
        >
            <tbody>
                @forelse ($data as $row)
                    <tr>
                        <td data-dt-column="registration">{{ $row->no_pendaftaran }}</td>
                        <th scope="row" data-dt-column="name">
                            <span class="fw-semibold">{{ $row->nama }}</span>
                        </th>
                        <td data-dt-column="grade">Kelas {{ $row->tingkat_tujuan }}</td>

                        @if ($mode === 'accepted')
                            <td data-dt-column="reenrollment">
                                @if ($row->status_daftar_ulang !== 'sudah')
                                    <span class="badge-status pending">Belum Daftar Ulang</span>
                                @elseif ($row->siswa_id)
                                    <span class="badge-status aktif">Disetujui</span>
                                @else
                                    <span class="badge-status verifikasi">Sudah Daftar Ulang</span>
                                @endif
                            </td>
                            <td data-dt-column="email">
                                <div class="d-flex flex-column align-items-start gap-2">
                                    <button
                                        type="button"
                                        class="btn btn-sm btn-outline-secondary dt-btn-detail pindahan-resend-email-toggle"
                                    >
                                        <i class="bi bi-envelope-arrow-up me-1" aria-hidden="true"></i>
                                        Kirim Ulang Email
                                    </button>
                                    <form
                                        class="d-none pindahan-resend-email-form w-100"
                                        data-url="{{ route('ppdb.pindahan.diterima.resend-email', $row) }}"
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
                                            <button type="submit" class="btn btn-primary btn-sm flex-shrink-0 pindahan-resend-email-submit">
                                                Kirim
                                            </button>
                                        </div>
                                        <small class="pindahan-resend-email-feedback d-none" role="status" aria-live="polite"></small>
                                    </form>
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
                                href="{{ $mode === 'verification'
                                    ? route('ppdb.pindahan.pendaftar.form-verifikasi', $row)
                                    : route('ppdb.pindahan.pendaftar.show', $row) }}"
                                class="btn btn-sm btn-outline-secondary dt-siswa-detail"
                            >
                                {{ $mode === 'verification' ? 'Periksa Berkas' : 'Detail' }}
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

            document.querySelectorAll('.pindahan-resend-email-toggle').forEach(function (toggle) {
                toggle.addEventListener('click', function () {
                    const form = toggle.closest('tr')?.querySelector('.pindahan-resend-email-form');
                    if (!form) return;

                    toggle.classList.add('d-none');
                    form.classList.remove('d-none');
                    form.querySelector('input[name="email"]')?.focus();
                });
            });

            document.querySelectorAll('.pindahan-resend-email-form').forEach(function (form) {
                form.addEventListener('submit', async function (event) {
                    event.preventDefault();

                    const input = form.querySelector('input[name="email"]');
                    const submitButton = form.querySelector('.pindahan-resend-email-submit');
                    const feedback = form.querySelector('.pindahan-resend-email-feedback');
                    if (!input || !submitButton || !feedback) return;

                    submitButton.disabled = true;
                    feedback.classList.remove('d-none', 'text-success', 'text-danger');
                    feedback.textContent = '';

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
                        const result = await response.json();

                        if (response.ok && result.success) {
                            feedback.classList.add('text-success');
                            feedback.textContent = result.message;
                        } else {
                            feedback.classList.add('text-danger');
                            feedback.textContent = result.errors?.email?.[0] || result.message || 'Email gagal dikirim.';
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
