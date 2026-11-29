<?php

namespace App\Http\Controllers\SuperAdmin;

use App\Http\Controllers\Controller;
use App\Models\Guru;
use App\Support\GuruDirectoryTable;
use Illuminate\Http\Request;

class GuruController extends Controller
{
    public function index(Request $request)
    {
        $gurus = GuruDirectoryTable::paginate($request);

        return view('superadmin.guru.index', compact('gurus'));
    }

    public function show(Guru $guru)
    {
        $guru->load([
            'pegawai',
            'user',
            'waliKelas.kelas',
            'pengampuMapel.mapel',
        ]);

        $pegawai = $guru;

        return view(
            'superadmin.guru.show',
            compact('pegawai')
        );
    }
}
