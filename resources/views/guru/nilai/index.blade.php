@extends('layouts.app')

@section('title', 'Nilai')

@php
    $isWali = isset($waliKelas);
    $assignmentRoutePrefix = session('active_penugasan') === 'wali' ? 'walikelas' : 'guru-bidang';
    $totalSiswa = $penempatan->count();
    $selectedClass = $kelas ?? null;
    $columns = [
        'number' => ['label' => 'No', 'width' => '4.5rem'],
        'student' => ['label' => 'Nama & NIS', 'locked' => true],
        'attendance' => ['label' => 'Kehadiran', 'width' => '9rem'],
        'homework' => ['label' => 'Tugas', 'width' => '10rem'],
        'midterm' => ['label' => 'UTS', 'width' => '10rem'],
        'final' => ['label' => 'UAS', 'width' => '10rem'],
    ];
    $hasSelection = filled($selectedClass?->id ?? ($kelasId ?? null)) && filled($mapelId);
    $selectedClassId = $kelasId ?? $selectedClass?->id;
    $selectedSubject = $mapels->firstWhere('id', $mapelId);
@endphp

@section('content')
<x-table.page>
    <x-table.breadcrumb
        :items="[
            ['label' => $isWali ? 'Wali Kelas' : 'Guru Bidang'],
            ['label' => 'Kelas'],
            ['label' => 'Manajemen Nilai'],
        ]"
    />

    <x-table.page-header
        title="Manajemen Nilai"
        description="Kelola nilai tugas, UTS, dan UAS siswa berdasarkan kelas dan mata pelajaran."
    />

    <x-alert.flash key="success" type="success" />
    <x-alert.flash key="error" type="danger" />

    <x-table.card
        title="Daftar Nilai Siswa"
        subtitle="{{ $selectedClass?->nama_kelas_label ?? '-' }}{{ $selectedSubject ? ' - ' . $selectedSubject->nama_mapel : '' }}"
        :count="$totalSiswa"
        count-label="siswa"
    >
        <x-slot:toolbar>
            <x-table.toolbar
                table-id="dt-guru-nilai"
                :action="request()->url()"
                :searchable="true"
                search-name="search"
                :search-value="$search"
                search-label="Cari nama atau NIS siswa"
                search-placeholder="Cari nama atau NIS siswa..."
                :filters="true"
                :columns="$columns"
                :column-toggle="true"
                :refreshable="true"
                :refresh-url="request()->fullUrl()"
            >
                <div class="d-flex flex-wrap flex-lg-nowrap align-items-center gap-2">
                    @unless ($isWali)
                        <label class="visually-hidden" for="nilai-kelas">Kelas</label>
                        <select
                            id="nilai-kelas"
                            name="kelas_id"
                            class="form-select dt-toolbar__control"
                            style="width: 12rem"
                            aria-label="Pilih kelas"
                            onchange="this.form.elements.mapel_id.value = ''; this.form.submit()"
                        >
                            <option value="">Pilih Kelas</option>
                            @foreach ($kelasList as $kelasOption)
                                <option value="{{ $kelasOption->id }}" @selected((string) $selectedClassId === (string) $kelasOption->id)>
                                    {{ $kelasOption->nama_kelas_label }}
                                </option>
                            @endforeach
                        </select>
                    @endunless

                    <label class="visually-hidden" for="nilai-mapel">Mata Pelajaran</label>
                    <select
                        id="nilai-mapel"
                        name="mapel_id"
                        class="form-select dt-toolbar__control"
                        style="width: 12rem"
                        aria-label="Pilih mata pelajaran"
                        onchange="this.form.submit()"
                    >
                        <option value="">Pilih Mata Pelajaran</option>
                        @foreach ($mapels as $mapelOption)
                            <option value="{{ $mapelOption->id }}" @selected((string) $mapelId === (string) $mapelOption->id)>
                                {{ $mapelOption->nama_mapel }}
                            </option>
                        @endforeach
                    </select>
                </div>
            </x-table.toolbar>
        </x-slot:toolbar>

        <x-table.chips :criteria="$filterCriteria" />

        @if ($penempatan->isNotEmpty())
            <form action="{{ route($assignmentRoutePrefix . '.nilai.store') }}" method="POST">
                @csrf
                <input type="hidden" name="kelas_id" value="{{ $selectedClassId }}">
                <input type="hidden" name="mapel_id" value="{{ $mapelId }}">

                <x-table.container
                    id="dt-guru-nilai"
                    label="Daftar nilai siswa"
                    caption="Kehadiran dan nilai siswa untuk kelas dan mata pelajaran terpilih"
                    :columns="$columns"
                    :fixed="true"
                    min-width="58rem"
                >
                    <tbody>
                        @foreach ($penempatan as $index => $item)
                            @php
                                $persentase = $item->persentase_kehadiran;
                                $attendanceStatus = $persentase >= 90
                                    ? 'success'
                                    : ($persentase >= 75 ? 'warning' : 'danger');
                            @endphp
                            <tr>
                                <td class="dt-cell-tabular" data-dt-column="number">
                                    {{ $index + 1 }}
                                </td>
                                <th scope="row" data-dt-column="student">
                                    <x-table.identity
                                        :name="$item->siswa?->nama ?? '-'"
                                        :meta="'NIS: ' . ($item->siswa?->nis ?? '-')"
                                    />
                                </th>
                                <td data-dt-column="attendance">                                    
                                    {{ $persentase }}%                                    
                                </td>
                                <td data-dt-column="homework">
                                    <label class="visually-hidden" for="nilai-{{ $item->siswa_id }}-tugas">
                                        Nilai tugas {{ $item->siswa?->nama }}
                                    </label>
                                    <input
                                        id="nilai-{{ $item->siswa_id }}-tugas"
                                        type="number"
                                        name="nilai[{{ $item->siswa_id }}][tugas]"
                                        class="form-control text-center"
                                        min="0"
                                        max="100"
                                        value="{{ $item->nilai_existing->nilai_tugas ?? '' }}"
                                    >
                                </td>
                                <td data-dt-column="midterm">
                                    <label class="visually-hidden" for="nilai-{{ $item->siswa_id }}-uts">
                                        Nilai UTS {{ $item->siswa?->nama }}
                                    </label>
                                    <input
                                        id="nilai-{{ $item->siswa_id }}-uts"
                                        type="number"
                                        name="nilai[{{ $item->siswa_id }}][uts]"
                                        class="form-control text-center"
                                        min="0"
                                        max="100"
                                        value="{{ $item->nilai_existing->nilai_uts ?? '' }}"
                                    >
                                </td>
                                <td data-dt-column="final">
                                    <label class="visually-hidden" for="nilai-{{ $item->siswa_id }}-uas">
                                        Nilai UAS {{ $item->siswa?->nama }}
                                    </label>
                                    <input
                                        id="nilai-{{ $item->siswa_id }}-uas"
                                        type="number"
                                        name="nilai[{{ $item->siswa_id }}][uas]"
                                        class="form-control text-center"
                                        min="0"
                                        max="100"
                                        value="{{ $item->nilai_existing->nilai_uas ?? '' }}"
                                    >
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </x-table.container>

                <div class="d-flex justify-content-end pt-3">
                    <button type="submit" class="btn btn-primary dt-toolbar__button">
                        <i class="bi bi-save me-1" aria-hidden="true"></i>
                        Simpan Nilai
                    </button>
                </div>
            </form>
        @else
            <x-table.container
                id="dt-guru-nilai"
                label="Daftar nilai siswa"
                caption="Daftar nilai siswa pada kelas dan mata pelajaran terpilih"
                :columns="$columns"
                :fixed="true"
                min-width="58rem"
            >
                <tbody>
                    <x-table.empty
                        :colspan="count($columns)"
                        :filtered="$hasActiveFilter"
                        :title="$hasSelection ? 'Belum ada siswa pada kelas ini' : 'Pilih kelas dan mata pelajaran'"
                        :description="$hasSelection
                            ? 'Belum ada siswa aktif untuk ditampilkan pada pilihan ini.'
                            : ($isWali
                                ? 'Pilih mata pelajaran terlebih dahulu untuk menampilkan daftar nilai.'
                                : 'Pilih kelas dan mata pelajaran terlebih dahulu untuk menampilkan daftar nilai.')"
                        no-results-title="Tidak ada siswa pada pilihan ini"
                        no-results-description="Periksa kembali kelas dan mata pelajaran yang dipilih."
                    />
                </tbody>
            </x-table.container>
        @endif
    </x-table.card>
</x-table.page>
@endsection
