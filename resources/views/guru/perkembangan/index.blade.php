@extends('layouts.app')

@section('title', 'Perkembangan Siswa')

@php
    $isReadOnly = $isReadOnly ?? false;
    $assignmentRoutePrefix = $isReadOnly ? 'guru-bidang' : 'walikelas';
    $ratingLabels = \App\Models\PerkembanganSiswa::LABEL_PERKEMBANGAN;
    $hasClassFilter = $isReadOnly && $kelasPengampu->isNotEmpty();
    $columns = [
        'number' => ['label' => 'Absen', 'width' => '4.5rem'],
        'student' => ['label' => 'Nama', 'locked' => true],
        'rating' => ['label' => 'Status Perkembangan', 'width' => '13rem'],
        'completion' => ['label' => 'Kelengkapan Catatan', 'width' => '13rem'],
        'action' => ['label' => 'Aksi', 'width' => '9rem'],
    ];
@endphp

@section('content')
<x-table.page>
    <x-table.breadcrumb
        :items="[
            ['label' => $isReadOnly ? 'Guru Bidang' : 'Wali Kelas'],
            ['label' => 'Kelas'],
            ['label' => 'Perkembangan Siswa'],
        ]"
    />

    <x-table.page-header
        title="Perkembangan Siswa"
        :description="$isReadOnly
            ? 'Pantau rating perkembangan siswa pada kelas yang Anda ampu.'
            : 'Tentukan rating keseluruhan dan catat perkembangan siswa di kelas wali Anda.'"
    />

    <x-alert.flash key="success" type="success" />
    <x-alert.flash key="error" type="danger" />

    <x-table.card
        title="Daftar Perkembangan Siswa"
        subtitle="{{ $kelas->nama_kelas_label }}{{ $isReadOnly ? ' · Rating dapat dilihat oleh Guru Bidang; catatan rinci dikelola Wali Kelas.' : ' · Rating merupakan ringkasan terpisah dari catatan naratif.' }}"
        :count="$penempatan->total()"
        count-label="siswa"
    >
        <x-slot:toolbar>
            <x-table.toolbar
                table-id="dt-guru-perkembangan"
                :action="request()->url()"
                :searchable="true"
                search-name="search"
                :search-value="$search"
                search-label="Cari nama atau NIS siswa"
                search-placeholder="Cari nama atau NIS siswa..."
                :filters="$hasClassFilter"
                :columns="$columns"
                :column-toggle="true"
                :refreshable="true"
                :refresh-url="request()->fullUrl()"
            >
                @if ($hasClassFilter)
                    <label class="visually-hidden" for="perkembangan-kelas">Pilih kelas</label>
                    <select
                        id="perkembangan-kelas"
                        name="kelas_id"
                        class="form-select dt-toolbar__control"
                        style="width: 12rem"
                        aria-label="Pilih kelas"
                        onchange="this.form.submit()"
                    >
                        @foreach ($kelasPengampu as $item)
                            <option
                                value="{{ $item->kelas_id }}"
                                @selected((int) $selectedClassId === (int) $item->kelas_id)
                            >
                                {{ $item->kelas->nama_kelas_label }}
                            </option>
                        @endforeach
                    </select>
                @endif
            </x-table.toolbar>
        </x-slot:toolbar>

        <x-table.chips :criteria="$filterCriteria" />

        <x-table.container
            id="dt-guru-perkembangan"
            label="Daftar perkembangan siswa"
            caption="Rating perkembangan dan kelengkapan catatan siswa"
            :columns="$columns"
            :fixed="true"
            min-width="59rem"
        >
            <tbody>
                @forelse ($penempatan as $index => $item)
                    @php
                        $student = $item->siswa;
                        $development = $item->perkembangan;
                        $rating = $development?->label_perkembangan;
                        $ratingClass = match ($rating) {
                            'baik' => 'bg-success-subtle text-success',
                            'cukup' => 'bg-primary-subtle text-primary',
                            'perlu_perhatian' => 'bg-warning-subtle text-warning-emphasis',
                            'perlu_ditindak' => 'bg-danger-subtle text-danger',
                            default => 'bg-secondary-subtle text-secondary',
                        };
                        $modalId = 'perkembangan-siswa-' . $item->id;
                    @endphp
                    <tr>
                        <td class="dt-cell-tabular" data-dt-column="number">
                            {{ $penempatan->firstItem() + $index }}
                        </td>
                        <td data-dt-column="student">
                                {{ $student?->nama ?? '-' }}                                
                            </td>
                        <td data-dt-column="rating">
                            {{ $ratingLabels[$rating] ?? 'Belum ditentukan' }}
                        </td>
                        <td data-dt-column="completion">
                            @switch($item->status_perkembangan)
                                @case('Lengkap')
                                    Lengkap
                                    @break
                                @case('Belum Lengkap')
                                    Belum Lengkap
                                    @break
                                @default
                                    -
                            @endswitch
                        </td>
                        <td data-dt-column="action">
                            <button
                                type="button"
                                class="btn btn-outline-secondary dt-toolbar__button"
                                data-bs-toggle="modal"
                                data-bs-target="#{{ $modalId }}"
                                aria-label="{{ $isReadOnly ? 'Lihat rating' : 'Isi atau edit' }} perkembangan {{ $student?->nama }}"
                            >
                                <i class="bi {{ $isReadOnly ? 'bi-eye' : 'bi-pencil-square' }}" aria-hidden="true"></i>
                                {{ $isReadOnly ? 'Lihat' : 'Isi / Edit' }}
                            </button>
                        </td>
                    </tr>
                @empty
                    <x-table.empty
                        :colspan="count($columns)"
                        :filtered="$hasActiveFilter"
                        title="Belum ada siswa di kelas ini"
                        description="Siswa aktif pada tahun ajaran ini akan tampil di sini."
                        no-results-title="Tidak ada siswa yang cocok"
                        no-results-description="Ubah kata kunci pencarian atau filter kelas, lalu coba lagi."
                    />
                @endforelse
            </tbody>
        </x-table.container>

        @foreach ($penempatan as $item)
            @php
                $student = $item->siswa;
                $development = $item->perkembangan;
                $rating = $development?->label_perkembangan;
                $modalId = 'perkembangan-siswa-' . $item->id;
            @endphp
            <div
                class="modal fade"
                id="{{ $modalId }}"
                tabindex="-1"
                aria-labelledby="{{ $modalId }}-title"
                aria-hidden="true"
            >
                <div class="modal-dialog modal-lg modal-dialog-scrollable">
                    @if ($isReadOnly)
                        <div class="modal-content border-0 rounded-4">
                    @else
                        <form class="modal-content border-0 rounded-4" action="{{ route($assignmentRoutePrefix . '.perkembangan.store') }}" method="POST">
                            @csrf
                    @endif

                            <div class="modal-header">
                                <div>
                                    <h2 class="modal-title fs-5 fw-bold" id="{{ $modalId }}-title">
                                        {{ $student?->nama ?? 'Siswa' }}
                                    </h2>
                                    <p class="text-muted small mb-0">
                                        {{ $isReadOnly ? 'Ringkasan rating perkembangan' : 'Rating keseluruhan dan catatan perkembangan' }}
                                    </p>
                                </div>
                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
                            </div>

                            <div class="modal-body">
                                <div class="mb-4">
                                    <label
                                        for="rating-perkembangan-{{ $item->id }}"
                                        class="form-label fw-semibold"
                                    >
                                        Rating Perkembangan Keseluruhan
                                    </label>
                                    @if ($isReadOnly)
                                        <div>
                                            <span class="badge rounded-pill bg-primary-subtle text-primary">
                                                {{ $ratingLabels[$rating] ?? 'Belum ditentukan' }}
                                            </span>
                                        </div>
                                    @else
                                        <select
                                            id="rating-perkembangan-{{ $item->id }}"
                                            name="perkembangan[{{ $student->id }}][label_perkembangan]"
                                            class="form-select"
                                        >
                                            <option value="">Belum ditentukan</option>
                                            @foreach ($ratingLabels as $value => $label)
                                                <option value="{{ $value }}" @selected($rating === $value)>
                                                    {{ $label }}
                                                </option>
                                            @endforeach
                                        </select>
                                        <small class="form-text text-muted">
                                            Pilih satu label ringkasan yang paling menggambarkan perkembangan siswa.
                                        </small>
                                    @endif
                                </div>

                                @if ($isReadOnly)
                                    <div class="alert alert-light border mb-0">
                                        <i class="bi bi-info-circle me-1" aria-hidden="true"></i>
                                        Catatan rinci perkembangan dikelola oleh Wali Kelas.
                                    </div>
                                @else
                                    <div class="row g-3">
                                        @foreach ([
                                            'karakter' => 'Karakter',
                                            'sosial' => 'Sosial',
                                            'disiplin' => 'Disiplin',
                                            'kebersihan' => 'Kebersihan',
                                            'catatan' => 'Catatan Umum',
                                        ] as $field => $label)
                                            <div class="{{ $field === 'catatan' ? 'col-12' : 'col-md-6' }}">
                                                <label
                                                    for="{{ $modalId }}-{{ $field }}"
                                                    class="form-label fw-semibold"
                                                >
                                                    {{ $label }}
                                                </label>
                                                <textarea
                                                    id="{{ $modalId }}-{{ $field }}"
                                                    name="perkembangan[{{ $student->id }}][{{ $field }}]"
                                                    class="form-control"
                                                    rows="{{ $field === 'catatan' ? 4 : 3 }}"
                                                >{{ $development->{$field} ?? '' }}</textarea>
                                            </div>
                                        @endforeach
                                    </div>
                                @endif
                            </div>

                            <div class="modal-footer">
                                <button type="button" class="btn btn-outline-secondary dt-toolbar__button" data-bs-dismiss="modal">
                                    Tutup
                                </button>
                                @unless ($isReadOnly)
                                    <button type="submit" class="btn btn-primary dt-toolbar__button">
                                        <i class="bi bi-save me-1" aria-hidden="true"></i>
                                        Simpan
                                    </button>
                                @endunless
                            </div>

                    @if ($isReadOnly)
                        </div>
                    @else
                        </form>
                    @endif
                </div>
            </div>
        @endforeach

        <div class="dt-pagination-wrap">
            <x-table.pagination :paginator="$penempatan" :show-summary="true" />
        </div>
    </x-table.card>
</x-table.page>
@endsection
