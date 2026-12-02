@extends('layouts.app')

@section('title', 'Verifikasi Perubahan Data Pegawai')

@section('content')
<x-table.page>
    <x-table.breadcrumb
        :items="[
            ['label' => 'Operator'],
            [
                'label' => 'Data Kepegawaian',
                'url' => route('operator.datakepegawaian.index'),
            ],
            [
                'label' => 'Verifikasi Perubahan',
                'url' => route('operator.pegawai-changes.index'),
            ],
        ]"
    />

    <x-table.page-header        
        title="Verifikasi Perubahan Data Pegawai"
        description="Periksa pengajuan perubahan data pegawai yang menunggu verifikasi."
    />

    <x-alert.flash key="success" type="success"/>
    <x-alert.flash key="error" type="danger"/>

    <x-table.card
        title="Pengajuan Perubahan Data"
        subtitle="Pengajuan dengan item yang masih menunggu verifikasi."
        :count="$requests->total()"
        count-label="pengajuan"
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
                table-id="dt-tu-employee-changes"
                :action="route('operator.pegawai-changes.index')"
                :searchable="true"
                search-name="search"
                :search-value="$search"
                search-label="Cari pengajuan perubahan"
                search-placeholder="Nama pegawai, NIP, atau nomor pengajuan..."
                :filters="false"
                :filter-options="$jabatanOptions"
                filter-name="jabatan"
                :filter-value="$selectedJabatan"
                filter-label="Filter"
                filter-menu-title="Jabatan"
                :column-toggle="true"
                :refreshable="true"
                :refresh-url="request()->fullUrl()"
            >
                <x-slot:columnMenu>
                    @foreach ([
                        'request' => 'Pengajuan',
                        'employee' => 'Pegawai',
                        'created' => 'Tanggal pengajuan',
                        'items' => 'Item menunggu',
                        'status' => 'Status',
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

        <x-table.chips
            :criteria="[
                [
                    'name' => 'search',
                    'label' => 'Search',
                    'value' => $search,
                ],
                [
                    'name' => 'jabatan',
                    'label' => 'Jabatan',
                    'value' => $selectedJabatan,
                ],
            ]"
        />

        <div class="table-responsive dt-siswa-table-wrap">
            <table id="dt-tu-employee-changes" class="table table-hover align-middle dt-table">
                <colgroup>
                    <col data-dt-column="request">
                    <col data-dt-column="employee">
                    <col data-dt-column="created">
                    <col data-dt-column="items">
                    <col data-dt-column="status">
                    <col data-dt-column="action">
                </colgroup>
                <thead>
                    <tr>
                        <x-table.heading width="150px" column="request">Pengajuan</x-table.heading>
                        <x-table.heading column="employee">Pegawai</x-table.heading>
                        <x-table.heading width="190px" column="created">Tanggal Pengajuan</x-table.heading>
                        <x-table.heading width="150px" column="items">Item Menunggu</x-table.heading>
                        <x-table.heading width="170px" column="status">Status</x-table.heading>
                        <x-table.heading width="120px" column="action">Aksi</x-table.heading>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($requests as $changeRequest)
                        <tr>
                            <td class="fw-semibold" data-dt-column="request">#{{ $changeRequest->id }}</td>
                            <td data-dt-column="employee">{{ $changeRequest->pegawai->nama }}</td>
                            <td data-dt-column="created">{{ $changeRequest->created_at->format('d-m-Y H:i') }}</td>
                            <td data-dt-column="items">{{ $changeRequest->items->where('status', 'pending')->count() }}</td>
                            <td data-dt-column="status">
                                <span class="badge text-bg-warning">Menunggu verifikasi</span>
                            </td>
                            <td data-dt-column="action">
                                <a
                                    class="btn btn-sm btn-outline-primary dt-siswa-detail"
                                    href="{{ route('operator.pegawai-changes.show', $changeRequest) }}"
                                >
                                    Periksa <i class="bi bi-arrow-up-right" aria-hidden="true"></i>
                                </a>
                            </td>
                        </tr>
                    @empty
                        <x-table.empty
                            :colspan="6"
                            title="Tidak ada pengajuan yang menunggu verifikasi."
                        />
                    @endforelse
                </tbody>
            </table>
        </div>

        <x-table.pagination :paginator="$requests" :show-summary="true" />
    </x-table.card>
</x-table.page>
@endsection
