<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Models\PengajuanSurat;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Validation\Rule;

class PengajuanSuratController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | INDEX
    |--------------------------------------------------------------------------
    */
    public function index(Request $request)
    {
        $kategoriOptions = PengajuanSurat::query()
            ->where('user_id', auth()->id())
            ->whereNotNull('kategori_surat')
            ->distinct()
            ->orderBy('kategori_surat')
            ->pluck('kategori_surat')
            ->values()
            ->all();
        $statusOptions = [
            ['value' => 'draft', 'label' => 'Draft'],
            ['value' => 'pending', 'label' => 'Menunggu Validasi'],
            ['value' => 'disetujui', 'label' => 'Valid'],
            ['value' => 'ditolak', 'label' => 'Ditolak'],
        ];

        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'kategori' => ['sometimes', 'array'],
            'kategori.*' => [
                'string',
                'max:100',
                Rule::in($kategoriOptions),
            ],
            'status' => ['sometimes', 'array'],
            'status.*' => [
                'string',
                Rule::in(array_column($statusOptions, 'value')),
            ],
        ]);

        $search = trim($validated['search'] ?? '');
        $selectedKategori = array_values($validated['kategori'] ?? []);
        $selectedStatus = array_values($validated['status'] ?? []);
        $pengajuan = PengajuanSurat::query()
            ->where('user_id', auth()->id())
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($subQuery) use ($search) {
                    $subQuery
                        ->where('nama_surat', 'like', '%'.$search.'%')
                        ->orWhere('kategori_surat', 'like', '%'.$search.'%');
                });
            })
            ->when(
                $selectedKategori !== [],
                fn ($query) => $query->whereIn('kategori_surat', $selectedKategori)
            )
            ->when(
                $selectedStatus !== [],
                fn ($query) => $query->whereIn('status', $selectedStatus)
            )
            ->latest()
            ->paginate(25)
            ->withQueryString();

        return view('guru.pengajuan-surat.index', compact(
            'pengajuan',
            'search',
            'kategoriOptions',
            'selectedKategori',
            'selectedStatus',
            'statusOptions'
        ));
    }

    /*
    |--------------------------------------------------------------------------
    | CREATE
    |--------------------------------------------------------------------------
    */
    public function create()
    {
        return view('guru.pengajuan-surat.create');
    }

    /*
    |--------------------------------------------------------------------------
    | STORE
    |--------------------------------------------------------------------------
    */
    public function store(Request $request)
    {
        $request->validate([

            'nama_surat'     => 'required',
            'kategori_surat' => 'required',
            'perihal'        => 'required',
            'tujuan_surat'   => 'required',
            'file_surat'     => 'required|mimes:pdf,doc,docx'

        ]);

        /*
        |--------------------------------------------------------------------------
        | UPLOAD FILE
        |--------------------------------------------------------------------------
        */
        $file = $request->file('file_surat');

        $namaFile = time() . '_' . $file->getClientOriginalName();

        $file->move(
            public_path('uploads/pengajuan-surat'),
            $namaFile
        );

        /*
        |--------------------------------------------------------------------------
        | SIMPAN DATABASE
        |--------------------------------------------------------------------------
        */
        PengajuanSurat::create([

            'user_id'         => auth()->id(),
            'nama_surat'      => $request->nama_surat,
            'kategori_surat'  => $request->kategori_surat,
            'perihal'         => $request->perihal,
            'tujuan_surat'    => $request->tujuan_surat,
            'pengirim'        => 'guru',
            'file_surat'      => $namaFile,
            'status'          => 'draft',

        ]);

        return redirect()
            ->route($this->assignmentRoutePrefix() . '.pengajuan-surat.index')
            ->with(
                'success',
                'Pengajuan surat berhasil dibuat'
            );
    }

    /*
    |--------------------------------------------------------------------------
    | SHOW
    |--------------------------------------------------------------------------
    */
    public function show($id)
    {
        $pengajuan = PengajuanSurat::findOrFail($id);

        return view('guru.pengajuan-surat.show',
            compact('pengajuan')
        );
    }

    /*
    |--------------------------------------------------------------------------
    | EDIT
    |--------------------------------------------------------------------------
    */
    public function edit($id)
    {
        $pengajuan = PengajuanSurat::findOrFail($id);

        return view('guru.pengajuan-surat.edit',
            compact('pengajuan')
        );
    }

    /*
    |--------------------------------------------------------------------------
    | UPDATE
    |--------------------------------------------------------------------------
    */
    public function update(Request $request, $id)
    {
        $pengajuan = PengajuanSurat::findOrFail($id);

        $request->validate([

            'nama_surat'     => 'required',
            'kategori_surat' => 'required',
            'perihal'        => 'required',
            'tujuan_surat'   => 'required',

        ]);

        /*
        |--------------------------------------------------------------------------
        | DATA UPDATE
        |--------------------------------------------------------------------------
        */
        $data = [

            'nama_surat'      => $request->nama_surat,
            'kategori_surat'  => $request->kategori_surat,
            'perihal'         => $request->perihal,
            'tujuan_surat'    => $request->tujuan_surat,

            /*
            |--------------------------------------------------------------------------
            | RESET VALIDASI
            |--------------------------------------------------------------------------
            */
            'status'          => 'draft',
            'validated_by'    => null,
            'validated_at'    => null,

        ];

        /*
        |--------------------------------------------------------------------------
        | UPDATE FILE BARU
        |--------------------------------------------------------------------------
        */
        if ($request->hasFile('file_surat')) {

            // HAPUS FILE LAMA
            $oldFile = public_path(
                'uploads/pengajuan-surat/' . $pengajuan->file_surat
            );

            if (File::exists($oldFile)) {

                File::delete($oldFile);

            }

            // SIMPAN FILE BARU
            $file = $request->file('file_surat');

            $namaFile = time() . '_' . $file->getClientOriginalName();

            $file->move(
                public_path('uploads/pengajuan-surat'),
                $namaFile
            );

            $data['file_surat'] = $namaFile;
        }

        $pengajuan->update($data);

        return redirect()
            ->route($this->assignmentRoutePrefix() . '.pengajuan-surat.index')
            ->with(
                'success',
                'Pengajuan surat berhasil diupdate'
            );
    }

    /*
    |--------------------------------------------------------------------------
    | DESTROY
    |--------------------------------------------------------------------------
    */
    public function destroy($id)
    {
        $pengajuan = PengajuanSurat::findOrFail($id);

        /*
        |--------------------------------------------------------------------------
        | HAPUS FILE SURAT
        |--------------------------------------------------------------------------
        */
        $fileSurat = public_path(
            'uploads/pengajuan-surat/' . $pengajuan->file_surat
        );

        if (File::exists($fileSurat)) {

            File::delete($fileSurat);

        }

        $pengajuan->delete();

        return redirect()
            ->route($this->assignmentRoutePrefix() . '.pengajuan-surat.index')
            ->with(
                'success',
                'Pengajuan surat berhasil dihapus'
            );
    }

    private function assignmentRoutePrefix(): string
    {
        return session('active_penugasan') === 'wali'
            ? 'walikelas'
            : 'guru-bidang';
    }
}