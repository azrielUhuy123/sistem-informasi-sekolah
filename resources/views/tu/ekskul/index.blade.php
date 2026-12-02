@extends('layouts.app')

@section('title', 'Manajemen Ekskul')

@section('content')
<x-table.page>
    <x-table.breadcrumb
        :items="[
            ['label' => 'Operator'],
            ['label' => 'Kelola Akademik'],
            ['label' => 'Manajemen Ekskul'],
        ]"
    />
    <x-table.page-header
        title="Manajemen Ekskul"
        description="Kelola kegiatan ekstrakurikuler sekolah."
    />

    <x-alert.flash key="success" type="success" />
    <x-alert.flash key="error" type="danger" />

    <x-table.card
        title="Daftar Ekstrakurikuler"
        subtitle="Seluruh kegiatan ekstrakurikuler."
        :count="$ekskuls->total()"
        count-label="data"
    >
        <x-slot:toolbar>
            <x-table.toolbar
                table-id="tu-ekskul-table"
                :action="route('operator.ekskul.index')"
                :searchable="true"
                search-name="q"
                :search-value="request('q')"
                search-label="Cari ekstrakurikuler"
                search-placeholder="Cari nama, deskripsi, atau pembina..."
                :column-toggle="true"
                :refreshable="true"
                :refresh-url="request()->fullUrl()"
                :creatable="true"
                :create-url="route('operator.ekskul.create')"
                create-label="Tambah Ekskul"
            >
                <x-slot:columnMenu>
                    @foreach ([
                        'number' => 'No',
                        'activity' => 'Nama Ekskul',
                        'teacher' => 'Pembina',
                        'schedule' => 'Jadwal',
                        'quota' => 'Kuota',
                        'status' => 'Status',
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
                    'name' => 'q',
                    'label' => 'Search',
                    'value' => request('q'),
                ],
            ]"
        />

        <div
            class="table-responsive dt-siswa-table-wrap"
            role="region"
            aria-label="Daftar ekstrakurikuler"
            tabindex="0"
        >
            <table
                id="tu-ekskul-table"
                class="table table-hover align-middle dt-table"
            >
                <caption class="visually-hidden">Daftar ekstrakurikuler</caption>
                <colgroup>
                    <col data-dt-column="number">
                    <col data-dt-column="activity">
                    <col data-dt-column="teacher">
                    <col data-dt-column="schedule">
                    <col data-dt-column="quota">
                    <col data-dt-column="status">
                    <col>
                </colgroup>
                <thead>
                    <tr>
                        <x-table.heading column="number" width="70px">No</x-table.heading>
                        <x-table.heading column="activity">Nama Ekskul</x-table.heading>
                        <x-table.heading column="teacher">Pembina</x-table.heading>
                        <x-table.heading column="schedule" width="150px">Jadwal</x-table.heading>
                        <x-table.heading column="quota" width="100px">Kuota</x-table.heading>
                        <x-table.heading column="status" width="120px">Status</x-table.heading>
                        <x-table.heading width="90px">Aksi</x-table.heading>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($ekskuls as $e)
                        <tr>
                            <td data-dt-column="number">
                                <span class="badge bg-light text-dark rounded-circle">
                                    {{ $ekskuls->firstItem() + $loop->index }}
                                </span>
                            </td>
                            <td data-dt-column="activity">
                                <div class="fw-semibold">{{ $e->nama }}</div>
                                @if (filled($e->deskripsi))
                                    <small class="text-muted">{{ \Illuminate\Support\Str::limit($e->deskripsi, 50) }}</small>
                                @endif
                            </td>
                            <td data-dt-column="teacher">
                                <div class="d-flex align-items-center">
                                    <span class="rounded-circle bg-primary-subtle text-primary d-inline-flex align-items-center justify-content-center me-3" style="width: 40px; height: 40px;">
                                        <i class="bi bi-person-fill" aria-hidden="true"></i>
                                    </span>
                                    <span class="fw-semibold">{{ $e->guru?->pegawai?->nama ?? '-' }}</span>
                                </div>
                            </td>
                            <td data-dt-column="schedule">
                                <div class="fw-semibold">{{ $e->hari ?: '-' }}</div>
                                <small class="text-muted">
                                    @if ($e->jam_mulai && $e->jam_selesai)
                                        {{ \Carbon\Carbon::parse($e->jam_mulai)->format('H:i') }}–{{ \Carbon\Carbon::parse($e->jam_selesai)->format('H:i') }}
                                    @else
                                        -
                                    @endif
                                </small>
                            </td>
                            <td data-dt-column="quota">
                                <span class="fw-semibold">{{ $e->kuota }}</span>
                            </td>
                            <td data-dt-column="status">
                                <x-table.status-badge
                                    :status="$e->status"
                                    :label="$e->status === 'aktif' ? 'Aktif' : 'Nonaktif'"
                                />
                            </td>
                            <td>
                                <x-table.actions>
                                    <li>
                                        <a class="dropdown-item" href="{{ route('operator.ekskul.edit', $e->id) }}">
                                            <i class="bi bi-pencil-square me-2"></i> Edit
                                        </a>
                                    </li>
                                    <li><hr class="dropdown-divider"></li>
                                    <li>
                                        <form action="{{ route('operator.ekskul.destroy', $e->id) }}" method="POST">
                                            @csrf
                                            @method('DELETE')
                                            <button
                                                type="submit"
                                                class="dropdown-item text-danger btn-confirm"
                                                data-title="Hapus Ekskul Ini?"
                                                data-message="Ekskul ini akan dihapus dari sistem."
                                                data-button="btn-danger"
                                            >
                                                <i class="bi bi-trash me-2"></i> Hapus
                                            </button>
                                        </form>
                                    </li>
                                </x-table.actions>
                            </td>
                        </tr>
                    @empty
                        @if (request()->filled('q'))
                            <x-table.empty
                                :colspan="7"
                                state="no-results"
                                title="Tidak ada ekstrakurikuler yang cocok"
                                description="Ubah kata kunci pencarian, lalu coba lagi."
                            />
                        @else
                            <x-table.empty
                                :colspan="7"
                                state="empty"
                                title="Belum ada data ekstrakurikuler"
                                description="Data ekstrakurikuler belum tersedia."
                            />
                        @endif
                    @endforelse
                </tbody>
            </table>
        </div>

        <div class="dt-siswa-pagination">
            <x-table.pagination
                :paginator="$ekskuls"
                :show-summary="true"
            />
        </div>
    </x-table.card>
</x-table.page>
@endsection
