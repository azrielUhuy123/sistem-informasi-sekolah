<?php

namespace App\Http\Controllers\Tu;

use App\Http\Controllers\Controller;
use App\Models\Ekskul;
use App\Models\Guru;
use Illuminate\Http\Request;

class EkskulController extends Controller
{
    public function index(Request $request)
    {
        $query = Ekskul::with('guru.pegawai');

        if ($request->filled('q')) {
            $keyword = trim($request->input('q'));

            $query->where(function ($query) use ($keyword) {
                $query->where('nama', 'like', '%' . $keyword . '%')
                    ->orWhere('deskripsi', 'like', '%' . $keyword . '%')
                    ->orWhereHas('guru.pegawai', function ($query) use ($keyword) {
                        $query->where('nama', 'like', '%' . $keyword . '%');
                    });
            });
        }

        $ekskuls = $query
            ->latest()
            ->paginate(20)
            ->appends($request->query());

        return view(
            'tu.ekskul.index',
            compact('ekskuls')
        );
    }

    public function create()
    {
        $guru = Guru::with('pegawai')
            ->get()
            ->sortBy('pegawai.nama');
            

        return view(
            'tu.ekskul.create',
            compact('guru')
        );
    }

    public function store(Request $request)
    {
        Ekskul::create($request->all());

        return redirect()
            ->route('operator.ekskul.index')
            ->with(
                'success',
                'Ekskul berhasil ditambahkan'
            );
    }

    public function edit(Ekskul $ekskul)
    {
        $guru = Guru::with('pegawai')
            ->get()
            ->sortBy('pegawai.nama');
           

        return view(
            'tu.ekskul.edit',
            compact(
                'ekskul',
                'guru'
            )
        );
    }

    public function update(
        Request $request,
        Ekskul $ekskul
    ) {

        $ekskul->update($request->all());

        return redirect()
            ->route('operator.ekskul.index')
            ->with(
                'success',
                'Ekskul berhasil diupdate'
            );
    }

    public function destroy(Ekskul $ekskul)
    {
        $ekskul->delete();

        return back()->with(
            'success',
            'Ekskul berhasil dihapus'
        );
    }
}