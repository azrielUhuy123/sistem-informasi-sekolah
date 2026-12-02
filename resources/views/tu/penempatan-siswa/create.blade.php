@extends('layouts.app')

@section('title', 'Assign Siswa ke Kelas')

@section('content')
<div class="container-fluid">

    {{-- 🔒 WARNING STATUS --}}
    @if($tahunAktif->status !== 'aktif')
    <div class="alert alert-warning">
        Assign siswa hanya bisa dilakukan saat <b>tahun aktif</b>.
    </div>
    @endif
    
    {{-- 🟡 EMPTY STATE --}}
    @if($siswa->isEmpty())
        <div class="alert alert-info">
            Tidak ada siswa yang memenuhi syarat Assign dan belum memiliki penempatan pada tahun ajaran ini.
        </div>
    @endif

    {{-- 🔷 FORM --}}
    <div class="card shadow-sm">
        <div class="card-body">
            <div class="mb-4">
                <h4 class="text-primary fw-bold text-center mb-1">Pindahkan Siswa Ke Kelas</h4>
                <p class="text-muted text-center">
                    Tahun Ajaran :
                    <strong>{{ $tahunAktif->tahun }}</strong>
                </p>
            </div>
            <form 
                action="{{ route('operator.penempatan-siswa.store') }}"
                method="POST"
                {{ $tahunAktif->status !== 'aktif' ? 'onsubmit=return false;' : '' }}
            >
                @csrf

                {{-- Siswa --}}
                <div class="mb-3">
                    <label class="form-label">Siswa</label>
                    <select 
                        name="siswa_id" 
                        id="siswaId"
                        class="form-control"
                        required
                        {{ $tahunAktif->status !== 'aktif' ? 'disabled' : '' }}
                    >
                        <option value="">-- Pilih Siswa --</option>
                        @foreach ($siswa as $s)
                            <option
                                value="{{ $s->id }}"
                                data-grade="{{ $s->assignment_grade }}"
                                data-context="{{ $s->assignment_context }}"
                                @selected(old('siswa_id') == $s->id)
                            >
                                {{ $s->nama }} ({{ $s->nis ?: 'NIS belum tersedia' }})
                            </option>
                        @endforeach
                    </select>

                    <small class="text-muted">
                        Kandidat hanya siswa tinggal kelas, siswa baru PPDB, atau siswa pindahan dengan status yang sesuai.
                    </small>
                    <div class="mt-2">
                        <span id="assignmentContextBadge" class="badge bg-secondary d-none"></span>
                    </div>
                    @error('siswa_id')
                        <div class="text-danger small mt-1">{{ $message }}</div>
                    @enderror
                </div>

                {{-- Kelas --}}
                <div class="mb-5">
                    <label class="form-label">Kelas</label>
                    <select 
                        name="kelas_id" 
                        id="kelasId"
                        class="form-control"
                        required
                        {{ $tahunAktif->status !== 'aktif' ? 'disabled' : '' }}
                    >
                        <option value="">-- Pilih Kelas --</option>
                        @foreach ($kelas as $k)
                            <option
                                value="{{ $k->id }}"
                                data-grade="{{ $k->kelasGrup->kelasMaster->tingkat }}"
                                @selected(old('kelas_id', request('kelas_id')) == $k->id)
                            >
                                {{ $k->nama_kelas_label }} — Angkatan {{ $k->kelasGrup->angkatan->tahun }}
                            </option>
                        @endforeach
                    </select>
                    @error('kelas_id')
                        <div class="text-danger small mt-1">{{ $message }}</div>
                    @enderror
                </div>

                {{-- ACTION --}}
                <div class="d-flex justify-content-between align-items-center mt-4">
                    <a href="{{ route('operator.siswa.index') }}" class="btn btn-outline-secondary rounded-3">
                        <i class="bi bi-chevron-left me-1"></i> Kembali
                    </a>
                    <button type="submit" class="btn btn-primary rounded-3"
                        {{ $tahunAktif->status !== 'aktif' ? 'disabled' : '' }}
                    >
                        Simpan <i class="bi bi-save ms-1"></i>
                    </button>
                </div>
            </form>
        </div>
    </div>

</div>

<script>
    const studentSelect = document.getElementById('siswaId');
    const classSelect = document.getElementById('kelasId');
    const contextBadge = document.getElementById('assignmentContextBadge');

    function updateAssignmentOptions() {
        const studentOption = studentSelect.options[studentSelect.selectedIndex];
        const grade = studentOption ? studentOption.dataset.grade : '';

        Array.from(classSelect.options).forEach(function (option, index) {
            if (index === 0) {
                option.hidden = false;
                return;
            }

            option.hidden = !grade || option.dataset.grade !== grade;
            if (option.hidden && option.selected) {
                classSelect.value = '';
            }
        });

        if (studentOption && studentOption.dataset.context) {
            contextBadge.textContent = studentOption.dataset.context;
            contextBadge.classList.remove('d-none');
        } else {
            contextBadge.textContent = '';
            contextBadge.classList.add('d-none');
        }
    }

    studentSelect.addEventListener('change', updateAssignmentOptions);
    updateAssignmentOptions();
</script>
@endsection