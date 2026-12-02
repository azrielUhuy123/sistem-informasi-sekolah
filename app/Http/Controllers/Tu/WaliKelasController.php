<?php

namespace App\Http\Controllers\Tu;

use App\Http\Controllers\Controller;
use App\Models\WaliKelas;
use App\Models\Guru;
use App\Models\Kelas;
use App\Models\TahunAjaran;
use Illuminate\Http\Request;

class WaliKelasController extends Controller
{
    /**
     * INDEX
     */
    public function index()
    {
        $wali = WaliKelas::with(['guru', 'kelas', 'tahun'])
            ->orderBy('tahun_ajaran_id', 'desc') 
            ->paginate(20);

        return view('tu.walikelas.index', compact('wali'));
    }

    /**
     * CREATE PAGE
     */
    public function create()
    {
        $guru = Guru::with('pegawai')
    ->get()
    ->sortBy('pegawai.nama');
        $kelas = Kelas::orderBy('nama_kelas')->get();
        $tahun = TahunAjaran::orderBy('tahun', 'desc')
                    ->orderBy('semester', 'desc')
                    ->get();

        return view('tu.walikelas.create', compact('guru', 'kelas', 'tahun'));
    }

    /**
     * STORE
     */
    public function store(Request $request)
    {
        $request->validate([
            'guru_id'          => 'required|exists:guru,id',
            'kelas_id'         => 'required|exists:kelas,id',
            'tahun_ajaran_id'  => 'required|exists:tahun_ajaran,id', 
        ]);

        // ❗ CEK DUPLIKAT KELAS + TAHUN AJARAN
        $cek = WaliKelas::where('kelas_id', $request->kelas_id)
            ->where('tahun_ajaran_id', $request->tahun_ajaran_id) 
            ->first();

        if ($cek) {
            return back()
                ->withErrors([
                    'kelas_id' => 'Kelas ini sudah memiliki wali kelas pada tahun ajaran tersebut!'
                ])
                ->withInput();
        }

        // SIMPAN DATA
        WaliKelas::create([
            'guru_id'         => $request->guru_id,
            'kelas_id'        => $request->kelas_id,
            'tahun_ajaran_id' => $request->tahun_ajaran_id, 
        ]);

        return redirect()
            ->route('operator.walikelas.index')
            ->with('success', 'Wali kelas berhasil ditambahkan');
    }

    /**
     * DELETE
     */
    public function destroy($id)
    {
        $wali = WaliKelas::findOrFail($id);
        $wali->delete();

        return back()->with('success', 'Wali kelas berhasil dihapus');
    }
}
