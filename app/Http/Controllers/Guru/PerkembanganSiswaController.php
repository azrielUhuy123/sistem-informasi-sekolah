<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Models\PerkembanganSiswa;
use App\Models\PenempatanSiswa;
use App\Models\PengajuanJadwal;
use App\Models\TahunAjaran;
use App\Models\WaliKelas;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class PerkembanganSiswaController extends Controller
{
    public function index(Request $request)
    {
        $guru = auth()->user()->guru;
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
        ]);
        $search = trim($validated['search'] ?? '');
        $kelasPengampu = collect();
        $selectedClassId = null;

        /*
        |--------------------------------------------------------------------------
        | WALI KELAS
        |--------------------------------------------------------------------------
        */

        $isWaliMode = $request->routeIs('walikelas.*');
        $waliKelas = null;
        if ($isWaliMode) {
            $waliKelas = WaliKelas::with('kelas')
                ->where('guru_id', $guru->id)
                ->where('tahun_ajaran_id', current_tahun_id())
                ->firstOrFail();
        }

        if ($isWaliMode) {

            $kelas = $waliKelas->kelas;

        } else {

            /*
            |--------------------------------------------------------------------------
            | GURU BIDANG
            |--------------------------------------------------------------------------
            */

            $kelasPengampu = PengajuanJadwal::with('kelas')
                ->where('guru_id', $guru->id)
                ->where('tahun_ajaran_id', current_tahun_id())
                ->whereIn('status', ['approved', 'published'])
                ->get();

            if ($kelasPengampu->isEmpty()) {
                abort(404, 'Guru belum memiliki jadwal mengajar yang disetujui.');
            }
            $kelasPengampu = $kelasPengampu
                ->unique('kelas_id')
                ->values();

            $validated = $request->validate([
                'kelas_id' => [
                    'nullable',
                    'integer',
                    Rule::in($kelasPengampu->pluck('kelas_id')->all()),
                ],
            ]);
            $selectedClassId = $validated['kelas_id'] ?? $kelasPengampu->first()->kelas_id;
            $selectedClass = $kelasPengampu->firstWhere('kelas_id', $selectedClassId);
            abort_unless($selectedClass, 404);
            $kelas = $selectedClass->kelas;
        }

        /*
        |--------------------------------------------------------------------------
        | SISWA
        |--------------------------------------------------------------------------
        */

        $penempatan = $kelas->siswaAktif()
            ->with(['siswa.perkembangan' => fn ($query) => $query->where('tahun_ajaran_id', current_tahun_id())])
            ->when($search !== '', function ($query) use ($search) {
                $query->whereHas('siswa', function ($query) use ($search) {
                    $query->where('nama', 'like', '%' . $search . '%')
                        ->orWhere('nis', 'like', '%' . $search . '%');
                });
            })
            ->orderBy('id')
            ->paginate(50)
            ->withQueryString();

        foreach ($penempatan as $p) {
            $p->perkembangan = $p->siswa?->perkembangan->sortByDesc('updated_at')->first();

            $filled = 0;

            if ($p->perkembangan) {

                if ($p->perkembangan->karakter) $filled++;
                if ($p->perkembangan->sosial) $filled++;
                if ($p->perkembangan->disiplin) $filled++;
                if ($p->perkembangan->kebersihan) $filled++;
                if ($p->perkembangan->catatan) $filled++;
            }

            if ($filled == 0) {

                $p->status_perkembangan = 'Belum Ada';

            } elseif ($filled < 5) {

                $p->status_perkembangan = 'Belum Lengkap';

            } else {

                $p->status_perkembangan = 'Lengkap';
            }
        }

        $filterCriteria = [];
        if ($search !== '') {
            $filterCriteria[] = [
                'name' => 'search',
                'label' => 'Pencarian',
                'value' => $search,
            ];
        }
        if (!$isWaliMode && $request->filled('kelas_id')) {
            $filterCriteria[] = [
                'name' => 'kelas_id',
                'label' => 'Kelas',
                'value' => (string) $selectedClassId,
                'display' => $kelas->nama_kelas_label,
            ];
        }

        return view('guru.perkembangan.index', [
            'kelas' => $kelas,
            'penempatan' => $penempatan,
            'kelasPengampu' => $kelasPengampu,
            'isReadOnly' => !$isWaliMode,
            'search' => $search,
            'selectedClassId' => $selectedClassId,
            'filterCriteria' => $filterCriteria,
            'hasActiveFilter' => $search !== '' || (!$isWaliMode && $request->filled('kelas_id')),
        ]);
    }

    public function store(Request $request)
    {
        abort_unless($request->routeIs('walikelas.perkembangan.store'), 403);
        $guru = auth()->user()?->guru;
        abort_unless($guru, 403);
        $tahunAjaran = TahunAjaran::find(current_tahun_id());
        abort_unless($tahunAjaran, 404);

        $waliKelas = WaliKelas::where(
                'guru_id',
                $guru->id
            )
            ->where(
                'tahun_ajaran_id',
                current_tahun_id()
            )
            ->first();
        abort_unless($waliKelas, 403);

        $validated = $request->validate([
            'perkembangan' => ['required', 'array', 'min:1'],
            'perkembangan.*' => ['required', 'array'],
            'perkembangan.*.label_perkembangan' => [
                'nullable',
                'string',
                'in:' . implode(',', array_keys(PerkembanganSiswa::LABEL_PERKEMBANGAN)),
            ],
            'perkembangan.*.karakter' => ['nullable', 'string', 'max:5000'],
            'perkembangan.*.sosial' => ['nullable', 'string', 'max:5000'],
            'perkembangan.*.disiplin' => ['nullable', 'string', 'max:5000'],
            'perkembangan.*.kebersihan' => ['nullable', 'string', 'max:5000'],
            'perkembangan.*.catatan' => ['nullable', 'string', 'max:5000'],
        ]);
        $studentIds = array_map('intval', array_keys($validated['perkembangan']));
        $authorizedIds = PenempatanSiswa::query()
            ->where('kelas_id', $waliKelas->kelas_id)
            ->where('tahun_ajaran_id', current_tahun_id())
            ->whereNull('tanggal_keluar')
            ->whereIn('siswa_id', $studentIds)
            ->pluck('siswa_id')
            ->map(fn ($id) => (int) $id)
            ->all();

        if (array_diff($studentIds, $authorizedIds) !== []) {
            throw ValidationException::withMessages([
                'perkembangan' => 'Data perkembangan hanya dapat disimpan untuk siswa aktif di kelas wali.',
            ]);
        }

        foreach ($validated['perkembangan'] as $siswaId => $p) {
            $attributes = [
                'kelas_id' => $waliKelas->kelas_id,
                'guru_id' => $guru->id,
                'semester' => strtolower($tahunAjaran->semester),
                'karakter' => $p['karakter'] ?? null,
                'sosial' => $p['sosial'] ?? null,
                'disiplin' => $p['disiplin'] ?? null,
                'kebersihan' => $p['kebersihan'] ?? null,
                'catatan' => $p['catatan'] ?? null,
            ];
            if (array_key_exists('label_perkembangan', $p)) {
                $attributes['label_perkembangan'] = $p['label_perkembangan'] ?: null;
            }

            PerkembanganSiswa::updateOrCreate(
                ['siswa_id' => $siswaId, 'tahun_ajaran_id' => current_tahun_id()],
                $attributes
            );
        }

        return back()->with(
            'success',
            'Perkembangan siswa berhasil disimpan'
        );
    }
}