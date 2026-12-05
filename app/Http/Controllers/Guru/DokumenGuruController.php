<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\Dokumen;
use Illuminate\Validation\Rule;

class DokumenGuruController extends Controller
{
    public function index(Request $request)
    {
        $kategoriOptions = Dokumen::query()
            ->where('jenis_dokumen', 'sekolah')
            ->whereNotNull('kategori_surat')
            ->where('kategori_surat', '<>', '')
            ->distinct()
            ->orderBy('kategori_surat')
            ->pluck('kategori_surat')
            ->map(fn ($kategori) => [
                'value' => $kategori,
                'label' => $kategori,
            ])
            ->values()
            ->all();

        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'kategori' => ['nullable', 'array'],
            'kategori.*' => [
                'required',
                'string',
                'distinct',
                Rule::in(collect($kategoriOptions)->pluck('value')->all()),
            ],
        ]);

        $search = trim($validated['search'] ?? '');
        $selectedKategori = $validated['kategori'] ?? [];
        $dokumen = Dokumen::query()
            ->where('jenis_dokumen', 'sekolah')
            ->when(
                $selectedKategori !== [],
                fn ($query) => $query->whereIn('kategori_surat', $selectedKategori)
            )
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($subQuery) use ($search) {
                    $subQuery
                        ->where('nama_surat', 'like', '%'.$search.'%')
                        ->orWhere('kategori_surat', 'like', '%'.$search.'%');
                });
            })
            ->latest()
            ->paginate(25)
            ->withQueryString();

        return view('guru.dokumen.index', compact(
            'dokumen',
            'kategoriOptions',
            'selectedKategori',
            'search'
        ));
    }
}