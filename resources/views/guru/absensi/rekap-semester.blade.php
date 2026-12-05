@extends('layouts.app')

@section('title', 'Rekapitulasi Absensi Semester')

@php
    $isWali = session('active_penugasan') === 'wali';
    $assignmentRoutePrefix = $isWali ? 'walikelas' : 'guru-bidang';
@endphp

@section('content')
<style>
    .semester-recap-wrap {
        overflow: auto;
        max-height: 72vh;
        border: 1px solid #e6ebf0;
        border-radius: .5rem;
    }

    .dt-card .semester-recap {
        min-width: max-content;
        margin-bottom: 0;
        font-size: .78rem;
    }

    .dt-card .semester-recap th,
    .dt-card .semester-recap td {
        min-width: 2rem;
        padding: .3rem .2rem;
        line-height: 1.25;
        text-align: center;
        vertical-align: middle;
    }

    .dt-card .semester-recap tbody tr {
        height: 2.75rem;
    }

    .dt-card .semester-recap thead {
        position: sticky;
        top: 0;
        z-index: 5;
    }

    .dt-card .semester-recap thead th {
        background: #f8fafc;
        color: #475569;
        border-right: 1px solid #e9edf2;
        border-bottom: 1px solid #e6ebf0;
    }

    .dt-card .semester-recap thead tr:first-child th {
        height: 2.1rem;
        font-size: .75rem;
        font-weight: 700;
    }

    .dt-card .semester-recap thead tr + tr th {
        height: 1.8rem;
        font-size: .72rem;
    }

    .dt-card .semester-recap thead tr:first-child .month-heading,
    .dt-card .semester-recap thead tr + tr th:nth-child(4n) {
        border-right: 1px solid #d5dde6;
    }

    .dt-card .semester-recap tbody td,
    .dt-card .semester-recap tbody th {
        border-right: 1px solid #edf0f4;
        border-bottom: 1px solid #f1f3f6;
    }

    .dt-card .semester-recap tbody tr > :nth-child(4n + 2) {
        border-right: 1px solid #d5dde6;
    }

    .semester-recap .sticky-number,
    .semester-recap .sticky-student {
        position: sticky;
        z-index: 2;
        background: #fff;
    }

    .dt-card .semester-recap .sticky-number {
        left: 0;
        min-width: 2.5rem;
    }

    .dt-card .semester-recap .sticky-student {
        left: 2.5rem;
        min-width: 12rem;
        text-align: left;
    }

    .semester-recap thead .sticky-number,
    .semester-recap thead .sticky-student {
        z-index: 6;
        background: #f8fafc;
    }

    .dt-card .semester-recap .month-heading {
        min-width: 8rem;
        white-space: nowrap;
    }

    .dt-card .semester-recap .status-heading {
        min-width: 2rem;
    }

    .dt-card .semester-recap .summary-heading {
        min-width: 2.1rem;
        background: #f3f6f8;
    }

    .dt-card .semester-recap .summary-heading--percentage {
        min-width: 3rem;
    }

    .dt-card .semester-recap thead .summary-heading--start {
        border-left: 1px solid #d5dde6;
    }

    .dt-card .semester-recap tbody .summary-start {
        border-left: 1px solid #d5dde6;
    }

    .semester-attendance-count {
        display: inline-flex;
        min-width: 1.65rem;
        min-height: 1.55rem;
        align-items: center;
        justify-content: center;
        padding: .1rem .25rem;
        border: 0;
        border-radius: .25rem;
        font-size: .75rem;
        font-weight: 600;
        font-variant-numeric: tabular-nums;
    }    

    .semester-attendance-count--hadir { color: #18745a; background: #eff8f4; }
    .semester-attendance-count--sakit { color: #42627c; background: #f1f6fa; }
    .semester-attendance-count--izin { color: #695b83; background: #f6f3f9; }
    .semester-attendance-count--alpha { color: #96565d; background: #faf2f3; }

    .semester-recap-legend {
        display: flex;
        flex-wrap: wrap;
        gap: .4rem .75rem;
        align-items: center;
        color: #596575;
        font-size: .8rem;
    }

    .semester-recap-legend__item {
        display: inline-flex;
        gap: .3rem;
        align-items: center;
    }

    .semester-recap-legend__key {
        display: inline-flex;
        width: 1.25rem;
        height: 1.25rem;
        align-items: center;
        justify-content: center;
        border-radius: .25rem;
        font-size: .7rem;
        font-weight: 700;
    }

    .semester-detail-status {
        min-height: 4rem;
        border: 1px solid #e8edf2;
        border-radius: .5rem;
    }

    .semester-detail-status--hadir { color: #18745a; background: #f3f8f5; }
    .semester-detail-status--sakit { color: #42627c; background: #f4f7fa; }
    .semester-detail-status--izin { color: #695b83; background: #f7f5f9; }
    .semester-detail-status--alpha { color: #96565d; background: #faf4f4; }

    .semester-detail-status small {
        color: #64748b;
    }

    @media (max-width: 767.98px) {
        .dt-card .semester-recap .sticky-student { min-width: 9.5rem; }
        .dt-card .semester-recap th,
        .dt-card .semester-recap td { min-width: 1.85rem; }
        .dt-card .semester-recap .month-heading { min-width: 7.4rem; }
    }
</style>

<x-table.page>
    <x-table.breadcrumb
        :items="[
            ['label' => $isWali ? 'Wali Kelas' : 'Guru Bidang'],
            ['label' => 'Rekapitulasi Absensi'],
            ['label' => 'Rekapitulasi Semester'],
        ]"
    />

    <x-table.page-header
        title="Rekapitulasi Absensi"
        description="Pantau ringkasan kehadiran siswa per bulan dalam semester."
    />

    <x-alert.flash key="success" type="success" />
    <x-alert.flash key="error" type="danger" />

    <x-table.card
        title="Rekapitulasi Semester"
        subtitle="{{ $selected?->kelas?->nama_kelas_label ?? 'Kelas belum dipilih' }} · {{ $selected?->mapel?->nama_mapel ?? 'Mata pelajaran belum dipilih' }} · {{ $semesterLabel }} {{ $semesterYear ?? '' }}"
        :count="$siswaCount"
        count-label="siswa"
    >
        <x-slot:headerActions>
            <nav class="dt-employee-navigation" aria-label="Navigasi rekapitulasi absensi">
                <a
                    href="{{ route($assignmentRoutePrefix . '.absensi.rekap-bulanan', request()->except('page', 'semester')) }}"
                    class="dt-employee-navigation__link"
                >Bulanan</a>
                <a
                    href="{{ route($assignmentRoutePrefix . '.absensi.rekap-semester', request()->except('page')) }}"
                    class="dt-employee-navigation__link is-active"
                    aria-current="page"
                >Semester</a>
            </nav>
        </x-slot:headerActions>

        <x-slot:toolbar>
            <x-table.toolbar
                table-id="dt-rekap-semester"
                :action="request()->url()"
                :searchable="true"
                search-name="search"
                :search-value="$search"
                search-label="Cari siswa"
                search-placeholder="Cari nama, NIS, atau NISN..."
                :filters="true"
                :column-toggle="false"
                :refreshable="false"
            >
                <div class="d-flex flex-wrap align-items-center gap-2">
                    <label class="visually-hidden" for="semester-kelas">Kelas</label>
                    <select
                        id="semester-kelas"
                        name="kelas_id"
                        class="form-select dt-toolbar__control"
                        style="width: 10rem"
                        aria-label="Pilih kelas"
                        onchange="this.form.elements.mapel_id.value = ''; this.form.submit()"
                    >
                        @foreach ($kelasList as $kelasOption)
                            <option value="{{ $kelasOption->id }}" @selected((int) $kelasId === (int) $kelasOption->id)>
                                {{ $kelasOption->nama_kelas_label }}
                            </option>
                        @endforeach
                        @if ($kelasList->isEmpty())
                            <option value="">Tidak ada kelas</option>
                        @endif
                    </select>

                    <label class="visually-hidden" for="semester-mapel">Mata Pelajaran</label>
                    <select
                        id="semester-mapel"
                        name="mapel_id"
                        class="form-select dt-toolbar__control"
                        style="width: 12rem"
                        aria-label="Pilih mata pelajaran"
                        onchange="this.form.submit()"
                        {{ $mapels->isEmpty() ? 'disabled' : '' }}
                    >
                        @foreach ($mapels as $mapelOption)
                            <option value="{{ $mapelOption->id }}" @selected((int) $mapelId === (int) $mapelOption->id)>
                                {{ $mapelOption->nama_mapel }}
                            </option>
                        @endforeach
                        @if ($mapels->isEmpty())
                            <option value="">Tidak ada mata pelajaran</option>
                        @endif
                    </select>

                    <label class="visually-hidden" for="rekap-semester">Semester</label>
                    <select
                        id="rekap-semester"
                        name="semester"
                        class="form-select dt-toolbar__control"
                        style="width: 11rem"
                        aria-label="Pilih semester"
                        onchange="this.form.submit()"
                        {{ empty($semesterOptions) ? 'disabled' : '' }}
                    >
                        @foreach ($semesterOptions as $semesterValue => $semesterOptionLabel)
                            <option value="{{ $semesterValue }}" @selected($semester === $semesterValue)>
                                {{ $semesterOptionLabel }}
                            </option>
                        @endforeach
                        @if (empty($semesterOptions))
                            <option value="">Semester tidak tersedia</option>
                        @endif
                    </select>
                </div>

                <x-slot:afterColumnControls>
                    <div class="dropdown">
                        <button
                            class="btn btn-outline-secondary dt-toolbar__button dropdown-toggle"
                            type="button"
                            data-bs-toggle="dropdown"
                            aria-expanded="false"
                        >
                            <i class="bi bi-download me-1" aria-hidden="true"></i>
                            Export
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li>
                                <a
                                    class="dropdown-item"
                                    href="{{ route($assignmentRoutePrefix . '.absensi.rekap-semester.export.pdf', request()->except('page')) }}"
                                ><i class="bi bi-file-earmark-pdf me-2" aria-hidden="true"></i>PDF</a>
                            </li>
                            <li>
                                <a
                                    class="dropdown-item"
                                    href="{{ route($assignmentRoutePrefix . '.absensi.rekap-semester.export.excel', request()->except('page')) }}"
                                ><i class="bi bi-file-earmark-spreadsheet me-2" aria-hidden="true"></i>Excel</a>
                            </li>
                        </ul>
                    </div>
                </x-slot:afterColumnControls>
            </x-table.toolbar>
        </x-slot:toolbar>

        <x-table.chips :criteria="$filterCriteria" />

        <div class="semester-recap-legend mb-2" aria-label="Keterangan status absensi">
            <strong class="fw-semibold">Keterangan:</strong>
            <span class="semester-recap-legend__item"><span class="semester-recap-legend__key semester-attendance-count--hadir">H</span> Hadir</span>
            <span class="semester-recap-legend__item"><span class="semester-recap-legend__key semester-attendance-count--sakit">S</span> Sakit</span>
            <span class="semester-recap-legend__item"><span class="semester-recap-legend__key semester-attendance-count--izin">I</span> Izin</span>
            <span class="semester-recap-legend__item"><span class="semester-recap-legend__key semester-attendance-count--alpha">A</span> Alpha</span>
            <span class="small text-muted">Persentase = hadir ÷ pertemuan terjadwal pada hari efektif.</span>
        </div>

        @php
            $monthlyRecapUrls = [];
            foreach ($months as $month) {
                $monthlyRecapUrls[$month['period']] = route($assignmentRoutePrefix . '.absensi.rekap-bulanan', array_filter([
                    'kelas_id' => $kelasId,
                    'mapel_id' => $mapelId,
                    'period' => $month['period'],
                    'search' => $search ?: null,
                ]));
            }
        @endphp

        <x-table.container
            id="dt-rekap-semester"
            label="Matriks rekapitulasi absensi semester"
            caption="Jumlah status absensi siswa per bulan dan semester"
            class="semester-recap table-sm"
            :scroll-hint="$selected ? 'Geser tabel ke samping untuk melihat bulan lainnya.' : ''"
        >
            <x-slot:head>
                <tr>
                    <th class="sticky-number" rowspan="2">No</th>
                    <th class="sticky-student" rowspan="2">Nama &amp; NIS</th>
                    @foreach ($months as $month)
                        <th class="month-heading" colspan="4" title="{{ $month['effective_days'] }} hari efektif, {{ $month['holiday_count'] }} hari libur nasional">
                            {{ strtoupper($month['label']) }} ({{ $month['effective_days'] }} Hari)
                        </th>
                    @endforeach
                    <th class="summary-heading summary-heading--start" rowspan="2">H</th>
                    <th class="summary-heading" rowspan="2">I</th>
                    <th class="summary-heading" rowspan="2">S</th>
                    <th class="summary-heading" rowspan="2">A</th>
                    <th class="fw-semibold" rowspan="2">%</th>
                </tr>
                <tr>
                    @foreach ($months as $month)
                        <th class="status-heading">H</th>
                        <th class="status-heading">S</th>
                        <th class="status-heading">I</th>
                        <th class="status-heading">A</th>
                    @endforeach
                </tr>
            </x-slot:head>

            <tbody>
                @forelse ($rekap as $index => $row)
                    <tr>
                        <td class="sticky-number">{{ ($penempatan->firstItem() ?? 1) + $index }}</td>
                        <th scope="row" class="sticky-student">
                            <div class="fw-semibold">{{ $row['siswa']?->nama ?? '-' }}</div>
                            <small class="text-muted">NIS: {{ $row['siswa']?->nis ?? '-' }}</small>
                        </th>
                        @foreach ($months as $month)
                            @php
                                $counts = $row['months'][$month['period']];
                                $detailUrl = $monthlyRecapUrls[$month['period']];
                            @endphp
                            @foreach ([
                                'hadir' => ['letter' => 'H', 'label' => 'Hadir', 'class' => 'hadir'],
                                'sakit' => ['letter' => 'S', 'label' => 'Sakit', 'class' => 'sakit'],
                                'izin' => ['letter' => 'I', 'label' => 'Izin', 'class' => 'izin'],
                                'alpha' => ['letter' => 'A', 'label' => 'Alpha', 'class' => 'alpha'],
                            ] as $status => $config)
                                <td>
                                    <button
                                        type="button"
                                        class="semester-attendance-count semester-attendance-count--{{ $config['class'] }}"
                                        data-bs-toggle="modal"
                                        data-bs-target="#modalRincianSemester"
                                        data-student="{{ $row['siswa']?->nama ?? '-' }}"
                                        data-nis="{{ $row['siswa']?->nis ?? '-' }}"
                                        data-month-label="{{ $month['full_label'] }}"
                                        data-month-short="{{ strtoupper($month['label']) }}"
                                        data-hadir="{{ $counts['hadir'] }}"
                                        data-sakit="{{ $counts['sakit'] }}"
                                        data-izin="{{ $counts['izin'] }}"
                                        data-alpha="{{ $counts['alpha'] }}"
                                        data-effective-days="{{ $month['effective_days'] }}"
                                        data-holiday-count="{{ $month['holiday_count'] }}"
                                        data-month-url="{{ $detailUrl }}"
                                        aria-label="Lihat rincian {{ $month['full_label'] }} {{ $config['label'] }} {{ $row['siswa']?->nama ?? '' }}"
                                    >{{ $counts[$status] }}</button>
                                </td>
                            @endforeach
                        @endforeach
                        @foreach ([
                            'hadir' => 'hadir',
                            'izin' => 'izin',
                            'sakit' => 'sakit',
                            'alpha' => 'alpha',
                        ] as $status)
                            <td @class(['summary-start' => $loop->first])>
                                <span class="semester-attendance-count semester-attendance-count--{{ $status }}">
                                    {{ $row['totals'][$status] }}
                                </span>
                            </td>
                        @endforeach
                        <td>
                            <span class="semester-attendance-count semester-attendance-total--percentage">
                                {{ $row['percentage'] === null ? '—' : number_format($row['percentage'], 1) . '%' }}
                            </span>
                        </td>
                    </tr>
                @empty
                    <x-table.empty
                        :colspan="7 + count($months) * 4"
                        :title="$selected ? 'Tidak ada siswa yang cocok' : 'Pilih jadwal yang tersedia'"
                        :description="$selected
                            ? 'Ubah pencarian atau periksa kembali penempatan siswa aktif pada kelas ini.'
                            : 'Tidak ada kombinasi kelas dan mata pelajaran untuk semester ini.'"
                        no-results-title="Siswa tidak ditemukan"
                        no-results-description="Coba kata kunci nama, NIS, atau NISN yang berbeda."
                    />
                @endforelse
            </tbody>
        </x-table.container>

        @if ($penempatan instanceof \Illuminate\Contracts\Pagination\Paginator)
            <div class="dt-pagination-wrap">
                <x-table.pagination :paginator="$penempatan" :show-summary="true" />
            </div>
        @endif
    </x-table.card>
</x-table.page>

<div class="modal fade" id="modalRincianSemester" tabindex="-1" aria-labelledby="modalRincianSemesterLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow rounded-4">
            <div class="modal-header border-0 pb-2">
                <div>
                    <div class="small fw-bold text-primary text-uppercase" id="semester-detail-month"></div>
                    <h5 class="modal-title fw-bold mt-1" id="modalRincianSemesterLabel"></h5>
                    <div class="small text-muted" id="semester-detail-nis"></div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body pt-2">
                <div class="row g-2 text-center mb-3">
                    <div class="col-6 col-sm-3">
                        <div class="semester-detail-status semester-detail-status--hadir p-2">
                            <div class="fw-bold fs-5" id="semester-detail-hadir">0</div>
                            <small>Hadir</small>
                        </div>
                    </div>
                    <div class="col-6 col-sm-3">
                        <div class="semester-detail-status semester-detail-status--sakit p-2">
                            <div class="fw-bold fs-5" id="semester-detail-sakit">0</div>
                            <small>Sakit</small>
                        </div>
                    </div>
                    <div class="col-6 col-sm-3">
                        <div class="semester-detail-status semester-detail-status--izin p-2">
                            <div class="fw-bold fs-5" id="semester-detail-izin">0</div>
                            <small>Izin</small>
                        </div>
                    </div>
                    <div class="col-6 col-sm-3">
                        <div class="semester-detail-status semester-detail-status--alpha p-2">
                            <div class="fw-bold fs-5" id="semester-detail-alpha">0</div>
                            <small>Alpha</small>
                        </div>
                    </div>
                </div>

                <div class="rounded-3 border bg-light-subtle p-3 small mb-3">
                    <span class="text-muted">Hari Efektif / Libur Nasional:</span>
                    <strong class="ms-1" id="semester-detail-days"></strong>
                </div>

                <a href="#" class="btn btn-primary w-100 rounded-3 fw-semibold" id="semester-detail-link">
                    Lihat di Rekap Bulanan <i class="bi bi-arrow-right ms-1" aria-hidden="true"></i>
                </a>
            </div>
        </div>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const modal = document.getElementById('modalRincianSemester');
        if (!modal) return;

        modal.addEventListener('show.bs.modal', function (event) {
            const trigger = event.relatedTarget;
            if (!trigger) return;

            document.getElementById('semester-detail-month').textContent =
                `RINCIAN BULAN ${trigger.dataset.monthLabel || ''}`.trim();
            document.getElementById('modalRincianSemesterLabel').textContent =
                trigger.dataset.student || '-';
            document.getElementById('semester-detail-nis').textContent =
                `NIS ${trigger.dataset.nis || '-'}`;
            document.getElementById('semester-detail-hadir').textContent = trigger.dataset.hadir || '0';
            document.getElementById('semester-detail-sakit').textContent = trigger.dataset.sakit || '0';
            document.getElementById('semester-detail-izin').textContent = trigger.dataset.izin || '0';
            document.getElementById('semester-detail-alpha').textContent = trigger.dataset.alpha || '0';
            document.getElementById('semester-detail-days').textContent =
                `${trigger.dataset.effectiveDays || '0'} Hari Efektif • ${trigger.dataset.holidayCount || '0'} Hari Libur Nasional`;
            document.getElementById('semester-detail-link').href = trigger.dataset.monthUrl || '#';
        });
    });
</script>
@endsection
