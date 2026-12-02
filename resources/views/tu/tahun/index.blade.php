@extends('layouts.app')

@section('title', 'Tahun Ajaran')

@push('styles')
<style>
    .year-page-header {
        align-items: flex-start;
        flex-wrap: wrap;
    }

    .year-status-card {
        overflow: hidden;
        padding: 0.75rem 1.25rem;        
        
        border-radius: 0.5rem;
        background: #fff;
        box-shadow: 0 .125rem .375rem rgba(15, 23, 42, .04);
    }

    .year-status-card__top,
    .year-status-card__state,
    .year-status-card__heading,
    .year-status-card__metric {
        display: flex;
        align-items: center;
    }

    .year-status-card__top {
        justify-content: space-between;
        gap: 1rem;
        padding-bottom: 1rem;
        border-bottom: 1px solid #edf1f7;
        color: #64748b;
        font-size: .875rem;
    }

    .year-status-card__state {
        flex-wrap: wrap;
        gap: .75rem;
    }

    .year-status-pill,
    .year-status-card__period,
    .year-status-card__semester {
        display: inline-flex;
        align-items: center;
        gap: .5rem;
        border-radius: 999px;
        white-space: nowrap;
    }

    .year-status-pill {
        padding: .3rem .75rem;
        border: 1px solid #a7f3d0;
        background: #ecfdf5;
        color: #047857;
        font-size: .8125rem;
        font-weight: 700;
    }

    .year-status-pill--inactive {
        border-color: #fde68a;
        background: #fffbeb;
        color: #a16207;
    }

    .year-status-pill__dot {
        width: .55rem;
        height: .55rem;
        border-radius: 50%;
        background: #34d399;
    }

    .year-status-pill--inactive .year-status-pill__dot {
        background: #fbbf24;
    }

    .year-status-card__separator,
    .year-status-card__metric-separator {
        color: #cbd5e1;
    }

    .year-status-card__period {
        padding: .35rem .65rem;
        border: 1px solid #e2e8f0;
        border-radius: .6rem;
        color: #334155;
        font-size: .8125rem;
    }

    .year-status-card__content {
        display: grid;
        grid-template-columns: minmax(0, 1fr) minmax(17rem, 18.5rem);
        align-items: center;
        gap: 2rem;
        padding-top: 1.5rem;
    }

    .year-status-card__heading {
        flex-wrap: wrap;
        gap: .75rem;
    }

    .year-status-card__heading h2,
    .year-status-card__empty-title {
        margin: 0;
        color: #111827;
        font-size: clamp(2rem, 4vw, 2.5rem);
        font-weight: 750;
        line-height: 1.15;
    }

    .year-status-card__semester {
        padding: .35rem .7rem;
        border: 1px solid #bfdbfe;
        background: #eff6ff;
        color: #1d4ed8;
        font-size: .8125rem;
        font-weight: 700;
    }

    .year-status-card__metrics {
        display: flex;
        align-items: center;
        flex-wrap: wrap;
        gap: .85rem;
        margin-top: 1rem;
        color: #475569;
    }

    .year-status-card__metric {
        gap: .45rem;
        white-space: nowrap;
    }

    .year-status-card__metric i {
        color: #2563eb;
    }

    .year-status-card__metric strong {
        color: #1e293b;
        font-weight: 700;
    }

    .year-status-card__action {
        padding: 1rem;
        border: 1px solid #e2e8f0;
        border-radius: .9rem;
        background: #f8fafc;
        text-align: center;
    }

    .year-status-card__action-button {
        display: inline-flex;
        align-items: center;
        justify-content: center;
        gap: .5rem;
        padding: .65rem 1rem;
        border-radius: .7rem;
        background: #111827;
        color: #fff;
        font-size: .875rem;
        font-weight: 700;
    }

    .year-status-card__action-button:hover,
    .year-status-card__action-button:focus {
        background: #1f2937;
        color: #fff;
    }

    @media (max-width: 767.98px) {
        .year-status-card {
            padding: 1.25rem;
        }

        .year-status-card__top {
            align-items: flex-start;
            flex-direction: column;
        }

        .year-status-card__content {
            grid-template-columns: 1fr;
            gap: 1.25rem;
        }

        .year-status-card__action {
            text-align: left;
        }

        .year-status-card__action form,
        .year-status-card__action-button {
            width: 100%;
        }
    }
</style>
@endpush

@section('content')

@php
    use App\Support\TableQuery;

    $tahunColumns = [
        'updated' => ['label' => 'Perubahan', 'width' => '100px'],
        'year' => ['label' => 'Tahun', 'locked' => true],
        'semester' => ['label' => 'Semester', 'width' => '150px'],
        'start' => ['label' => 'Tanggal Dimulai', 'width' => '150px'],
        'end' => ['label' => 'Tanggal Berakhir', 'width' => '150px'],
        'status' => ['label' => 'Status', 'width' => '150px'],
    ];

    $tahunChips = TableQuery::chips([
        ['name' => 'q', 'label' => 'Search', 'type' => 'search'],
    ]);
    $hasActiveFilter = TableQuery::hasActive(['q']);
@endphp

<x-table.page>
    <x-table.breadcrumb
        :items="[
            ['label' => 'Operator'],
            ['label' => 'Kelola Tahun Ajaran'],
        ]"
    />

    <x-table.page-header
        class="year-page-header"
        title="Manajemen Tahun Ajaran"
        description="Kelola siklus operasional, transisi semester, dan arsip periode akademik sekolah."
    >
        <x-slot:actions>
            <x-button.add
                :href="route('operator.tahun.create')"
                label="Tambah Tahun Ajaran"
            />
        </x-slot:actions>
    </x-table.page-header>

    <x-alert.flash key="success" type="success" />
    <x-alert.flash key="error" type="danger" />


    <section class="year-status-card mb-4" aria-label="Status tahun ajaran">
        <div class="year-status-card__top">
            <div class="year-status-card__state">
                @if($tahunAktif)
                    <span class="year-status-pill year-status-pill--active">
                        <span class="year-status-pill__dot"></span>
                        Aktif Berjalan
                    </span>
                    
                    <span class="text-muted">Periode Operasional Saat Ini</span>
                @else
                    <span class="year-status-pill year-status-pill--inactive">
                        <span class="year-status-pill__dot"></span>
                        Belum Aktif
                    </span>
                    <span class="year-status-card__separator">•</span>
                    <span class="text-muted">Tidak ada periode operasional saat ini</span>
                @endif
            </div>
            @if($tahunAktif)
                <span class="year-status-card__period">
                    <i class="bi bi-calendar3"></i>
                    {{ $tahunAktif->tahun }}  Semester {{ $tahunAktif->semester }}
                </span>
            @endif
        </div>

        <div class="year-status-card__content">
            <div class="year-status-card__overview">
                @if($tahunAktif)
                    <div class="year-status-card__heading">
                        <h2>{{ $tahunAktif->tahun }}</h2>
                        <span class="year-status-card__period">
                            Semester {{ $tahunAktif->semester }}
                        </span>
                    </div>
                    <p class="small text-muted mt-2 mb-0">          
                        <i class="bi bi-calendar3 me-1"></i>              
                        Mulai {{ $tahunAktif->tanggal_mulai?->format('d/m/Y') ?? 'belum tercatat' }}
                        - Berakhir saat beralih
                    </p>

                @else
                    <h2 class="year-status-card__empty-title">Belum ada tahun ajaran aktif</h2>
                    <p class="text-muted mb-0">Tambahkan atau aktifkan periode tahun ajaran untuk memulai operasional.</p>
                @endif
            </div>

            <div class="year-status-card__action py-3">
                @if($tahunAktif && $tahunAktif->semester === 'Ganjil')
                    <div class="fw-semibold">Semester ganjil sedang berjalan</div>
                    <div class="small text-muted mb-3">Siap beralih ke semester genap?</div>
                    <form method="POST" action="{{ route('operator.tahun.lanjutSemester') }}">
                        @csrf
                        <button class="btn year-status-card__action-button btn-confirm"
                            data-title="Lanjut ke Semester Genap"
                            data-message="Semester Ganjil akan ditutup dan Semester Genap pada tahun ajaran yang sama akan diaktifkan.

Penempatan siswa yang valid pada Semester Ganjil akan diteruskan ke Semester Genap dengan kelas dan rombel yang sama. Riwayat penempatan Semester Ganjil tetap tersimpan.

Jika terdapat penempatan siswa atau data kelas yang tidak valid, seluruh proses akan dibatalkan dan status semester tidak berubah.

Apakah Anda yakin ingin melanjutkan?"
                            data-confirm-text="Lanjutkan"
                            data-button="btn-danger">
                            Lanjut ke Semester Genap <i class="bi bi-arrow-right-circle"></i>
                        </button>
                    </form>
                @elseif($tahunAktif && $tahunAktif->semester === 'Genap')
                    <div class="fw-semibold">Semester genap sedang berjalan</div>
                    <div class="small text-muted mb-3">Penutupan dan kenaikan kelas akhir tahun</div>
                    @if(!$tahunTarget)
                        <div class="small text-warning mb-3">
                            Periode Ganjil tahun berikutnya belum dibuat.
                        </div>
                    @endif
                    <form method="POST" action="{{ route('operator.tahun.tutup') }}">
                        @csrf
                        <button class="btn year-status-card__action-button btn-confirm"
                            data-title="Penutupan Tahun Ajaran dan Kenaikan Kelas"
                            data-message="Semester Genap akan ditutup dan Semester Ganjil tahun ajaran berikutnya akan diaktifkan.

Struktur Tingkat I untuk angkatan baru dan tingkat lanjutan untuk angkatan yang sedang berjalan akan disiapkan otomatis. Hanya siswa dengan keputusan kenaikan yang telah disetujui yang akan dipindahkan. Siswa yang tinggal kelas atau belum memiliki keputusan tidak akan diberi penempatan otomatis; penempatan lama tetap tersimpan sebagai histori.

Jika terdapat keputusan atau kelas sumber yang tidak valid, seluruh proses akan dibatalkan dan status periode tidak berubah.

Apakah Anda yakin ingin melanjutkan?"
                            data-confirm-text="Ya, Tutup Tahun & Naikkan Kelas"
                            data-button="btn-danger">
                            Penutupan Tahun Ajaran<i class="bi bi-arrow-right-circle"></i>
                        </button>
                    </form>
                @else
                    <div class="fw-semibold mb-2">Aktifkan Tahun Ajaran</div>
                    <p class="small text-muted">Pilih periode berstatus draft untuk mulai menggunakannya.</p>
                    <form method="POST" action="" id="formAktifkan">
                        @csrf
                        <div class="d-flex gap-2">
                            <select name="tahun_id" class="form-select" required>
                                @foreach($tahun as $row)
                                    @if($row->status === 'draft')
                                        <option value="{{ $row->id }}">{{ $row->tahun }} - {{ $row->semester }}</option>
                                    @endif
                                @endforeach
                            </select>
                            <button class="btn btn-success">Aktifkan</button>
                        </div>
                    </form>
                @endif
            </div>
        </div>
    </section>

    <!-- 🔷 TABLE -->
    {{-- TABLE --}}
    <x-table.card
        title="Daftar Tahun Ajaran"
        subtitle="Seluruh Tahun Ajaran yang terdata pada sistem ini"
        :count="$tahun->total()"
        count-label="data"
    >
 
        <x-slot:toolbar>
            <x-table.toolbar
                table-id="dt-tahun-table"
                :action="route('operator.tahun.index')"
                :searchable="true"
                search-name="q"
                :search-value="request('q')"
                search-label="Cari tahun ajaran"
                search-placeholder="Cari tahun, semester, atau status..."
                :columns="$tahunColumns"
                :column-toggle="true"
                :refreshable="true"
                :refresh-url="request()->fullUrl()"
            />
        </x-slot:toolbar>

        <x-table.chips :criteria="$tahunChips" />

        <x-table.container
            id="dt-tahun-table"
            label="Daftar Tahun Ajaran"
            caption="Seluruh Tahun Ajaran yang terdata pada sistem ini"
            :columns="$tahunColumns"
        >
            <tbody id="tableTahun">
                @forelse($tahun as $row)
                    @php
                        $statusIcon = match ($row->status) {
                            'aktif' => 'bi-circle-fill',
                            'draft' => 'bi-pencil-square',                            
                            default => null,
                        };
                    @endphp
                    <tr>
                        <td data-dt-column="updated">                            
                            {{ $row->updated_at->format('d M Y') }}                            
                        </td>
                        <td data-dt-column="year">                            
                            {{ $row->tahun }}                            
                        </td>
                        <td data-dt-column="semester">
                            {{ $row->semester }}
                        </td>
                        <td class="dt-cell-tabular" data-dt-column="start">{{ $row->tanggal_mulai?->format('d/m/Y') ?? '—' }}</td>
                        <td class="dt-cell-tabular" data-dt-column="end">
                            {{ $row->tanggal_akhir?->format('d/m/Y') ?? ($row->status === 'aktif' ? 'Berjalan' : '—') }}
                        </td>
                        <td data-dt-column="status">
                            <x-table.status-badge
                                :status="$row->status"
                                :label="ucfirst($row->status)"
                                :icon="$statusIcon"
                            />
                        </td>
                    </tr>
                @empty
                    <x-table.empty
                        :colspan="count($tahunColumns)"
                        :filtered="$hasActiveFilter"
                        title="Belum ada data tahun ajaran"
                        description="Data tahun ajaran belum tersedia."
                        no-results-title="Tidak ada tahun ajaran yang cocok"
                        no-results-description="Ubah kata kunci pencarian, lalu coba lagi."
                    />
                @endforelse
            </tbody>
        </x-table.container>

        <div class="dt-pagination-wrap">
            <x-table.pagination :paginator="$tahun" :show-summary="true" />
        </div>
    </x-table.card>

</x-table.page>

<script>
const form = document.getElementById('formAktifkan');

if (form) {
    form.addEventListener('submit', function () {
        const select = form.querySelector('select');
        const id = select.value;
        form.action = `/operator/tahun/${id}/aktifkan`;
    });
}
</script>
@endsection