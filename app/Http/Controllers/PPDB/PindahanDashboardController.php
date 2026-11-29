<?php

namespace App\Http\Controllers\PPDB;

use App\Http\Controllers\Controller;
use App\Models\PindahanPendaftar;
use App\Models\PindahanSetting;

class PindahanDashboardController extends Controller
{
    public function index()
    {
        $tahunAjaranId = current_tahun_id();
        $setting = PindahanSetting::where('tahun_ajaran_id', $tahunAjaranId)
            ->orderByDesc('id')
            ->first();

        $pendaftarTahunAjaran = PindahanPendaftar::where('tahun_ajaran_id', $tahunAjaranId);

        $total = (clone $pendaftarTahunAjaran)->count();
        $pending = (clone $pendaftarTahunAjaran)->whereIn('status', ['pending', 'verifikasi'])->count();
        $diterima = (clone $pendaftarTahunAjaran)->where('status', 'diterima')->count();
        $ditolak = (clone $pendaftarTahunAjaran)->where('status', 'ditolak')->count();

        $kuota = $setting?->kuota ?? 0;
        $sisaKuota = max(0, $kuota - $diterima);
        $persentase = $kuota > 0 ? round(($diterima / $kuota) * 100) : 0;
        $statusPindahan = $setting?->status;

        return view('ppdb.pindahan.admin.dashboard', compact(
            'total',
            'pending',
            'diterima',
            'ditolak',
            'kuota',
            'sisaKuota',
            'persentase',
            'statusPindahan',
            'setting'
        ));
    }
}
