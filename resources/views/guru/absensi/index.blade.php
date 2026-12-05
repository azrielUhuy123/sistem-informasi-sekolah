@extends('layouts.app')

@section('title', 'Absensi')

@php
    $isWali = session('active_penugasan') === 'wali';
    $assignmentRoutePrefix = $isWali ? 'walikelas' : 'guru-bidang';
    $totalSiswa = $jadwal ? $penempatan->total() : 0;
    $columns = [
        'select' => ['label' => '', 'width' => '3.25rem', 'locked' => true],
        'number' => ['label' => 'No', 'width' => '4.5rem'],
        'student' => ['label' => 'Nama & NIS', 'locked' => true],
        'time' => ['label' => 'Waktu', 'width' => '7rem'],
        'updated' => ['label' => 'Terakhir diperbarui', 'width' => '12rem'],
        'status' => ['label' => 'Status', 'width' => '9rem'],
    ];
@endphp

@section('content')
<x-table.page>
    <x-table.breadcrumb
        :items="[
            ['label' => $isWali ? 'Wali Kelas' : 'Guru Bidang'],
            ['label' => 'Kelas'],
            ['label' => 'Absensi'],
        ]"
    />

    <x-table.page-header
        title="Absensi Kelas"
        description="Kelola kehadiran siswa berdasarkan jadwal mengajar hari ini."
    />

    <x-alert.flash key="success" type="success" />
    <x-alert.flash key="error" type="danger" />

    <x-table.card
        title="Daftar Kehadiran Siswa"
        :subtitle="$jadwal
            ? $jadwal->kelas->nama_kelas_label . ' · ' . $jadwal->mapel->nama_mapel . ' · Jam ke-' . $jadwal->jamPelajaran->jam_ke
            : 'Pilih jadwal mengajar hari ini untuk melihat daftar siswa.'"
        :count="$totalSiswa"
        count-label="siswa"
    >
        <x-slot:toolbar>
            <x-table.toolbar
                table-id="dt-guru-absensi"
                :action="request()->url()"
                :searchable="true"
                search-name="search"
                :search-value="$search"
                search-label="Cari nama atau NIS siswa"
                search-placeholder="Cari nama atau NIS siswa..."
                :filters="false"
                :column-toggle="false"
                :refreshable="false"
            >
                <x-slot:controls>
                    <div class="d-flex flex-wrap align-items-center gap-2">
                        <label class="visually-hidden" for="absensi-jadwal">Filter jadwal</label>
                        <select
                            id="absensi-jadwal"
                            name="jadwal_id"
                            class="form-select dt-toolbar__control"
                            style="width: 18rem"
                            aria-label="Filter jadwal mengajar"
                            onchange="this.form.submit()"
                            {{ $jadwals->isEmpty() ? 'disabled' : '' }}
                        >
                            @forelse ($jadwals as $item)
                                <option value="{{ $item->id }}" @selected((int) $jadwalId === (int) $item->id)>
                                    {{ $item->kelas->nama_kelas_label }}
                                    · {{ $item->mapel->nama_mapel }}
                                    · Jam ke-{{ $item->jamPelajaran->jam_ke }}
                                </option>
                            @empty
                                <option value="">Tidak ada jadwal hari ini</option>
                            @endforelse
                        </select>

                        <label class="visually-hidden" for="absensi-tanggal">Tanggal absensi</label>
                        
                    </div>
                    @if ($penempatan->isNotEmpty())
                        
                        <button type="submit" class="btn btn-primary dt-toolbar__button">
                            <i class="bi bi-save me-1" aria-hidden="true"></i>
                            Simpan Absensi
                        </button>
                        
                    @endif
                </x-slot:controls>
            </x-table.toolbar>
        </x-slot:toolbar>

        <x-table.chips
            :criteria="$filterCriteria"
            :clearable="filled($search) || request()->filled('jadwal_id')"
            :clear-all-values="['tanggal' => $today]"
        />

        @if ($jadwal)
            <form
                id="attendanceForm"
                action="{{ route($assignmentRoutePrefix . '.absensi.store') }}"
                method="POST"
            >
                @csrf
                <input type="hidden" name="jadwal_id" value="{{ $jadwal->id }}">
                <input type="hidden" name="kelas_id" value="{{ $jadwal->kelas_id }}">
                <input type="hidden" name="tanggal" value="{{ $today }}">

                @if ($penempatan->isNotEmpty())
                    <div class="dt-bulk-bar mb-3">
                        <div id="attendanceSelectedBar" class="dt-bulk-bar__selection d-none">
                            <div class="dt-bulk-bar__actions">
                                <label class="visually-hidden" for="attendanceBulkStatus">Status untuk siswa terpilih</label>
                                <select
                                    id="attendanceBulkStatus"
                                    class="form-select dt-toolbar__control"
                                    style="width: 11rem"
                                >
                                    <option value="">Pilih status</option>
                                    <option value="hadir">Hadir</option>
                                    <option value="sakit">Sakit</option>
                                    <option value="izin">Izin</option>
                                    <option value="alpha">Alpha</option>
                                </select>
                                <button
                                    id="applyAttendanceStatus"
                                    type="button"
                                    class="btn btn-primary dt-toolbar__button"
                                    disabled
                                >
                                    Terapkan
                                </button>
                            </div>                            
                            <span id="attendanceSelectedCount">0</span>                            
                            <div id="attendanceSelectedChips" class="dt-selection-chips" aria-live="polite"></div>
                            <button
                                id="clearAttendanceSelection"
                                type="button"
                                class="dt-selection-chips__clear"
                            >
                                Kosongkan pilihan
                            </button>
                        </div>
                    </div>
                @endif

                <x-table.container
                    id="dt-guru-absensi"
                    label="Daftar kehadiran siswa"
                    caption="Status absensi siswa pada jadwal yang dipilih"
                    :columns="$columns"
                    :fixed="true"
                    min-width="54rem"
                >
                    <x-slot:head>
                        <tr>
                            <x-table.heading column="select" align="center">
                                <input
                                    id="attendanceSelectAll"
                                    class="form-check-input"
                                    type="checkbox"
                                    aria-label="Pilih semua siswa pada halaman ini"
                                    @disabled($penempatan->isEmpty())
                                >
                            </x-table.heading>
                            <x-table.heading column="number">No</x-table.heading>
                            <x-table.heading column="student">Nama &amp; NIS</x-table.heading>
                            <x-table.heading column="time">Waktu</x-table.heading>
                            <x-table.heading column="updated">Terakhir diperbarui</x-table.heading>
                            <x-table.heading column="status">Status</x-table.heading>
                        </tr>
                    </x-slot:head>

                    <tbody>
                        @forelse ($penempatan as $index => $item)
                            @php
                                $student = $item->siswa;
                                $absen = $absensiBySiswa->get($item->siswa_id);
                                $status = $absen?->status ?? 'hadir';
                                $statusClass = match ($status) {
                                    'hadir' => 'bg-success-subtle text-success',
                                    'izin' => 'bg-warning-subtle text-warning-emphasis',
                                    'sakit' => 'bg-info-subtle text-info-emphasis',
                                    default => 'bg-danger-subtle text-danger',
                                };
                            @endphp
                            <tr>
                                <td class="text-center" data-dt-column="select">
                                    <input
                                        type="checkbox"
                                        class="form-check-input attendance-student-checkbox"
                                        value="{{ $item->siswa_id }}"
                                        aria-label="Pilih {{ $student?->nama ?? 'siswa' }}"
                                        data-student-name="{{ $student?->nama ?? '-' }}"
                                    >
                                </td>
                                <td class="dt-cell-tabular" data-dt-column="number">
                                    {{ $penempatan->firstItem() + $index }}
                                </td>
                                <th scope="row" data-dt-column="student">
                                    <x-table.identity
                                        :name="$student?->nama ?? '-'"
                                        :meta="'NIS: ' . ($student?->nis ?? '-')"
                                    />
                                </th>
                                <td class="dt-cell-tabular" data-dt-column="time">
                                    {{ $absen?->created_at?->format('H:i') ?? '—' }}
                                </td>
                                <td class="dt-cell-tabular" data-dt-column="updated">
                                    {{ $absen?->updated_at?->translatedFormat('d M Y H:i') ?? '—' }}
                                </td>
                                <td data-dt-column="status">
                                    <input
                                        type="hidden"
                                        name="absensi[{{ $item->siswa_id }}][status]"
                                        value="{{ $status }}"
                                        class="attendance-status-input"
                                    >
                                    <span class="badge rounded-pill px-3 py-2 attendance-status-badge {{ $statusClass }}">
                                        {{ ucfirst($status) }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <x-table.empty
                                :colspan="count($columns)"
                                :filtered="filled($search)"
                                title="Belum ada siswa pada jadwal ini"
                                description="Tidak ditemukan siswa aktif pada kelas untuk jadwal yang dipilih."
                                no-results-title="Siswa tidak ditemukan"
                                no-results-description="Coba kata kunci nama atau NIS yang berbeda."
                            />
                        @endforelse
                    </tbody>
                </x-table.container>

                <div class="dt-pagination-wrap mt-3">
                    <x-table.pagination :paginator="$penempatan" :show-summary="true" />
                </div>                
            </form>

            @if ($penempatan->isNotEmpty())
                <script>
                    (() => {
                        const form = document.getElementById('attendanceForm');
                        const selectAll = document.getElementById('attendanceSelectAll');
                        const checkboxes = [...form.querySelectorAll('.attendance-student-checkbox')];
                        const selectedBar = document.getElementById('attendanceSelectedBar');
                        const selectedCount = document.getElementById('attendanceSelectedCount');
                        const selectedChips = document.getElementById('attendanceSelectedChips');
                        const statusSelect = document.getElementById('attendanceBulkStatus');
                        const applyButton = document.getElementById('applyAttendanceStatus');
                        const clearButton = document.getElementById('clearAttendanceSelection');
                        const statusClasses = {
                            hadir: 'bg-success-subtle text-success',
                            sakit: 'bg-info-subtle text-info-emphasis',
                            izin: 'bg-warning-subtle text-warning-emphasis',
                            alpha: 'bg-danger-subtle text-danger',
                        };

                        const selectedCheckboxes = () => checkboxes.filter((checkbox) => checkbox.checked);

                        const renderSelection = () => {
                            const selected = selectedCheckboxes();
                            selectedCount.textContent = String(selected.length);
                            selectedBar.classList.toggle('d-none', selected.length === 0);
                            applyButton.disabled = selected.length === 0 || !statusSelect.value;
                            selectAll.checked = checkboxes.length > 0 && selected.length === checkboxes.length;
                            selectAll.indeterminate = selected.length > 0 && selected.length < checkboxes.length;

                            selectedChips.replaceChildren();
                            selected.slice(0, 5).forEach((checkbox) => {
                                const chip = document.createElement('span');
                                chip.className = 'dt-selection-chip';
                                chip.textContent = checkbox.dataset.studentName || 'Siswa';
                                selectedChips.appendChild(chip);
                            });

                            if (selected.length > 5) {
                                const remaining = document.createElement('span');
                                remaining.className = 'small text-muted align-self-center';
                                remaining.textContent = `+${selected.length - 5} lainnya`;
                                selectedChips.appendChild(remaining);
                            }
                        };

                        selectAll.addEventListener('change', () => {
                            checkboxes.forEach((checkbox) => {
                                checkbox.checked = selectAll.checked;
                            });
                            renderSelection();
                        });

                        checkboxes.forEach((checkbox) => {
                            checkbox.addEventListener('change', renderSelection);
                        });

                        statusSelect.addEventListener('change', renderSelection);

                        applyButton.addEventListener('click', () => {
                            const status = statusSelect.value;
                            if (!status || !statusClasses[status]) return;

                            selectedCheckboxes().forEach((checkbox) => {
                                const row = checkbox.closest('tr');
                                const input = row.querySelector('.attendance-status-input');
                                const badge = row.querySelector('.attendance-status-badge');

                                input.value = status;
                                badge.className = `badge rounded-pill px-3 py-2 attendance-status-badge ${statusClasses[status]}`;
                                badge.textContent = status.charAt(0).toUpperCase() + status.slice(1);
                            });
                        });

                        clearButton.addEventListener('click', () => {
                            checkboxes.forEach((checkbox) => {
                                checkbox.checked = false;
                            });
                            statusSelect.value = '';
                            renderSelection();
                        });

                        renderSelection();
                    })();
                </script>
            @endif
        @else
            <div class="card border-0 bg-light rounded-4">
                <div class="card-body text-center py-5 px-4">
                    <i class="bi bi-calendar-x display-5 text-secondary" aria-hidden="true"></i>
                    <h5 class="fw-bold mt-3 mb-2">Tidak Ada Jadwal Mengajar Hari Ini</h5>
                    <p class="text-muted mb-4">
                        Absensi harian hanya tersedia jika ada jadwal mengajar yang disetujui untuk hari ini.
                    </p>
                    <a
                        href="{{ route($assignmentRoutePrefix . '.absensi.rekap-bulanan') }}"
                        class="btn btn-outline-primary rounded-3"
                    >
                        <i class="bi bi-calendar-week me-1" aria-hidden="true"></i>
                        Buka Rekap Bulanan
                    </a>
                </div>
            </div>
        @endif
    </x-table.card>
</x-table.page>
@endsection
