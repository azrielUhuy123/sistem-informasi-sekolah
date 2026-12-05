@extends('layouts.app')

@section('title', 'Kelola Akun')

@php
    use App\Support\TableQuery;

    $columns = [
        'number' => ['label' => 'No', 'width' => '4.5rem', 'align' => 'center'],
        'account' => ['label' => 'Nama & Username', 'locked' => true],
        'role' => ['label' => 'Role', 'width' => '9rem'],
        'status' => ['label' => 'Status', 'width' => '9rem'],
        'action' => ['label' => 'Aksi', 'width' => '5.5rem', 'align' => 'center'],
    ];

    $roleOptions = [
        ['value' => 'guru', 'label' => 'Guru'],
        ['value' => 'siswa', 'label' => 'Siswa'],
    ];
    $statusOptions = [
        ['value' => '1', 'label' => 'Aktif'],
        ['value' => '0', 'label' => 'Nonaktif'],
    ];

    $filterGroups = [
        [
            'name' => 'role',
            'title' => 'Role',
            'options' => $roleOptions,
            'selected' => TableQuery::selected('role', ['guru', 'siswa']),
        ],
        [
            'name' => 'status',
            'title' => 'Status',
            'options' => $statusOptions,
            'selected' => TableQuery::selected('status', ['1', '0']),
        ],
    ];

    $chips = TableQuery::chips([
        ['name' => 'q', 'label' => 'Pencarian', 'type' => 'search'],
        [
            'name' => 'role',
            'label' => 'Role',
            'allowed' => ['guru', 'siswa'],
            'labels' => ['guru' => 'Guru', 'siswa' => 'Siswa'],
        ],
        [
            'name' => 'status',
            'label' => 'Status',
            'allowed' => ['1', '0'],
            'labels' => ['1' => 'Aktif', '0' => 'Nonaktif'],
        ],
    ]);

    $hasActiveFilter = TableQuery::hasActive(['q', 'role', 'status']);
@endphp

@section('content')

<x-table.page>
    <x-table.breadcrumb
        :items="[
            ['label' => 'Operator'],
            ['label' => 'Kelola Akun'],
        ]"
    />

    <x-table.page-header
        title="Manajemen Akun"
        description="Kelola akun pengguna sistem."
    />
    
    {{-- ALERT --}}
    <x-alert.flash key="success" type="success"/>

    <x-alert.flash key="error" type="danger"/>
 
    {{-- CARD --}}
    <x-table.card
        title="Daftar Pengguna Sistem"
        subtitle="Seluruh pengguna sistem yang terdaftar."
        :count="$data->total()"
        count-label="data"
    >
        <x-slot:toolbar>
            <x-table.toolbar
                table-id="dt-tu-akun"
                :action="route('operator.akun.index')"
                :searchable="true"
                search-name="q"
                :search-value="request('q')"
                search-label="Cari nama atau username pengguna"
                search-placeholder="Cari nama atau username..."
                :filter-groups="$filterGroups"
                filter-label="Filter"
                :columns="$columns"
                :column-toggle="true"
                :refreshable="true"
                :refresh-url="request()->fullUrl()"
            >
            </x-table.toolbar>
        </x-slot:toolbar>

        <x-table.chips :criteria="$chips" />

        <x-table.container
            id="dt-tu-akun"
            label="Daftar pengguna sistem"
            caption="Nama dan username, role, status akun, serta aksi yang tersedia"
            :columns="$columns"
            :fixed="true"
            min-width="54rem"
        >
            <tbody id="tablePengguna">
                @forelse($data as $item)
                    <tr>
                        <td class="dt-cell-number text-center" data-dt-column="number">
                            {{ $loop->iteration }}
                        </td>
                        <th scope="row" data-dt-column="account">
                            <x-table.identity
                                :name="$item->name"
                                :meta="'Username: ' . $item->username"
                            />
                        </th>
                        <td data-dt-column="role">
                            {{ $item->role === 'guru' ? 'Guru' : ($item->role === 'siswa' ? 'Siswa' : ucfirst($item->role)) }}                            
                        </td>
                        <td data-dt-column="status">
                            <x-table.status-badge
                                :status="$item->is_active ? 'aktif' : 'selesai'"
                                :label="$item->is_active ? 'Aktif' : 'Nonaktif'"
                                :dot="true"
                            />
                        </td>
                        <td class="text-center" data-dt-column="action">
                            <x-table.actions>
                                <li>
                                    <a class="dropdown-item" href="{{ route('operator.akun.show', $item) }}">
                                        <i class="bi bi-eye me-2"></i> Detail
                                    </a>
                                </li>
                                @if(in_array($item->role, ['guru', 'siswa'], true))
                                    <li>
                                        <form
                                            method="POST"
                                            action="{{ route('operator.akun.reset-password', $item) }}"
                                        >
                                            @csrf
                                            <button
                                                type="submit"
                                                class="dropdown-item btn-confirm"
                                                data-title="RESET PASSWORD AKUN INI?"
                                                data-message="Akan membuat tautan reset satu kali yang harus diberikan kepada pemilik akun melalui kanal aman."
                                                data-button="btn-danger"
                                            >
                                                <i class="bi bi-key me-2"></i>
                                                Buat Tautan Reset Password
                                            </button>
                                        </form>
                                    </li>
                                @endif
                                <li><hr class="dropdown-divider"></li>
                                <li>
                                    <form
                                        method="POST"
                                        action="{{ route('operator.akun.toggle-status', $item) }}"
                                    >
                                        @csrf
                                        <button
                                            type="submit"
                                            class="dropdown-item text-danger btn-confirm"
                                            data-title="NONAKTIFKAN AKUN INI?"
                                            data-message="Akun ini akan dinonaktifkan dari pengguna sistem ini."
                                            data-button="btn-danger"
                                        >
                                            <i class="bi bi-person-x me-2"></i>
                                            {{ $item->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                        </button>
                                    </form>
                                </li>
                            </x-table.actions>
                        </td>
                    </tr>
                @empty
                    <x-table.empty
                        :colspan="count($columns)"
                        :filtered="$hasActiveFilter"
                        title="Belum ada pengguna"
                        description="Saat ini belum ada pengguna dari sistem ini."
                        no-results-title="Tidak ada pengguna yang cocok"
                        no-results-description="Ubah kata kunci atau filter, lalu coba lagi."
                    />
                @endforelse
            </tbody>
        </x-table.container>

        <div class="dt-pagination-wrap">
            <x-table.pagination :paginator="$data" :show-summary="true" />
        </div>
    </x-table.card>
</x-table.page>
@endsection