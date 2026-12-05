<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Models\NomorSurat;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class NomorSuratGuruController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | INDEX
    |--------------------------------------------------------------------------
    */
    public function index(Request $request)
    {
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
        ]);
        $search = trim($validated['search'] ?? '');

        $nomorSurat = NomorSurat::where(
                'user_id',
                Auth::id()
            )
            ->when($search !== '', fn ($query) => $query->where(
                'nomor_surat',
                'like',
                '%'.$search.'%'
            ))
            ->latest()
            ->paginate(25)
            ->withQueryString();

        return view('guru.nomor-surat.index',
            compact('nomorSurat', 'search')
        );
    }

    /*
    |--------------------------------------------------------------------------
    | GENERATE
    |--------------------------------------------------------------------------
    */
    public function generate()
    {
        /*
        |--------------------------------------------------------------------------
        | AMBIL NOMOR TERAKHIR GLOBAL
        |--------------------------------------------------------------------------
        */
        $last = NomorSurat::latest()->first();

        $urutan = 1;

        if ($last) {

            preg_match(
                '/421\.1\/(\d+)\//',
                $last->nomor_surat,
                $matches
            );

            if (isset($matches[1])) {

                $urutan = (int) $matches[1] + 1;

            }
        }

        /*
        |--------------------------------------------------------------------------
        | FORMAT NOMOR
        |--------------------------------------------------------------------------
        */
        $nomorUrut = str_pad(
            $urutan,
            3,
            '0',
            STR_PAD_LEFT
        );

        $bulanRomawi = [
            1 => 'I',
            2 => 'II',
            3 => 'III',
            4 => 'IV',
            5 => 'V',
            6 => 'VI',
            7 => 'VII',
            8 => 'VIII',
            9 => 'IX',
            10 => 'X',
            11 => 'XI',
            12 => 'XII'
        ];

        $bulan = $bulanRomawi[now()->month];

        $tahun = now()->year;

        $nomorSurat = "421.1/{$nomorUrut}/SDNMkj/{$bulan}/{$tahun}";

        /*
        |--------------------------------------------------------------------------
        | SIMPAN
        |--------------------------------------------------------------------------
        */
        NomorSurat::create([

            'user_id' => Auth::id(),

            'pengirim' => Auth::user()->role,

            'nomor_surat' => $nomorSurat,

            'status' => 'digunakan'

        ]);

        return redirect()
            ->back()
            ->with(
                'success',
                'Nomor surat berhasil dibuat'
            );
    }
}