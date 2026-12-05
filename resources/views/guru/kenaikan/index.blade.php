@extends('layouts.app')

@section('title', 'Kenaikan Kelas')

@section('content')
@php
    $readonly = in_array($approvalStatus, ['pending', 'approved'], true);
    $statusConfig = [
        'draft' => ['label' => '-'],
        'pending' => ['label' => 'Menunggu Persetujuan', 'icon' => 'bi bi-clock'],
        'rejected' => ['label' => 'Ditolak', 'icon' => 'bi bi-x-lg'],
        'approved' => ['label' => 'Disetujui', 'icon' => 'bi bi-check-lg'],
    ];
    $columns = [
        'number' => ['label' => 'Absen', 'width' => '5rem'],
        'student' => ['label' => 'Nama'],
        'status' => ['label' => 'Status', 'width' => '13rem'],
        'decision' => ['label' => 'Keputusan', 'width' => '14rem'],
        'note' => ['label' => 'Catatan', 'width' => '10rem'],
    ];
@endphp

<x-table.page>
    <x-table.breadcrumb
        :items="[
            ['label' => 'Wali Kelas'],
            ['label' => 'Kelas'],
            ['label' => 'Kenaikan Kelas', 'active' => true],
        ]"
    />
    <x-table.page-header
        title="Kenaikan Kelas"
        :description="'Tentukan keputusan kenaikan kelas untuk siswa ' . $kelas->nama_kelas_label . '.'"
    />

    <x-alert.flash key="success" type="success" />
    <x-alert.flash key="error" type="danger" />

    <x-table.card
        title="Daftar Kenaikan Kelas"
        subtitle="Keputusan kenaikan siswa kelas {{ $kelas->nama_kelas_label }}"
        :count="$penempatan->total()"
        count-label="siswa"
    >
        <x-slot:toolbar>
            <x-table.toolbar
                table-id="dt-kenaikan-kelas"
                :action="request()->url()"
                :searchable="true"
                search-name="search"
                :search-value="$search"
                search-label="Cari siswa"
                search-placeholder="Cari nama, NIS, atau NISN..."
                :column-toggle="false"
                :refreshable="false"
            >
                <x-slot:actions>
                    @if (in_array($approvalStatus, ['draft', 'rejected'], true))
                        @if ($penempatan->count() > 0)
                            <button
                                type="submit"
                                form="kenaikan-keputusan-form"
                                class="btn btn-outline-secondary dt-toolbar__button"
                            >
                                <i class="bi bi-save me-1" aria-hidden="true"></i>
                                Simpan Perubahan
                            </button>
                        @endif
                    @elseif ($approvalStatus === 'pending')
                        <button
                            type="button"
                            form="kenaikan-cancel-form"
                            class="btn btn-outline-secondary dt-toolbar__button btn-confirm"
                            data-title="Batalkan pengajuan?"
                            data-message="Pengajuan akan dikembalikan menjadi Draft. Keputusan dapat diedit dan diajukan kembali."
                            data-confirm-text="Ya, Batalkan Pengajuan"
                            data-button="btn-warning"
                        >
                            <i class="bi bi-arrow-counterclockwise me-1" aria-hidden="true"></i>
                            Batalkan Perubahan
                        </button>
                    @elseif ($approvalStatus === 'approved')
                        <span class="badge text-bg-success px-3 py-2">
                            <i class="bi bi-check-circle-fill me-1" aria-hidden="true"></i>
                            Disetujui
                        </span>
                    @endif

                    @if (in_array($approvalStatus, ['draft', 'rejected'], true))
                        <button
                            type="button"
                            form="kenaikan-submit-form"
                            class="btn btn-primary dt-toolbar__button btn-confirm"
                            data-title="Kirim pengajuan kenaikan kelas?"
                            data-message="Pengajuan akan dikirim ke Kepala Sekolah. Keputusan tidak dapat diubah selama menunggu persetujuan."
                            data-confirm-text="Kirim ke Kepala Sekolah"
                            data-button="btn-primary"
                        >
                            <i class="bi bi-send me-1" aria-hidden="true"></i>
                            Kirim ke Kepala Sekolah
                        </button>
                    @endif
                </x-slot:actions>
            </x-table.toolbar>
        </x-slot:toolbar>

        <x-table.chips :criteria="$filterCriteria" />

        <form id="kenaikan-keputusan-form" action="{{ route('walikelas.kenaikan.store') }}" method="POST">
            @csrf
            <x-table.container
                id="dt-kenaikan-kelas"
                label="Daftar keputusan kenaikan kelas"
                caption="Status, keputusan, dan catatan kenaikan kelas siswa"
                :columns="$columns"
                :fixed="true"
                min-width="59rem"
            >
                <tbody>
                    @forelse ($penempatan as $index => $item)
                        @php
                            $student = $item->siswa;
                            $decision = $item->keputusan;
                            $rowStatus = $decision?->approval_status ?? 'draft';
                            $rowStatusConfig = $statusConfig[$rowStatus] ?? $statusConfig['draft'];
                            $selectedDecision = old("keputusan.{$item->siswa_id}.status", $decision?->status ?? 'naik');
                            $noteId = 'keputusan-catatan-' . $item->siswa_id;
                            $noteValue = old("keputusan.{$item->siswa_id}.catatan", $decision?->catatan);
                            $noteButtonLabel = $readonly
                                ? 'Lihat Catatan'
                                : (filled($noteValue) ? 'Ubah Catatan' : 'Tambahkan Catatan');
                        @endphp
                        <tr>
                            <td class="dt-cell-tabular" data-dt-column="number">
                                {{ $penempatan->firstItem() + $index }}
                            </td>
                            <td data-dt-column="student">
                                {{ $student?->nama ?? '-' }}                                
                            </td>
                            <td data-dt-column="status">                                
                                @if (isset($rowStatusConfig['icon']))
                                    <i class="{{ $rowStatusConfig['icon'] }} me-1" aria-hidden="true"></i>
                                @endif
                                {{ $rowStatusConfig['label'] }}                                
                            </td>
                            <td data-dt-column="decision">
                                <select
                                    name="keputusan[{{ $item->siswa_id }}][status]"
                                    class="form-select dt-toolbar__control"
                                    aria-label="Keputusan kenaikan {{ $student?->nama ?? 'siswa' }}"
                                    {{ $readonly ? 'disabled' : '' }}
                                >
                                    <option value="naik" @selected($selectedDecision === 'naik')>Naik Kelas</option>
                                    <option value="tinggal" @selected($selectedDecision === 'tinggal')>Tinggal Kelas</option>
                                </select>
                            </td>
                            <td data-dt-column="note">
                                <input
                                    type="hidden"
                                    id="{{ $noteId }}"
                                    name="keputusan[{{ $item->siswa_id }}][catatan]"
                                    value="{{ $noteValue }}"
                                >
                                <button
                                    type="button"
                                    class="btn btn-outline-secondary dt-toolbar__button"
                                    data-bs-toggle="modal"
                                    data-bs-target="#modalCatatanKenaikan"
                                    data-note-modal-trigger
                                    data-note-input-id="{{ $noteId }}"
                                    data-note-student="{{ $student?->nama ?? 'Siswa' }}"
                                    data-note-readonly="{{ $readonly ? 'true' : 'false' }}"
                                    aria-label="{{ $noteButtonLabel }} untuk {{ $student?->nama ?? 'siswa' }}"
                                >                                    
                                    <span data-note-button-label>{{ $noteButtonLabel }}</span>
                                </button>
                            </td>
                        </tr>
                    @empty
                        <x-table.empty
                            :colspan="count($columns)"
                            :filtered="$hasActiveFilter"
                            title="Belum ada siswa di kelas ini"
                            description="Siswa dengan penempatan aktif akan tampil di sini."
                            no-results-title="Tidak ada siswa yang cocok"
                            no-results-description="Periksa kata kunci pencarian, lalu coba lagi."
                        />
                    @endforelse
                </tbody>
            </x-table.container>
        </form>

        <div class="dt-pagination-wrap">
            <x-table.pagination :paginator="$penempatan" :show-summary="true" />
        </div>
    </x-table.card>
</x-table.page>

@if (in_array($approvalStatus, ['draft', 'rejected'], true))
    <form id="kenaikan-submit-form" action="{{ route('walikelas.kenaikan.submit') }}" method="POST" class="d-none">
        @csrf
        @method('PATCH')
    </form>
@endif

@if ($approvalStatus === 'pending')
    <form id="kenaikan-cancel-form" action="{{ route('walikelas.kenaikan.cancel') }}" method="POST" class="d-none">
        @csrf
        @method('PATCH')
    </form>
@endif

<div class="modal fade" id="modalCatatanKenaikan" tabindex="-1" aria-labelledby="modalCatatanKenaikanTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 rounded-4">
            <div class="modal-header">
                <h2 class="modal-title fs-5 fw-bold" id="modalCatatanKenaikanTitle">Catatan Kenaikan</h2>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body">
                <div id="modalCatatanEditor">
                    <label class="form-label fw-semibold" for="modalCatatanKenaikanText">Catatan</label>
                    <textarea id="modalCatatanKenaikanText" class="form-control" rows="5"></textarea>
                    <small class="form-text text-muted">
                        Catatan akan tersimpan setelah Anda menekan Simpan Perubahan.
                    </small>
                </div>
                <div
                    id="modalCatatanReadOnly"
                    class="border rounded-3 bg-light p-3"
                    style="white-space: pre-line;"
                    hidden
                ></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-light" data-bs-dismiss="modal">Tutup</button>
                <button type="button" id="simpanCatatanKenaikan" class="btn btn-primary" data-bs-dismiss="modal">
                    Simpan Catatan
                </button>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const noteModal = document.getElementById('modalCatatanKenaikan');
    const noteTitle = document.getElementById('modalCatatanKenaikanTitle');
    const noteEditor = document.getElementById('modalCatatanEditor');
    const noteTextarea = document.getElementById('modalCatatanKenaikanText');
    const noteReadOnly = document.getElementById('modalCatatanReadOnly');
    const saveNoteButton = document.getElementById('simpanCatatanKenaikan');
    let activeNoteInput = null;
    let activeNoteTrigger = null;

    if (noteModal && noteTitle && noteEditor && noteTextarea && noteReadOnly && saveNoteButton) {
        noteModal.addEventListener('show.bs.modal', function (event) {
            const trigger = event.relatedTarget;
            if (!trigger || !trigger.matches('[data-note-modal-trigger]')) {
                return;
            }

            const noteInput = document.getElementById(trigger.dataset.noteInputId);
            if (!noteInput) {
                return;
            }

            activeNoteInput = noteInput;
            activeNoteTrigger = trigger;
            noteTitle.textContent = 'Catatan - ' + trigger.dataset.noteStudent;
            noteTextarea.value = noteInput.value;
            const readOnly = trigger.dataset.noteReadonly === 'true';
            noteEditor.hidden = readOnly;
            noteReadOnly.hidden = !readOnly;
            noteReadOnly.textContent = noteInput.value.trim()
                ? noteInput.value
                : 'Belum ada catatan.';
            saveNoteButton.hidden = readOnly;
        });

        saveNoteButton.addEventListener('click', function () {
            if (!activeNoteInput || !activeNoteTrigger) {
                return;
            }

            activeNoteInput.value = noteTextarea.value;
            const buttonLabel = activeNoteTrigger.querySelector('[data-note-button-label]');
            if (buttonLabel) {
                buttonLabel.textContent = noteTextarea.value.trim()
                    ? 'Ubah Catatan'
                    : 'Tambahkan Catatan';
            }
        });

        noteModal.addEventListener('hidden.bs.modal', function () {
            activeNoteInput = null;
            activeNoteTrigger = null;
        });
    }
});
</script>

@endsection