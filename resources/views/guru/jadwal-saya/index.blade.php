@extends('layouts.app')

@section('title', 'Jadwal Saya')
@php
    $isWali = request()->routeIs('walikelas.*');
    $assignmentRoutePrefix = $isWali ? 'walikelas' : 'guru-bidang';
    $selectedClass = $pengampu->firstWhere('kelas_id', $selectedKelas);
    $selectedSubject = $pengampu
        ->where('kelas_id', $selectedKelas)
        ->firstWhere('mata_pelajaran_id', $selectedMapel);
@endphp

@section('content')
<x-table.page>
    <x-table.breadcrumb
        :items="[
            ['label' => $isWali ? 'Wali Kelas' : 'Guru Bidang'],
            ['label' => 'Jadwal'],
            ['label' => 'Jadwal Saya'],
        ]"
    />

    <x-table.page-header
        title="Jadwal Saya"
        description="Atur jadwal pelajaran kelas yang Anda ampu dan kirimkan untuk ditinjau."
    />

    <x-alert.flash key="success" type="success" />
    <x-alert.flash key="error" type="danger" />

    <x-table.card
        title="Jadwal Mingguan"
        subtitle="{{ $selectedClass?->kelas?->nama_kelas_label ?? 'Kelas belum dipilih' }} · {{ $selectedSubject?->mapel?->nama_mapel ?? 'Mata pelajaran belum dipilih' }}"
    >
        <x-slot:toolbar>
            <x-table.toolbar
                table-id="dt-jadwal-saya"
                :action="request()->url()"
                :filters="true"
                :column-toggle="false"
                :refreshable="false"
            >
                <x-slot:searchControl>
                    <div class="d-flex align-items-center gap-2 text-nowrap">
                        <span class="small text-muted">Total Jam Pelajaran</span>
                        {{ $totalJP }} / {{ $maxJP }}
                    </div>
                </x-slot:searchControl>

                <div class="d-flex flex-wrap flex-lg-nowrap align-items-center gap-2">
                    <label class="visually-hidden" for="jadwal-kelas">Pilih kelas</label>
                    <select
                        id="jadwal-kelas"
                        name="kelas_id"
                        class="form-select dt-toolbar__control"
                        style="width: 12rem"
                        aria-label="Pilih kelas"
                        onchange="this.form.elements.mapel_id.value = ''; this.form.submit()"
                    >
                        <option value="">Pilih Kelas</option>
                        @foreach ($pengampu->unique('kelas_id') as $item)
                            @if ($item->kelas)
                                <option value="{{ $item->kelas_id }}" @selected((string) $selectedKelas === (string) $item->kelas_id)>
                                    {{ $item->kelas->nama_kelas_label }}{{ isset($item->sumber) && $item->sumber === 'wali_kelas' ? ' (Wali Kelas)' : '' }}
                                </option>
                            @endif
                        @endforeach
                        @if ($pengampu->isEmpty())
                            <option value="" disabled>Tidak ada kelas</option>
                        @endif
                    </select>

                    <label class="visually-hidden" for="jadwal-mapel">Pilih mata pelajaran</label>
                    <select
                        id="jadwal-mapel"
                        name="mapel_id"
                        class="form-select dt-toolbar__control"
                        style="width: 13rem"
                        aria-label="Pilih mata pelajaran"
                        onchange="this.form.submit()"
                        {{ $pengampu->where('kelas_id', $selectedKelas)->isEmpty() ? 'disabled' : '' }}
                    >
                        <option value="">Pilih Mata Pelajaran</option>
                        @foreach ($pengampu->where('kelas_id', $selectedKelas)->unique('mata_pelajaran_id') as $item)
                            @if ($item->mapel)
                                @php
                                    $jp = $jpTracker[$item->mata_pelajaran_id] ?? null;
                                @endphp
                                <option value="{{ $item->mata_pelajaran_id }}" @selected((string) $selectedMapel === (string) $item->mata_pelajaran_id)>
                                    {{ $item->mapel->nama_mapel }}@if ($jp) ({{ $jp['current'] }}/{{ $jp['target'] }})@endif
                                </option>
                            @endif
                        @endforeach
                        @if ($pengampu->where('kelas_id', $selectedKelas)->isEmpty())
                            <option value="" disabled>Tidak ada mata pelajaran</option>
                        @endif
                    </select>

                    <button
                        type="submit"
                        form="jadwal-saya-submit-form"
                        class="btn btn-primary dt-toolbar__button text-nowrap"
                        @disabled(!($selectedKelas && $selectedMapel))
                        onclick="return confirm('Submit seluruh draft jadwal?')"
                    >
                        <i class="bi bi-send me-1" aria-hidden="true"></i>
                        Kirim Jadwal
                    </button>
                </div>
            </x-table.toolbar>
        </x-slot:toolbar>

        @if ($selectedKelas && $selectedMapel)
            <form
                id="jadwal-saya-submit-form"
                method="POST"
                action="{{ route($assignmentRoutePrefix . '.jadwal-saya.submit') }}"
                class="d-none"
            >
                @csrf
                <input type="hidden" name="kelas_id" value="{{ $selectedKelas }}">
            </form>
        @endif

        <x-table.container
            id="dt-jadwal-saya"
            label="Jadwal pelajaran mingguan"
            caption="Jadwal pelajaran berdasarkan hari dan jam"
            class="text-center mb-0"
            min-width="59rem"
        >
            <x-slot:head>
                <tr class="table-header">
                    <th>Jam</th>
                    @foreach ($haris as $hari)
                        <th>{{ $hari->nama }}</th>
                    @endforeach
                </tr>
            </x-slot:head>
            <tbody>
                        @foreach ($jams as $jam)
                            <tr>
                                {{-- JAM --}}
                                <td class="bg-light fw-semibold">                                    
                                    Jam {{ $jam->jam_ke }}
                                    
                                    <br>
                                    <small>
                                        {{ substr($jam->mulai, 0, 5) }}
                                        -
                                        {{ substr($jam->selesai, 0, 5) }}
                                    </small>
                                </td>
                                {{-- SLOT --}}
                                @foreach ($haris as $hari)
                                    @php
                                        $item = $jadwals[
                                            $hari->id
                                        ][
                                            $jam->id
                                        ] ?? null;
                                    @endphp
                                    <td style="min-width:140px;">
                                        {{-- ADA JADWAL --}}
                                        @if($item && (int) $item->guru_id !== $guruId)
                                            <div class="rounded-4 py-2 px-4 bg-light text-muted">
                                                Slot terisi
                                            </div>
                                        @elseif($item)
                                            @php
                                                $statusStyle = match ($item->status) {
                                                    'approved' => [
                                                        'bg'   => '#dff3e8',
                                                        'text' => '#157347',
                                                    ],
                                                    'rejected' => [
                                                        'bg'   => '#fde2e5',
                                                        'text' => '#b02a37',
                                                    ],
                                                    'submitted' => [
                                                        'bg'   => '#fff0cc',
                                                        'text' => '#997404',
                                                    ],
                                                    'draft' => [
                                                        'bg'   => '#e8edf3',
                                                        'text' => '#526174',
                                                    ],
                                                    default => [
                                                        'bg'   => '#e8edf3',
                                                        'text' => '#526174',
                                                    ],
                                                };
                                            @endphp
                                            <div
                                                class="rounded-4 py-2 px-4 position-relative"
                                                style="background-color: {{ $statusStyle['bg'] }};
                                                color: {{ $statusStyle['text'] }};"
                                            >
                                                {{-- HAPUS --}}
                                                @if(
                                                    $item->status === 'draft'||
                                                    $item->status === 'rejected'
                                                )
                                                    <form
                                                        method="POST"
                                                        action="{{ route($assignmentRoutePrefix . '.jadwal-saya.hapus-slot',
                                                            $item->id
                                                        ) }}"
                                                        class="position-absolute top-0 end-0"
                                                    >
                                                        @csrf
                                                        @method('DELETE')
                                                        <button
                                                            class="btn btn-sm border-0"
                                                            onclick="return confirm('Hapus slot ini?')"
                                                        >
                                                            ×
                                                        </button>
                                                    </form>
                                                @endif
                                                <div class="small fw-bold text-uppercase">
                                                    {{ $item->mapel->kode_mapel ?? '-' }}
                                                </div>
                                                <small>
                                                    {{ $item->mapel->nama_mapel }}
                                                </small>
                                                <br>
                                                <small>
                                                    {{ ucfirst($item->status) }}
                                                </small>
                                            </div>
                                        {{-- BELUM PILIH --}}
                                        @elseif(
                                            !$selectedKelas ||
                                            !$selectedMapel
                                        )
                                            <div class="text-muted small">
                                                Pilih kelas & mapel
                                            </div>
                                        {{-- JP PENUH --}}
                                        @elseif(
                                            $selectedJP
                                            &&
                                            $selectedJP['status'] === 'penuh'
                                        )
                                            <div class="text-danger small fw-semibold">
                                                JP penuh
                                            </div>
                                        {{-- SLOT KOSONG --}}
                                        @else
                                            <form
                                                method="POST"
                                                action="{{ route($assignmentRoutePrefix . '.jadwal-saya.pilih-slot'
                                                ) }}"
                                            >
                                                @csrf
                                                <input
                                                    type="hidden"
                                                    name="kelas_id"
                                                    value="{{ $selectedKelas }}"
                                                >
                                                <input
                                                    type="hidden"
                                                    name="mapel_id"
                                                    value="{{ $selectedMapel }}"
                                                >
                                                <input
                                                    type="hidden"
                                                    name="hari_id"
                                                    value="{{ $hari->id }}"
                                                >
                                                <input
                                                    type="hidden"
                                                    name="jam_id"
                                                    value="{{ $jam->id }}"
                                                >
                                                <button
                                                    class="btn btn-light border w-100"
                                                    type="submit"
                                                >
                                                    + Pilih
                                                </button>
                                            </form>
                                        @endif
                                    </td>
                                @endforeach
                            </tr>
                        @endforeach
            </tbody>
        </x-table.container>
    </x-table.card>
</x-table.page>

@endsection
