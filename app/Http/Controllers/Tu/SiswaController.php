<?php

namespace App\Http\Controllers\Tu;

use App\Http\Controllers\Controller;
use App\Models\PenempatanSiswa;
use App\Models\TahunAjaran;
use App\Models\Siswa;
use App\Models\Angkatan;
use App\Models\Kelas;
use Illuminate\Http\Request;
use App\Imports\SiswaImport;
use Maatwebsite\Excel\Facades\Excel;
use App\Models\KelasGrup;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Password;
use App\Services\PegawaiChangeWorkflow;
use App\Support\TableQuery;

class SiswaController extends Controller
{
    /**
     * INDEX
     * - WAJIB pilih angkatan
     * - Kelas = ROMBEL
     */
    public function index(Request $request)
    {
        $filters = [
            'kelas' => TableQuery::selected('kelas', [], $request),
            'rombel' => TableQuery::selected('rombel', [], $request),
            'angkatan' => TableQuery::selected('angkatan', [], $request),
            'status' => TableQuery::selected('status', ['aktif', 'nonaktif'], $request),
        ];

        validator($filters, [
            'kelas' => ['array'],
            'kelas.*' => ['integer', 'exists:kelas_grup,id'],
            'rombel' => ['array'],
            'rombel.*' => ['integer', 'exists:kelas,id'],
            'angkatan' => ['array'],
            'angkatan.*' => ['integer', 'exists:angkatan,id'],
        ])->validate();

        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'sort' => ['nullable', 'in:nis,name,nisn,status'],
            'order' => ['nullable', 'in:asc,desc'],
        ]);

        $query = Siswa::query()
            ->with([
                'penempatanAktif.kelas.kelasGrup.kelasMaster',
                'penempatanAktif.kelas.kelasGrup.angkatan'
            ]);

        if (in_array('nonaktif', $filters['status'], true)) {
            $query->withTrashed();
        }

        if ($filters['status'] === ['nonaktif']) {
            $query->onlyTrashed();
        } elseif ($filters['status'] === ['aktif'] || $filters['status'] === []) {
            $query->whereNull('siswa.deleted_at');
        }

        if ($filters['kelas'] !== []) {
            $query->whereHas('penempatanAktif.kelas.kelasGrup', function ($q) use ($filters) {
                $q->whereIn('id', $filters['kelas']);
            });
        }

        if ($filters['rombel'] !== []) {
            $query->whereHas('penempatanAktif.kelas', function ($q) use ($filters) {
                $q->whereIn('kelas.id', $filters['rombel']);
            });
        }

        if ($filters['angkatan'] !== []) {
            $query->whereHas('penempatanAktif.kelas.kelasGrup', function ($q) use ($filters) {
                $q->whereIn('angkatan_id', $filters['angkatan']);
            });
        }

        $search = trim($validated['search'] ?? '');
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('nama', 'like', "%{$search}%")
                    ->orWhere('nis', 'like', "%{$search}%");
            });
        }

        $sortColumns = [
            'nis' => 'nis',
            'name' => 'nama',
            'nisn' => 'nisn',
            'status' => 'deleted_at',
        ];
        $sort = $validated['sort'] ?? 'name';
        $query->orderBy($sortColumns[$sort], $validated['order'] ?? 'asc')
            ->orderBy('id');

        $siswa = $query->paginate(20)->withQueryString();
        $angkatan   = Angkatan::orderByDesc('tahun')->get();
        $kelasGrup  = KelasGrup::with('kelasMaster')->orderBy('id')->get();
        $kelas      = Kelas::with('kelasGrup.angkatan')->orderBy('nama_kelas')->get();

        return view('tu.siswa.index', compact(
            'siswa',
            'angkatan',
            'kelasGrup',
            'kelas'
        ));
    }

    public function ajaxSearch(Request $request)
    {
        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'search' => ['nullable', 'string', 'max:100'],
        ]);
        $keyword = trim($validated['q'] ?? $validated['search'] ?? '');

        $siswa = Siswa::query()
            ->select(['id', 'nama', 'nis', 'nisn'])
            ->when($keyword !== '', function ($query) use ($keyword) {
                $query->where(function ($query) use ($keyword) {
                    $query->where('nama', 'like', "%{$keyword}%")
                        ->orWhere('nis', 'like', "%{$keyword}%")
                        ->orWhere('nisn', 'like', "%{$keyword}%");
                });
            })
            ->orderBy('nama')
            ->limit(50)
            ->get();

        return response()->json($siswa);
    }

    /**
     * CREATE
     * - WAJIB kelas_id (rombel)
     */
    public function create(Request $request)
    {
        $kelasId = $request->query('kelas_id');

        if (!$kelasId) {
            return redirect()
                ->route('operator.siswa.index')
                ->with('warning', 'Silakan pilih kelas (rombel) terlebih dahulu');
        }

        $kelas = Kelas::with('kelasGrup.angkatan')->findOrFail($kelasId);
        $angkatan = $kelas->kelasGrup?->angkatan?->tahun ?? '-';

        return view('tu.siswa.create', compact('kelas', 'angkatan'));
    }

    /**
     * STORE
     * - SIMPAN KE ROMBEL
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'kelas_id'       => 'required|exists:kelas,id',
            'nama'           => 'required|string|max:255',
            'nis'            => 'required|numeric|unique:siswa,nis',
            'nisn'           => 'nullable|numeric|unique:siswa,nisn',
            'jenis_kelamin'  => 'required|in:L,P',
            'tanggal_lahir'  => 'nullable|date',
            'alamat'         => 'nullable|string',
            'nama_wali'      => 'nullable|string|max:255',
            'telepon_wali'   => 'nullable|string|max:20',
        ]);

        $kelas = Kelas::with('kelasGrup')->findOrFail($validated['kelas_id']);
        $angkatanId = $kelas->kelasGrup?->angkatan_id;
        $tahunAktif = TahunAjaran::aktif();

        if (!$angkatanId) {
            return back()->withErrors([
                'kelas_id' => 'Kelas harus memiliki Angkatan sebelum siswa ditempatkan.'
            ])->withInput();
        }

        if (!$tahunAktif) {
            return back()->withErrors([
                'kelas_id' => 'Tidak ada Tahun Ajaran aktif untuk membuat penempatan.'
            ])->withInput();
        }

        DB::transaction(function () use ($validated, $request, $angkatanId, $tahunAktif) {
            $siswa = Siswa::create([
                'nama'           => $validated['nama'],
                'nis'            => $validated['nis'],
                'nisn'           => $validated['nisn'] ?? null,
                'jenis_kelamin'  => $validated['jenis_kelamin'],
                'tanggal_lahir'  => $validated['tanggal_lahir'] ?? null,
                'alamat'         => $validated['alamat'] ?? null,
                'nama_wali'      => $validated['nama_wali'] ?? null,
                'telepon_wali'   => $validated['telepon_wali'] ?? null,
                'angkatan_id'    => $angkatanId,
            ]);

            // buat penempatan aktif
            PenempatanSiswa::create([
                'siswa_id'        => $siswa->id,
                'kelas_id'        => $validated['kelas_id'],
                'tahun_ajaran_id' => $tahunAktif->id,
                'tanggal_masuk'   => now(),
                'tanggal_keluar'  => null,
            ]);
        });

        // 🔥 Kalau request AJAX → return JSON
        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Siswa berhasil ditambahkan'
            ]);
        }

        // 🔥 Kalau form biasa → redirect
        return redirect()
            ->route('operator.siswa.index', [
                'angkatan' => Kelas::find($request->kelas_id)->kelasGrup->angkatan_id,
                'rombel' => [$request->kelas_id],
            ])
            ->with('success', 'Siswa berhasil ditambahkan');

    }


    /**
 * AJAX: Ambil Grup Kelas berdasarkan Angkatan
 */
public function ajaxGrup(Request $request)
{
    return KelasGrup::with('kelasMaster')
        ->where('angkatan_id', $request->angkatan_id)
        ->get()
        ->map(function ($g) {
            return [
                'id' => $g->id,
                'label' => 'Kelas ' . $g->kelasMaster->tingkat
            ];
        });
}

public function ajaxKelas(Request $request)
{
    return Kelas::where('kelas_grup_id', $request->kelas_grup_id)
        ->orderBy('nama_kelas')
        ->get(['id', 'nama_kelas']);
}

public function ajaxTable(Request $request)
{
    $rows = Siswa::whereHas('penempatanAktif', function ($q) use ($request) {
        $q->where('kelas_id', $request->kelas_id);
    })
    ->with([
        'penempatanAktif.kelas.kelasGrup.angkatan'
    ])
    ->paginate(10);

    $columns = [
        ['key' => 'nama', 'label' => 'Nama'],
        ['key' => 'nis', 'label' => 'NIS'],
        ['key' => 'nisn', 'label' => 'NISN'],
        [
            'key' => 'penempatanAktif.kelas.nama_kelas',
            'label' => 'Kelas',
        ],
    ];

    $actions = [
        'detail' => 'tu.siswa.show',
        'edit'   => 'tu.siswa.edit',
        'delete' => 'tu.siswa.destroy',
    ];

    return view('components.crud.table-wrapper', [
        'rows'     => $rows,
        'columns'  => $columns,
        'actions'  => $actions,
        'crudMode' => 'normal',
    ]);
}



    /**
     * show
     */
    public function show($id)
    {
        $siswa = Siswa::withTrashed()
            ->with([
                'penempatanAktif.kelas.kelasGrup.angkatan',
                'penempatan' => fn($q) => $q
                ->orderByDesc('tanggal_masuk')
                ->orderByDesc('id')
            ])
            ->findOrFail($id);

        return view('tu.siswa.detail', compact('siswa'));
    }

    public function resetPassword(Request $request, Siswa $siswa, PegawaiChangeWorkflow $workflow)
    {
        $workflow->assertActiveOperator($request->user(), 'operator.students');

        $user = $siswa->user;
        abort_unless(
            $user && $user->role === 'siswa' && $user->approval_status === 'approved' && $user->email,
            409,
            'Akun siswa yang disetujui dan memiliki email diperlukan untuk membuat kartu aktivasi.'
        );

        $resetUrl = route('password.reset', [
            'token' => Password::createToken($user),
            'email' => $user->email,
        ]);

        return response()
            ->view('tu.siswa.account-card', compact('siswa', 'user', 'resetUrl'))
            ->header('Cache-Control', 'no-store, private')
            ->header('Pragma', 'no-cache')
            ->header('Referrer-Policy', 'no-referrer')
            ->header('X-Robots-Tag', 'noindex, nofollow');
    }

    /**
     * EDIT
     */
    public function edit($id)
    {
        $siswa = Siswa::withTrashed()
            ->with('penempatanAktif.kelas.kelasGrup.angkatan')
            ->findOrFail($id);

        $kelas = Kelas::orderBy('nama_kelas')->get();

        return view('tu.siswa.edit', compact('siswa','kelas'));
    }

    /**
     * UPDATE
     */
    public function update(Request $request, $id)
    {
        $siswa = Siswa::withTrashed()->findOrFail($id);

        $request->validate([
            'nama'           => 'required|string|max:255',
            'nis'            => 'missing',
            'nisn'           => 'nullable|string|max:50|unique:siswa,nisn,' . $siswa->id,
            'jenis_kelamin'  => 'required|in:L,P',
            'tanggal_lahir'  => 'nullable|date',
            'alamat'         => 'nullable|string',
            'nama_wali'      => 'nullable|string|max:255',
            'telepon_wali'   => 'nullable|string|max:20',
            'redirect_to'    => 'nullable|url',
        ]);

        DB::transaction(function () use ($request, $siswa) {

            $siswa->update([
                'nama'          => $request->nama,
                'nisn'          => $request->nisn,
                'jenis_kelamin' => $request->jenis_kelamin,
                'tanggal_lahir' => $request->tanggal_lahir,
                'alamat'        => $request->alamat,
                'nama_wali'     => $request->nama_wali,
                'telepon_wali'  => $request->telepon_wali,
            ]);

        });

        if ($request->filled('redirect_to')) {
            return redirect($request->redirect_to)
                ->with('success', 'Data siswa berhasil diperbarui.');
        }

        return redirect()
            ->route('operator.siswa.index')
            ->with('success', 'Data siswa berhasil diperbarui.');
    }

    /**
     * SOFT DELETE / RESTORE / FORCE DELETE
     * (TIDAK DIUBAH)
     */
    public function destroy($id)
    {
        Siswa::findOrFail($id)->delete();
        return back()->with('success', 'Siswa dipindahkan ke trash');
    }

    public function restore($id)
    {
        Siswa::withTrashed()->findOrFail($id)->restore();
        return back()->with('success', 'Data siswa berhasil direstore');
    }

    public function forceDelete($id)
    {
        Siswa::withTrashed()->findOrFail($id)->forceDelete();
        return back()->with('success', 'Data siswa dihapus permanen');
    }

    /**
     * IMPORT EXCEL (SUDAH BENAR)
     */
    public function importExcel(Request $request)
    {
        $request->validate([
            'file' => 'required|mimes:xlsx,xls'
        ]);

        try {

            Excel::import(new SiswaImport, $request->file('file'));

            return back()->with('success', 'Import berhasil.');

        } catch (\Exception $e) {

            return back()->with('error', $e->getMessage());
        }
    }

    public function bulkAction(Request $request)
    {
        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['required', 'integer', 'distinct', 'exists:siswa,id'],
            'action' => ['required', 'in:nonaktifkan,aktifkan'],
        ]);

        $affected = DB::transaction(function () use ($validated) {
            if ($validated['action'] === 'nonaktifkan') {
                return Siswa::whereIn('id', $validated['ids'])
                    ->whereNull('deleted_at')
                    ->delete();
            }

            return Siswa::withTrashed()
                ->whereIn('id', $validated['ids'])
                ->onlyTrashed()
                ->restore();
        });

        if ($affected === 0) {
            return back()
                ->with('error', 'Tidak ada perubahan: semua siswa sudah memiliki status tersebut.')
                ->with('bulk_action_success', false);
        }

        $actionLabel = $validated['action'] === 'nonaktifkan' ? 'dinonaktifkan' : 'diaktifkan';

        return back()
            ->with('success', "{$affected} siswa berhasil {$actionLabel}.")
            ->with('bulk_action_success', true);
    }
}
