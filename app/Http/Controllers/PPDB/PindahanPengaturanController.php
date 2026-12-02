<?php

namespace App\Http\Controllers\PPDB;

use App\Http\Controllers\Controller;
use App\Models\PindahanSetting;
use App\Models\TahunAjaran;
use Illuminate\Http\Request;

class PindahanPengaturanController extends Controller
{
    public function index()
    {
        $tahunAjaranId = request('tahun_ajaran_id') ?? current_tahun_id();
        $semester = request('semester', 'ganjil');

        $setting = PindahanSetting::where('tahun_ajaran_id', $tahunAjaranId)
            ->where('semester', $semester)
            ->first() ?? new PindahanSetting([
                'tahun_ajaran_id' => $tahunAjaranId,
                'semester' => $semester,
            ]);

        $tahunAjaran = TahunAjaran::orderByDesc('id')->get();

        return view('ppdb.pindahan.admin.pengaturan', compact('setting', 'tahunAjaran', 'semester'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'tahun_ajaran_id' => ['required', 'exists:tahun_ajaran,id'],
            'semester' => ['required', 'in:ganjil,genap'],
            'tanggal_mulai' => ['required', 'date'],
            'tanggal_selesai' => ['required', 'date', 'after_or_equal:tanggal_mulai'],
            'kuota' => ['required', 'integer', 'min:1'],
            'status' => ['required', 'in:dibuka,ditutup'],
        ]);

        PindahanSetting::updateOrCreate(
            [
                'tahun_ajaran_id' => $request->tahun_ajaran_id,
                'semester' => $request->semester,
            ],
            [
                'tanggal_mulai' => $request->tanggal_mulai,
                'tanggal_selesai' => $request->tanggal_selesai,
                'kuota' => $request->kuota,
                'status' => $request->status,
            ]
        );

        return redirect()
            ->route('operator.pindahan.pengaturan.index', [
                'tahun_ajaran_id' => $request->tahun_ajaran_id,
                'semester' => $request->semester,
            ])
            ->with('success', 'Pengaturan Siswa Pindahan berhasil disimpan');
    }
}
