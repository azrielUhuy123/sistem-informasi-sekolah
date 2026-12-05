@extends('layouts.app')

@section('title', 'Data Kepegawaian')

@section('content')

<x-table.page>

    <x-table.breadcrumb
        :items="[
            ['label' => 'Operator'],            
            [
                'label' => 'Data Kepegawaian',
                'url' => route('operator.datakepegawaian.index'),
            ],
        ]"
    />

    <x-table.page-header        
        title="Data Kepegawaian"
        description="Kelola data pegawai sekolah."
    />

    {{-- ALERT --}}
    <x-alert.flash key="success" type="success"/>

    <x-alert.flash key="error" type="danger"/>
    {{-- CARD --}}
    <x-table.card
        title="Data Kepegawaian"
        subtitle="Kelola data pegawai sekolah."
        :count="$data->total()"
        count-label="pegawai"
    >
        <x-slot:headerActions>
            <nav class="dt-employee-navigation" aria-label="Navigasi Manajemen Kepegawaian">
                <a
                    href="{{ route('operator.datakepegawaian.index') }}"
                    class="dt-employee-navigation__link {{ request()->routeIs('operator.datakepegawaian.index') ? 'is-active' : '' }}"
                    @if (request()->routeIs('operator.datakepegawaian.index')) aria-current="page" @endif
                >
                    Data Pegawai
                </a>
                <a
                    href="{{ route('operator.pegawai-changes.index') }}"
                    class="dt-employee-navigation__link {{ request()->routeIs('operator.pegawai-changes.index') ? 'is-active' : '' }}"
                    @if (request()->routeIs('operator.pegawai-changes.index')) aria-current="page" @endif
                >
                    Verifikasi Perubahan
                </a>
            </nav>
        </x-slot:headerActions>

        <x-slot:toolbar>
            <x-table.toolbar
                table-id="dt-tu-employee-data"
                :action="route('operator.datakepegawaian.index')"
                :searchable="true"
                search-name="search"
                :search-value="$search"
                search-label="Cari data pegawai"
                search-placeholder="Cari pegawai, NIP, atau jabatan..."
                :filters="false"
                :filter-groups="[
                    [
                        'name' => 'status',
                        'title' => 'Status',
                        'selected' => $selectedStatuses,
                        'options' => [
                            ['value' => 'approved', 'label' => 'Disetujui'],
                            ['value' => 'rejected', 'label' => 'Ditolak'],
                            ['value' => 'pending', 'label' => 'Menunggu'],
                        ],
                    ],
                    [
                        'name' => 'status_akun',
                        'title' => 'Status Akun',
                        'selected' => $selectedAccountStatuses,
                        'options' => [
                            ['value' => 'terdaftar', 'label' => 'Terdaftar'],
                            ['value' => 'belum_terdaftar', 'label' => 'Belum Terdaftar'],
                        ],
                    ],
                ]"
                filter-label="Filter"
                :column-toggle="true"
                :refreshable="true"
                :refresh-url="request()->fullUrl()"
                :exportable="true"
                :export-url="route('operator.datakepegawaian.export.excel', request()->except('page'))"
                export-label="Export Excel"
                :creatable="true"
                :create-url="route('operator.datakepegawaian.create')"
                create-label="Tambah Pegawai"
            >
                <x-slot:columnMenu>
                    @foreach ([
                        'employee' => 'Pegawai',
                        'status' => 'Status',
                        'account' => 'Akun',
                        'message' => 'Pesan',
                        'action' => 'Aksi',
                    ] as $column => $label)
                        <label class="dt-column-menu__option">
                            <input type="checkbox" data-dt-column="{{ $column }}" checked>
                            <span>{{ $label }}</span>
                        </label>
                    @endforeach
                </x-slot:columnMenu>
            </x-table.toolbar>
        </x-slot:toolbar>
        @php
            $filterChips = [
                ['name' => 'search', 'label' => 'Search', 'value' => $search],
            ];
            $statusLabels = [
                'approved' => 'Disetujui',
                'rejected' => 'Ditolak',
                'pending' => 'Menunggu',
            ];
            $accountStatusLabels = [
                'terdaftar' => 'Terdaftar',
                'belum_terdaftar' => 'Belum Terdaftar',
            ];

            foreach ($selectedStatuses as $status) {
                $filterChips[] = [
                    'name' => 'status',
                    'label' => 'Status',
                    'value' => $status,
                    'display' => $statusLabels[$status],
                ];
            }

            foreach ($selectedAccountStatuses as $status) {
                $filterChips[] = [
                    'name' => 'status_akun',
                    'label' => 'Status Akun',
                    'value' => $status,
                    'display' => $accountStatusLabels[$status],
                ];
            }
        @endphp
        <x-table.chips :criteria="$filterChips" />

        <div class="table-responsive dt-siswa-table-wrap">
            <table id="dt-tu-employee-data" class="table table-hover align-middle dt-table">
                <colgroup>
                    <col data-dt-column="employee">
                    <col data-dt-column="status">
                    <col data-dt-column="account">
                    <col data-dt-column="message">
                    <col data-dt-column="action">
                </colgroup>
                <thead>
                    <tr> 
                        <x-table.heading column="nip">NIP</x-table.heading>
                        <x-table.heading column="employee">Nama Pegawai &amp; NIP</x-table.heading>
                        <x-table.heading width="150px" column="status">Status</x-table.heading>
                        <x-table.heading width="150px" column="account">Status Akun</x-table.heading>
                        <x-table.heading width="150px" column="message">Pesan</x-table.heading>
                        <x-table.heading width="90px" column="action">Aksi</x-table.heading>
                    </tr>
                </thead>
                <tbody>
                    @forelse($data as $row)
                        <tr>
                            <td data-dt-column="nip">
                                {{ $row->nip ?? '-' }}
                            </td>
                            <td data-dt-column="employee">                            
                                <div class="fw-semibold">
                                    {{ $row->nama }}
                                </div>
                            </td>
                            <td data-dt-column="status">
                                @if($row->approval_status == 'approved')
                                    <i class="bi bi-check-lg"></i> Disetujui
                                @elseif($row->approval_status == 'rejected')
                                    <i class="bi bi-x-lg"></i> Ditolak
                                @else
                                    <i class="bi bi-clock"></i> Menunggu 
                                @endif
                            </td>
                            {{-- AKUN --}}
                            <td data-dt-column="account">
                                @if($row->approval_status == 'approved')
                                    @if(!$row->user)
                                        <form
                                            action="{{ route('operator.datakepegawaian.create-account', $row->id) }}"
                                            method="POST"
                                            class="d-inline">
                                            @csrf
                                            <button class="btn btn-success rounded-pill btn-sm px-3 py-0">
                                                <i class="bi bi-person-plus me-2"></i> Tambah
                                            </button>
                                        </form>
                                    @else                                        
                                        <i class="bi bi-person-check me-1"></i> Terdaftar                                        
                                    @endif
                                @else
                                    <span class="text-muted small">-</span>
                                @endif
                            </td>
                            {{-- PESAN --}}
                            <td data-dt-column="message">
                                @if($row->approval_status == 'rejected')
                                    <button
                                        class="btn btn-primary btn-sm"
                                        data-bs-toggle="modal"
                                        data-bs-target="#messageModal{{ $row->id }}">
                                        <i id="message-icon-{{ $row->id }}"
                                        class="bi {{ $row->is_message_read ? 'bi-envelope-open-fill' : 'bi-envelope-fill' }}">
                                        </i>
                                    </button>
                                @else
                                    <span class="text-muted">
                                        -
                                    </span>
                                @endif
                            </td>
                            {{-- AKSI --}}
                            <td data-dt-column="action">
                                <x-table.actions>                                
                                    <li>
                                        <a class="dropdown-item" href="{{ route('operator.datakepegawaian.show', $row->id) }}">
                                            <i class="bi bi-eye me-2"></i> Detail
                                        </a>
                                    </li>
                                    <li>
                                        <a class="dropdown-item" href="{{ route('operator.datakepegawaian.edit', $row->id) }}">
                                            <i class="bi bi-pencil-square me-2"></i> Edit
                                        </a>
                                    </li>
                                    <li><hr class="dropdown-divider"></li>
                                    <li>
                                        <form action="{{ route('operator.datakepegawaian.destroy', $row->id) }}"
                                            method="POST"
                                            
                                        >
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="dropdown-item text-danger
                                            btn-confirm"
                                            data-title="HAPUS PEGAWAI INI?"
                                            data-message="Pegawai ini akan dihapus dari sistem ini."
                                            data-button="btn-danger">
                                                <i class="bi bi-trash me-2"></i> Hapus
                                            </button>
                                        </form>
                                    </li>                               
                                </x-table.actions>
                            </td>
                        </tr>
                    @empty
                        <x-table.empty
                            :colspan="5"
                            title="Tidak ada data pegawai yang sesuai dengan pencarian atau filter."
                        />
                    @endforelse
                </tbody>
            </table>    
        </div>
        <x-table.pagination :paginator="$data" :show-summary="true" />
    </x-table.card>

    {{-- MODAL PESAN --}}
        @foreach ($data as $row)
            @if ($row->approval_status === 'rejected')
        <div
            class="modal fade"
            id="messageModal{{ $row->id }}"
            tabindex="-1"
            aria-labelledby="messageModalLabel{{ $row->id }}"
            aria-hidden="true"
        >
            <div class="modal-dialog modal-lg modal-dialog-centered">
                <div class="modal-content border-0 shadow">

                    {{-- HEADER --}}
                    <div class="modal-header border-0 bg-light">
                        <h5
                            class="modal-title text-muted small"
                            id="messageModalLabel{{ $row->id }}"
                        >
                            Detail Pesan Penolakan
                        </h5>

                        <button
                            type="button"
                            class="btn-close btn-close-dark"
                            data-bs-dismiss="modal"
                            aria-label="Tutup"
                        ></button>
                    </div>

                    {{-- BODY --}}
                    <div class="modal-body border-0">

                        {{-- JUDUL --}}
                        <div class="text-center mb-4">
                            <h5 class="fw-bold text-primary mb-1">
                                INFORMASI PENOLAKAN DATA
                            </h5>

                            <small class="text-muted">
                                Sistem Informasi Sekolah
                            </small>
                        </div>

                        {{-- INFORMASI --}}
                        <div class="row g-4 mb-4">

                            {{-- INFORMASI PEGAWAI --}}
                            <div class="col-md-6">
                                <div class="d-flex flex-column gap-3">

                                    <div class="row">
                                        <div class="col-5 fw-semibold text-muted">
                                            Pengirim
                                        </div>
                                        <div class="col-7">
                                            Kepala Sekolah
                                        </div>
                                    </div>

                                    <div class="row">
                                        <div class="col-5 fw-semibold text-muted">
                                            Nama Pegawai
                                        </div>
                                        <div class="col-7">
                                            {{ $row->nama }}
                                        </div>
                                    </div>

                                    <div class="row">
                                        <div class="col-5 fw-semibold text-muted">
                                            NIP
                                        </div>
                                        <div class="col-7">
                                            {{ $row->nip ?? '-' }}
                                        </div>
                                    </div>

                                </div>
                            </div>

                            {{-- INFORMASI PESAN --}}
                            <div class="col-md-6">
                                <div class="d-flex flex-column gap-3">

                                    <div class="row">
                                        <div class="col-5 fw-semibold text-muted">
                                            Tanggal Pesan
                                        </div>
                                        <div class="col-7">
                                            {{ $row->rejected_at
                                                ? \Carbon\Carbon::parse($row->rejected_at)
                                                    ->timezone('Asia/Jakarta')
                                                    ->format('d F Y H:i')
                                                : '-' }}
                                        </div>
                                    </div>

                                    <div class="row">
                                        <div class="col-5 fw-semibold text-muted">
                                            Status
                                        </div>
                                        <div class="col-7">
                                            <span class="badge bg-danger">
                                                Ditolak
                                            </span>
                                        </div>
                                    </div>

                                </div>
                            </div>

                        </div>

                        {{-- ALASAN PENOLAKAN --}}
                        <div>
                            <label class="fw-semibold mb-2">
                                Alasan Penolakan
                            </label>

                            <div class="alert alert-danger border-0 mb-0">
                                {{ $row->rejected_reason ?: 'Tidak ada alasan penolakan.' }}
                            </div>
                        </div>
                    </div>

                    {{-- FOOTER --}}
                    <div class="modal-footer border-0">
                        <button
                            type="button"
                            class="btn btn-secondary"
                            data-bs-dismiss="modal"
                        >
                            Tutup
                        </button>
                    </div>

                </div>
            </div>
        </div>
            @endif
        @endforeach
</x-table.page>
@endsection

@push('scripts')

{{-- SWEET ALERT --}}
<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>

<script>

    function showExportWarning()
    {
        Swal.fire({

            icon: 'warning',

            title: 'Export Ditolak',

            text: 'Mohon cek kembali data yang belum di Validasi. Data dapat di export jika semua data sudah Valid.',

            confirmButtonText: 'Mengerti',

            confirmButtonColor: '#d33'

        });
    }

</script>

{{-- READ MESSAGE --}}
<script>

document.addEventListener('DOMContentLoaded', function () {

    @foreach($data as $row)

        @if($row->approval_status == 'rejected')

            const modal{{ $row->id }} =
                document.getElementById(
                    'messageModal{{ $row->id }}'
                );

            if (modal{{ $row->id }}) {

                modal{{ $row->id }}.addEventListener(
                    'show.bs.modal',
                    function () {

                        fetch(
                            "{{ route('operator.datakepegawaian.read-message', $row->id) }}",
                            {
                                method: 'PATCH',

                                headers: {

                                    'X-CSRF-TOKEN':
                                        '{{ csrf_token() }}',

                                    'Accept':
                                        'application/json',

                                }

                            }
                        );

                        const icon =
                            document.getElementById(
                                'message-icon-{{ $row->id }}'
                            );

                        if (icon) {

                            icon.classList.remove(
                                'bi-envelope-fill'
                            );

                            icon.classList.add(
                                'bi-envelope-open-fill'
                            );

                        }

                    }
                );

            }

        @endif

    @endforeach

});

</script>

@endpush