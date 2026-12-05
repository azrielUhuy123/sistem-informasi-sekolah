@extends('layouts.app')

@section('title', 'Rekapitulasi Absensi Bulanan')

@php
    $isWali = session('active_penugasan') === 'wali';
    $assignmentRoutePrefix = $isWali ? 'walikelas' : 'guru-bidang';
@endphp

@section('content')
<style>
    .attendance-recap-wrap {
        overflow: auto;
        max-height: 72vh;
        border: 1px solid #e6ebf0;
        border-radius: .5rem;
    }

    .dt-card .attendance-recap {
        min-width: max-content;
        margin-bottom: 0;
        font-size: .78rem;
    }

    .dt-card .attendance-recap th,
    .dt-card .attendance-recap td {
        min-width: 2rem;
        padding: .3rem .2rem;
        line-height: 1.25;
        text-align: center;
        vertical-align: middle;
    }

    .dt-card .attendance-recap tbody tr {
        height: 2.75rem;
    }

    .dt-card .attendance-recap thead {
        position: sticky;
        top: 0;
        z-index: 5;
    }

    .dt-card .attendance-recap thead th {
        background: #f8fafc;
        color: #475569;
        border-right: 1px solid #e9edf2;
        border-bottom: 1px solid #e6ebf0;
        
    }
    .dt-card .attendance-recap thead tr:first-child th {
        height: 2.1rem;
        font-size: .75rem;
        font-weight: 700;
    }
    .dt-card .attendance-recap thead tr + tr th {
        height: 1.8rem;
        font-size: .72rem;
    }

    .dt-card .attendance-recap thead tr:first-child .month-heading,
    .dt-card .attendance-recap thead tr + tr th:nth-child(4n) {
        border-right: 1px solid #d5dde6;
    }

    .dt-card .attendance-recap tbody td,
    .dt-card .attendance-recap tbody th {
        border-right: 1px solid #edf0f4;
        border-bottom: 1px solid #f1f3f6;
    }

    .attendance-recap .sticky-number,
    .attendance-recap .sticky-student {
        position: sticky;
        z-index: 2;
        background: #fff;
    }

    .dt-card .attendance-recap .sticky-number {
        left: 0;
        min-width: 2.5rem;
    }

    .dt-card .attendance-recap .sticky-student {
        left: 2.5rem;
        min-width: 12rem;
        text-align: left;        
    }

    .attendance-recap thead .sticky-number,
    .attendance-recap thead .sticky-student {
        z-index: 6;
        background: #f4f7fa;
    }
    
    .attendance-recap .day-weekend {
        background: #f1f4f7;
        color: #788493;
    }

    .attendance-cell {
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
    .attendance-cell--hadir { color: #18745a; background: #eff8f4; }
    .attendance-cell--izin { color: #42627c; background: #f1f6fa; }    
    .attendance-cell--alpha { color: #96565d; background: #faf2f3; }
    .attendance-cell--sakit { color: #42627c; background: #f1f6fa; }


    .attendance-legend {
        display: flex;
        flex-wrap: wrap;
        gap: .4rem .75rem;
        align-items: center;
        color: #596575;
        font-size: .8rem;
    }

    .attendance-legend__item {
        display: inline-flex;
        gap: .3rem;
        align-items: center;
    }

    .attendance-legend__key {
        display: inline-flex;
        width: 1.25rem;
        height: 1.25rem;
        align-items: center;
        justify-content: center;
        border-radius: .25rem;
        font-size: .7rem;
        font-weight: 700;
    }

    .attendance-date--holiday {
        color: #a3333d !important;
        background: #fff0f1 !important;
    }
    
    .day-holiday {
        color: #a3333d !important;
        background: #fff0f1 !important;
    }

    @media (max-width: 767.98px) {
        .attendance-recap .sticky-student { min-width: 10rem; }
        .attendance-recap th, .attendance-recap td { min-width: 2.2rem; }
    }
</style>

<x-table.page>
    <x-table.breadcrumb
        :items="[
            ['label' => $isWali ? 'Wali Kelas' : 'Guru Bidang'],
            ['label' => 'Rekapitulasi Absensi'],
            ['label' => 'Rekapitulasi Bulanan'],
        ]"
    />

    <x-table.page-header
        title="Rekapitulasi Absensi"
        description="Pantau dan perbarui kehadiran siswa berdasarkan kelas, mata pelajaran, dan periode."
    />

    <x-alert.flash key="success" type="success" />
    <x-alert.flash key="error" type="danger" />

    <x-table.card
        title="Rekapitulasi Bulanan"
        subtitle="{{ $selected?->kelas?->nama_kelas_label ?? 'Kelas belum dipilih' }} · {{ $selected?->mapel?->nama_mapel ?? 'Mata pelajaran belum dipilih' }} · {{ $monthLabel }}"
        :count="$siswaCount"
        count-label="siswa"
    >
        <x-slot:headerActions>
            <nav class="dt-employee-navigation" aria-label="Navigasi rekapitulasi absensi">
                <a
                    href="{{ route($assignmentRoutePrefix . '.absensi.rekap-bulanan') }}"
                    class="dt-employee-navigation__link is-active"
                    aria-current="page"
                >Bulanan</a>
                <a
                    href="{{ route($assignmentRoutePrefix . '.absensi.rekap-semester', request()->except('page')) }}"
                    class="dt-employee-navigation__link"
                >Semester</a>
            </nav>
        </x-slot:headerActions>

        <x-slot:toolbar>
            <x-table.toolbar
                table-id="dt-rekap-bulanan"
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
                    <label class="visually-hidden" for="rekap-kelas">Kelas</label>
                    <select
                        id="rekap-kelas"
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

                    <label class="visually-hidden" for="rekap-mapel">Mata Pelajaran</label>
                    <select
                        id="rekap-mapel"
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

                    <label class="visually-hidden" for="rekap-period">Bulan dan tahun</label>
                    <select
                        id="rekap-period"
                        name="period"
                        class="form-select dt-toolbar__control"
                        style="width: 11rem"
                        aria-label="Pilih bulan dan tahun"
                        onchange="this.form.submit()"
                        {{ empty($periodOptions) ? 'disabled' : '' }}
                    >
                        @foreach ($periodOptions as $periodOption)
                            <option value="{{ $periodOption }}" @selected($period === $periodOption)>
                                {{ \Carbon\Carbon::createFromFormat('Y-m', $periodOption)->locale('id')->translatedFormat('F Y') }}
                            </option>
                        @endforeach
                        @if (empty($periodOptions))
                            <option value="">Tahun ajaran tidak tersedia</option>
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
                                    href="{{ route($assignmentRoutePrefix . '.absensi.rekap-bulanan.export.pdf', request()->except('page')) }}"
                                ><i class="bi bi-file-earmark-pdf me-2" aria-hidden="true"></i>PDF</a>
                            </li>
                            <li>
                                <a
                                    class="dropdown-item"
                                    href="{{ route($assignmentRoutePrefix . '.absensi.rekap-bulanan.export.excel', request()->except('page')) }}"
                                ><i class="bi bi-file-earmark-spreadsheet me-2" aria-hidden="true"></i>Excel</a>
                            </li>
                        </ul>
                    </div>
                </x-slot:afterColumnControls>
            </x-table.toolbar>
        </x-slot:toolbar>

        <x-table.chips :criteria="$filterCriteria" />

        <div class="attendance-legend mb-2" aria-label="Keterangan status absensi">
            <strong class="fw-semibold">Keterangan:</strong>
            <span class="attendance-legend__item"><span class="attendance-legend__key attendance-cell--hadir">H</span> Hadir</span>
            <span class="attendance-legend__item"><span class="attendance-legend__key attendance-cell--sakit">S</span> Sakit</span>
            <span class="attendance-legend__item"><span class="attendance-legend__key attendance-cell--izin">I</span> Izin</span>
            <span class="attendance-legend__item"><span class="attendance-legend__key attendance-cell--alpha">A</span> Alpa</span>
            <span class="attendance-legend__item"><span class="attendance-legend__key day-holiday">L</span> Libur</span>
            <span class="small text-muted">Persentase = hadir ÷ pertemuan terjadwal pada hari efektif.</span>
        </div>

        <x-table.container
            id="dt-rekap-bulanan"
            label="Matriks rekapitulasi absensi bulanan"
            caption="Status absensi per pertemuan dan total kehadiran setiap siswa"
            class="attendance-recap table-sm"
            style="min-width: 90rem"
            :scroll-hint="$selected ? 'Geser tabel ke samping untuk melihat tanggal dan ringkasan.' : ''"
        >
            <x-slot:head>
                <tr>
                    <th class="sticky-number">No</th>
                    <th class="sticky-student">Nama &amp; NIS</th>
                    @for ($day = 1; $day <= $jumlahHari; $day++)
                        @php
                            $date = \Carbon\Carbon::create($tahun, $bulan, $day)->locale('id');
                        @endphp
                        <th
                            @class([
                                'attendance-date--holiday' => !empty($holidays[$day]),
                                'day-weekend' => $date->isWeekend(),
                            ])
                            @if (!empty($holidays[$day])) title="{{ $holidays[$day] }}" @endif
                        >
                            <span class="d-block small">{{ strtoupper($date->translatedFormat('D')) }}</span>
                            <span class="fw-semibold">{{ $day }}</span>
                        </th>
                    @endfor
                    <th> <span class="attendance-legend__key">H</span> </th>
                    <th> <span class="attendance-legend__key">I</span> </th>
                    <th> <span class="attendance-legend__key">S</span> </th>
                    <th> <span class="attendance-legend__key">A</span> </th>
                    <th class="fw-semibold">%</th>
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
                        @for ($day = 1; $day <= $jumlahHari; $day++)
                            @php
                                $dayData = $row['days'][$day];
                            @endphp
                            <td @class(['day-holiday' => $dayData['holiday']])>
                                @if ($dayData['holiday'])
                                    <span class="attendance-cell day-holiday" title="{{ $dayData['holiday'] }}">L</span>
                                @elseif (count($dayData['sessions']) > 0)
                                    @php
                                        $sessionPayload = collect($dayData['sessions'])->map(fn ($session) => [
                                            'jadwal_id' => $session['jadwal']->id,
                                            'label' => 'Jam ke-' . ($session['jadwal']->jamPelajaran?->jam_ke ?? '-')
                                                . ' (' . substr((string) $session['jadwal']->jamPelajaran?->mulai, 0, 5)
                                                . '–' . substr((string) $session['jadwal']->jamPelajaran?->selesai, 0, 5) . ')',
                                            'status' => $session['absensi']?->status,
                                            'keterangan' => $session['absensi']?->keterangan,
                                        ])->values();
                                        $cellStatuses = $sessionPayload->map(fn ($session) => $session['status'] ? strtoupper(substr($session['status'], 0, 1)) : '·')->implode(' ');
                                        $firstStatus = $dayData['sessions'][0]['absensi']?->status;
                                        $statusClass = match ($firstStatus) {
                                            'hadir' => 'attendance-cell--hadir',
                                            'izin' => 'attendance-cell--izin',
                                            'sakit' => 'attendance-cell--sakit',
                                            'alpha' => 'attendance-cell--alpha',
                                            default => '',
                                        };
                                    @endphp
                                    <button
                                        type="button"
                                        class="attendance-cell {{ $statusClass }}"
                                        data-bs-toggle="modal"
                                        data-bs-target="#modalEditAbsensi"
                                        data-student="{{ $row['siswa']?->nama ?? '-' }}"
                                        data-nis="{{ $row['siswa']?->nis ?? '-' }}"
                                        data-siswa-id="{{ $row['siswa']?->id }}"
                                        data-date="{{ sprintf('%04d-%02d-%02d', $tahun, $bulan, $day) }}"
                                        data-sessions='@json($sessionPayload)'
                                        aria-label="Ubah absensi {{ $row['siswa']?->nama }} tanggal {{ $day }}"
                                    >{{ $cellStatuses }}</button>
                                @else
                                    <span class="text-muted">—</span>
                                @endif
                            </td>
                        @endfor
                        <td> <span class="attendance-legend__key attendance-cell--hadir">{{ $row['hadir'] }}</span> </td>
                        <td> <span class="attendance-legend__key attendance-cell--izin">{{ $row['izin'] }}</span> </td>
                        <td> <span class="attendance-legend__key attendance-cell--sakit">{{ $row['sakit'] }}</span> </td>
                        <td> <span class="attendance-legend__key attendance-cell--alpha">{{ $row['alpha'] }}</span> </td>
                        <td> <span class="fw-semibold">{{ $row['percentage'] === null ? '—' : $row['percentage'] . '%' }}</span> </td>
                    </tr>
                @empty
                    <x-table.empty
                        :colspan="$jumlahHari + 7"
                        :title="$selected ? 'Tidak ada siswa yang cocok' : 'Pilih jadwal yang tersedia'"
                        :description="$selected
                            ? 'Ubah pencarian atau periksa kembali penempatan siswa aktif pada kelas ini.'
                            : 'Tidak ada kombinasi kelas dan mata pelajaran yang dapat ditampilkan.'"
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

<div class="modal fade" id="modalEditAbsensi" tabindex="-1" aria-labelledby="modalEditAbsensiLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form
            class="modal-content"
            method="POST"
            action="{{ route($assignmentRoutePrefix . '.absensi.rekap-bulanan.update') }}"
        >
            @csrf
            @method('PATCH')
            <input type="hidden" name="jadwal_id" id="modal-jadwal-id">
            <input type="hidden" name="siswa_id" id="modal-siswa-id">
            <input type="hidden" name="kelas_id" value="{{ $kelasId }}">
            <input type="hidden" name="mapel_id" value="{{ $mapelId }}">
            <input type="hidden" name="tanggal" id="modal-tanggal">
            <input type="hidden" name="period" value="{{ $period }}">
            <input type="hidden" name="search" value="{{ $search }}">

            <div class="modal-header">
                <div>
                    <h5 class="modal-title fw-bold" id="modalEditAbsensiLabel">Ubah Absensi</h5>
                    <div class="small text-muted" id="modal-siswa-meta"></div>
                    <div class="small text-primary" id="modal-tanggal-label"></div>
                </div>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <div class="mb-3 d-none" id="modal-jadwal-wrapper">
                    <label class="form-label fw-semibold" for="modal-jadwal-select">Pilih jadwal</label>
                    <select class="form-select" id="modal-jadwal-select"></select>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-semibold" for="modal-status">Status Kehadiran</label>
                    <select class="form-select" name="status" id="modal-status" required>
                        <option value="">Pilih status</option>
                        <option value="hadir">H — Hadir</option>
                        <option value="sakit">S — Sakit</option>
                        <option value="izin">I — Izin</option>
                        <option value="alpha">A — Alpa</option>
                    </select>
                </div>
                <div>
                    <label class="form-label fw-semibold" for="modal-keterangan">Catatan / Keterangan (Opsional)</label>
                    <textarea class="form-control" name="keterangan" id="modal-keterangan" rows="3" maxlength="1000"></textarea>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Batal</button>
                <button type="submit" class="btn btn-primary">
                    <i class="bi bi-save me-1" aria-hidden="true"></i>Simpan Perubahan
                </button>
            </div>
        </form>
    </div>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const modal = document.getElementById('modalEditAbsensi');
        if (!modal) return;

        const scheduleSelect = document.getElementById('modal-jadwal-select');
        const scheduleWrapper = document.getElementById('modal-jadwal-wrapper');
        const scheduleIdInput = document.getElementById('modal-jadwal-id');
        const statusInput = document.getElementById('modal-status');
        const noteInput = document.getElementById('modal-keterangan');
        const studentIdInput = document.getElementById('modal-siswa-id');
        const dateInput = document.getElementById('modal-tanggal');
        let sessions = [];

        function loadSession(index) {
            const session = sessions[index];
            if (!session) return;
            scheduleIdInput.value = session.jadwal_id;
            statusInput.value = session.status || '';
            noteInput.value = session.keterangan || '';
        }

        modal.addEventListener('show.bs.modal', function (event) {
            const trigger = event.relatedTarget;
            if (!trigger) return;

            sessions = JSON.parse(trigger.dataset.sessions || '[]');
            studentIdInput.value = trigger.dataset.siswaId || '';
            dateInput.value = trigger.dataset.date || '';
            document.getElementById('modal-siswa-meta').textContent =
                `${trigger.dataset.student || '-'} · NIS ${trigger.dataset.nis || '-'}`;
            document.getElementById('modal-tanggal-label').textContent =
                new Intl.DateTimeFormat('id-ID', { dateStyle: 'long' }).format(new Date(`${trigger.dataset.date}T00:00:00`));

            scheduleSelect.replaceChildren();
            sessions.forEach((session, index) => {
                const option = document.createElement('option');
                option.value = String(index);
                option.textContent = session.label;
                scheduleSelect.append(option);
            });
            scheduleWrapper.classList.toggle('d-none', sessions.length <= 1);
            scheduleSelect.onchange = function () {
                loadSession(Number(scheduleSelect.value));
            };
            loadSession(0);
        });
    });
</script>
@endsection
