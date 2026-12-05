@extends('layouts.app')

@section('title', 'Kelas Saya')

@php
    $isWali = $viewMode === 'wali';
    $ratingLabels = \App\Models\PerkembanganSiswa::LABEL_PERKEMBANGAN;
@endphp

@section('content')
<x-table.page>
    <x-table.breadcrumb
        :items="[
            ['label' => $isWali ? 'Wali Kelas' : 'Guru Bidang'],
            ['label' => 'Kelas'],
            ['label' => 'Kelas Saya'],
        ]"
    />

    <x-table.page-header
        title="Kelas Saya"
        :description="$isWali
            ? 'Pantau kehadiran, nilai, dan perkembangan siswa di kelas wali Anda.'
            : 'Pantau kehadiran, nilai pada mata pelajaran yang diampu, dan perkembangan siswa.'"
    />

    <x-alert.flash key="success" type="success" />
    <x-alert.flash key="error" type="danger" />

    <x-table.card
        title="Daftar Siswa Kelas {{ $kelas?->nama_kelas_label ?? 'Ajar' }}"
        subtitle="Kehadiran dan nilai dihitung dari data tahun ajaran aktif."
        :count="$penempatan->total()"
        count-label="siswa"
    >
        <x-slot:toolbar>
            <x-table.toolbar
                table-id="dt-kelas-saya"
                :action="request()->url()"
                :searchable="true"
                search-name="search"
                :search-value="$search"
                search-label="Cari siswa atau wali murid"
                search-placeholder="Cari nama, NIS, NISN, atau kontak wali..."
                :filter-groups="$filterGroups"
                filter-label="Filter"
                :columns="$columns"
                :column-toggle="true"
                :refreshable="true"
                :refresh-url="request()->fullUrl()"
            />
        </x-slot:toolbar>

        <x-table.chips :criteria="$filterCriteria" />

        <x-table.container
            id="dt-kelas-saya"
            label="Daftar siswa kelas"
            caption="Data identitas, kehadiran, nilai, dan perkembangan siswa"
            :columns="$columns"
            :fixed="true"
            min-width="98rem"
        >
            <tbody>
                @forelse ($penempatan as $item)
                    @php
                        $student = $item->siswa;
                        $development = $item->perkembangan;
                        $rating = $development?->label_perkembangan;
                        $ratingLabel = $ratingLabels[$rating] ?? 'Belum ditentukan';
                        $modalId = 'development-detail-' . $item->id;
                    @endphp
                    <tr>
                        <td class="dt-cell-tabular" data-dt-column="attendance_number">
                            {{ $penempatan->firstItem() + $loop->index }}
                        </td>
                        <th scope="row" data-dt-column="student">
                            <x-table.identity :name="$student->nama ?? '-'" />
                            
                            @unless ($isWali)
                                <small class="d-block text-muted">{{ $item->kelas?->nama_kelas_label ?? '-' }}</small>
                            @endunless
                        </th>
                        <td class="dt-cell-tabular" data-dt-column="nis">
                            {{ $student->nis ?: '-' }}
                        </td>
                        <td class="dt-cell-tabular" data-dt-column="nisn">
                            {{ $student->nisn ?: '-' }}
                        </td>
                        <td data-dt-column="gender">
                            @if ($student->jenis_kelamin === 'L')
                                Laki-laki
                            @elseif ($student->jenis_kelamin === 'P')
                                Perempuan
                            @else
                                -
                            @endif
                        </td>
                        <td data-dt-column="guardian">
                            <div class="fw-semibold">{{ $student->nama_wali ?: '-' }}</div>
                            @if (filled($student->telepon_wali))
                                <a class="small text-muted text-decoration-none" href="tel:{{ $student->telepon_wali }}">
                                    <i class="bi bi-telephone me-1" aria-hidden="true"></i>{{ $student->telepon_wali }}
                                </a>
                            @else
                                <small class="text-muted">Kontak belum tersedia</small>
                            @endif
                        </td>
                        <td class="dt-cell-tabular" data-dt-column="attendance">
                            {{ is_null($item->persentase_kehadiran) ? '-' : $item->persentase_kehadiran . '%' }}
                        </td>
                        <td class="dt-cell-tabular" data-dt-column="grade_average">
                            {{ is_null($item->rata_rata_nilai) ? '-' : number_format((float) $item->rata_rata_nilai, 2) }}
                        </td>
                        <td data-dt-column="development">
                            <button
                                type="button"
                                class="btn btn-sm btn-outline-secondary dt-btn-detail"
                                data-bs-toggle="modal"
                                data-bs-target="#{{ $modalId }}"
                                aria-label="Lihat perkembangan {{ $student->nama }}"
                            >                                
                                {{ $ratingLabel }}
                            </button>
                        </td>
                        <td data-dt-column="action">
                            <x-table.actions label="Aksi untuk {{ $student->nama }}">
                                    @if ($isWali)
                                        <li>
                                            <a class="dropdown-item" href="{{ route('walikelas.kelas-saya.show', $student->id) }}">
                                                <i class="bi bi-eye me-2" aria-hidden="true"></i>Detail siswa
                                            </a>
                                        </li>
                                        <li>
                                            <a class="dropdown-item" href="{{ route('walikelas.raport.show', $student->id) }}">
                                                <i class="bi bi-journal-richtext me-2" aria-hidden="true"></i>Rapor
                                            </a>
                                        </li>
                                        <li>
                                            <a class="dropdown-item" href="{{ route('walikelas.perkembangan.index') }}">
                                                <i class="bi bi-pencil-square me-2" aria-hidden="true"></i>Kelola perkembangan
                                            </a>
                                        </li>
                                    @else
                                        <li>
                                            <a class="dropdown-item" href="{{ route('guru-bidang.perkembangan.index', ['kelas_id' => $item->kelas_id]) }}">
                                                <i class="bi bi-journal-text me-2" aria-hidden="true"></i>Lihat perkembangan
                                            </a>
                                        </li>
                                    @endif
                            </x-table.actions>
                        </td>
                    </tr>
                @empty
                    <x-table.empty
                        :colspan="count($columns)"
                        :filtered="$hasActiveFilter"
                        title="Belum ada siswa pada kelas ini"
                        description="Siswa aktif pada tahun ajaran ini akan tampil di sini."
                        no-results-title="Tidak ada siswa yang cocok"
                        no-results-description="Ubah kata kunci atau filter, lalu coba lagi."
                    />
                @endforelse
            </tbody>
        </x-table.container>

        @foreach ($penempatan as $item)
            @php
                $student = $item->siswa;
                $development = $item->perkembangan;
                $rating = $development?->label_perkembangan;
                $modalId = 'development-detail-' . $item->id;
            @endphp
            <div class="modal fade" id="{{ $modalId }}" tabindex="-1" aria-labelledby="{{ $modalId }}-title" aria-hidden="true">
                <div class="modal-dialog modal-lg modal-dialog-scrollable">
                    <div class="modal-content border-0 rounded-4">
                        <div class="modal-header">
                            <div>
                                <h2 class="modal-title fs-5 fw-bold" id="{{ $modalId }}-title">{{ $student->nama }}</h2>
                                <p class="text-muted small mb-0">Detail perkembangan siswa</p>
                            </div>
                            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                        </div>
                        <div class="modal-body">
                            <div class="mb-4">
                                <div class="small text-muted mb-1">Status Perkembangan</div>
                                @if ($rating && isset($ratingLabels[$rating]))
                                    <span class="badge rounded-pill text-bg-primary">{{ $ratingLabels[$rating] }}</span>
                                @else
                                    <span class="badge rounded-pill text-bg-secondary">Belum ditentukan</span>
                                @endif
                            </div>
                            @if ($isWali)
                                <div class="row g-3">
                                    @foreach ([
                                        'karakter' => 'Karakter',
                                        'sosial' => 'Sosial',
                                        'disiplin' => 'Disiplin',
                                        'kebersihan' => 'Kebersihan',
                                        'catatan' => 'Catatan Umum',
                                    ] as $field => $label)
                                        <div class="{{ $field === 'catatan' ? 'col-12' : 'col-md-6' }}">
                                            <h3 class="fs-6 fw-semibold">{{ $label }}</h3>
                                            <p class="mb-0 text-muted" style="white-space: pre-line">{{ filled($development?->{$field}) ? $development->{$field} : 'Belum ada catatan.' }}</p>
                                        </div>
                                    @endforeach
                                </div>
                            @else
                                <p class="small text-muted mb-0">Guru Bidang dapat melihat rating perkembangan, sedangkan catatan rinci dikelola oleh Wali Kelas.</p>
                            @endif
                        </div>
                        <div class="modal-footer">
                            @if ($isWali)
                                <a class="btn btn-primary" href="{{ route('walikelas.perkembangan.index') }}">
                                    <i class="bi bi-pencil-square me-1" aria-hidden="true"></i>Kelola perkembangan
                                </a>
                            @endif
                            <button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">Tutup</button>
                        </div>
                    </div>
                </div>
            </div>
        @endforeach

        <div class="dt-pagination-wrap">
            <x-table.pagination :paginator="$penempatan" :show-summary="true" />
        </div>
    </x-table.card>
</x-table.page>
@endsection
