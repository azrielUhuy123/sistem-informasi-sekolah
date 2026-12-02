@extends('layouts.app')

@section('title', 'Generate NIS Siswa')

@php
    $columns = [
        'rombel' => ['label' => 'Rombel', 'width' => '9rem'],
        'name' => ['label' => 'Nama'],
        'nis' => ['label' => 'NIS', 'width' => '13rem'],
    ];

    $selectedYearId = $tahun
        ? (string) $tahun->id
        : null;
@endphp

@section('content')
<x-table.page>
    <x-table.breadcrumb
        :items="[
            ['label' => 'Operator'],
            ['label' => 'Kelola Akademik'],
            ['label' => 'Generate NIS'],
        ]"
    />

    <x-table.page-header
        title="Generate NIS Siswa"
        description="Tinjau dan buat NIS untuk siswa yang sudah ditempatkan ke rombel kelas satu."
    />

    <x-alert.flash key="success" type="success" />
    <x-alert.flash key="error" type="danger" />
    <x-alert.flash key="warning" type="warning" />

    @if ($errors->any())
        <div class="alert alert-danger border-0 shadow-sm rounded-3 mb-4" role="alert">
            <ul class="mb-0 ps-3">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @if ($tahun && $belumDitempatkan > 0)
        <div class="alert alert-warning border-0 shadow-sm rounded-4 d-flex align-items-start gap-3 mb-4" role="alert">
            <i class="bi bi-exclamation-triangle-fill fs-4 mt-1" aria-hidden="true"></i>
            <div>
                <h2 class="h6 fw-bold mb-1">Peringatan Penempatan Kelas</h2>
                <p class="mb-0">
                    <strong>{{ $belumDitempatkan }} siswa</strong> sudah dikonfirmasi daftar ulang tetapi belum ditempatkan ke kelas.
                    Mereka belum mendapatkan NIS sampai ditempatkan ke rombel terlebih dahulu.
                </p>
            </div>
        </div>
    @endif

    <x-table.card
        title="Preview NIS yang Akan Di-generate"
        :subtitle="$tahun
            ? 'Urutan NIS berdasarkan rombel lalu abjad nama.'
            : 'Pilih tahun ajaran untuk melihat daftar siswa yang siap mendapatkan NIS.'"
        :count="$preview->total()"
        count-label="siswa"
    >
        <x-slot:toolbar>
            <x-table.toolbar
                table-id="dt-operator-generate-nis"
                :action="route('operator.generate-nis.index')"
                :searchable="true"
                search-name="search"
                :search-value="$search"
                search-label="Cari rombel atau nama siswa"
                search-placeholder="Cari rombel atau nama siswa..."
                :columns="$columns"
                :column-toggle="false"
                :refreshable="false"
                :refresh-url="request()->fullUrl()"
                :exportable="$tahun && $preview->total() > 0"
                :export-url="$tahun
                    ? route('operator.generate-nis.export', array_merge(request()->except('page'), ['tahun_ajaran_id' => $tahun->id]))
                    : null"
                export-label="Export Excel"
            >
                <x-slot:controls>
                    <label for="nis-tahun-ajaran" class="form-label small mb-0 text-nowrap">Tahun Ajaran</label>
                    <select
                        id="nis-tahun-ajaran"
                        name="tahun_ajaran_id"
                        class="dt-toolbar__control"                        
                        onchange="this.form.submit()"
                    >
                        <option value="">Pilih tahun ajaran</option>
                        @foreach ($semua as $item)
                            <option value="{{ $item->id }}" @selected($tahun && (int) $tahun->id === (int) $item->id)>
                                {{ $item->tahun }} ({{ ucfirst($item->status) }})
                            </option>
                        @endforeach
                    </select>
                </x-slot:controls>

                @if ($tahun && $totalEligible > 0)
                    <x-slot:afterColumnControls>
                        <button
                            type="submit"
                            form="operator-generate-nis-form"
                            class="btn btn-primary dt-toolbar__button btn-confirm"
                            data-title="Generate NIS untuk Tahun Ajaran {{ $tahun->tahun }}?"
                            data-message="NIS akan dibuat untuk semua {{ $totalEligible }} siswa yang memenuhi syarat pada tahun ajaran ini, bukan hanya hasil pencarian yang sedang ditampilkan. NIS bersifat permanen setelah dibuat."
                            data-button="btn-success"
                            data-confirm-text="Generate NIS"
                        >
                            <i class="bi bi-key-fill" aria-hidden="true"></i>
                            Generate NIS ({{ $totalEligible }})
                        </button>
                    </x-slot:afterColumnControls>
                @endif
            </x-table.toolbar>
        </x-slot:toolbar>

        <x-table.chips
            :clearable="false"
            :criteria="[
                ['name' => 'search', 'label' => 'Search', 'value' => $search],
                [
                    'name' => 'tahun_ajaran_id',
                    'label' => 'Tahun Ajaran',
                    'value' => $selectedYearId,
                    'display' => $tahun?->tahun,
                    'removable' => false,
                ],
            ]"
        />

        <form id="operator-generate-nis-form" method="POST" action="{{ route('operator.generate-nis.store') }}">
            @csrf
            @if ($tahun)
                <input type="hidden" name="tahun_ajaran_id" value="{{ $tahun->id }}">
            @endif
        </form>

        <x-table.container
            id="dt-operator-generate-nis"
            label="Preview NIS siswa"
            caption="Rombel, nama siswa, dan NIS yang akan diberikan"
            :columns="$columns"
            :fixed="true"
            min-width="38rem"
        >
            <tbody>
                @forelse ($preview as $row)
                    <tr>
                        <td data-dt-column="rombel">                            
                            {{ $row['rombel'] }}                            
                        </td>
                        <th scope="row" data-dt-column="name" class="fw-semibold">
                            {{ $row['nama'] }}
                        </th>
                        <td data-dt-column="nis">
                            <span class="text-success">
                                {{ $row['nis_preview'] }}
                            </span>
                        </td>
                    </tr>
                @empty
                    <x-table.empty
                        :colspan="3"
                        :title="$search !== ''
                            ? 'Tidak ada siswa yang sesuai dengan kata kunci pencarian.'
                            : ($tahun
                                ? 'Belum ada siswa baru yang siap mendapatkan NIS pada tahun ajaran ini.'
                                : 'Pilih tahun ajaran untuk melihat siswa yang siap mendapatkan NIS.')"
                    />
                @endforelse
            </tbody>
        </x-table.container>

        <x-table.pagination :paginator="$preview" :show-summary="true" />
    </x-table.card>
</x-table.page>
@endsection
