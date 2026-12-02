<?php

namespace App\Http\Controllers\Tu;

use App\Exports\PengajuanSuratAgendaExport;
use App\Http\Controllers\Controller;
use App\Models\PengajuanSurat;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;
use Maatwebsite\Excel\Facades\Excel;

class PengajuanSuratController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | INDEX
    |--------------------------------------------------------------------------
    */
    public function index(Request $request)
    {
        $filters = $this->validatedFilters($request);
        $pengajuan = $this->filteredQuery($filters)
            ->latest()
            ->paginate(25)
            ->withQueryString();

        return view(
            'tu.pengajuan-surat.index',
            [
                'pengajuan' => $pengajuan,
                'search' => $filters['search'],
                'kategoriOptions' => $filters['kategoriOptions'],
                'selectedKategori' => $filters['selectedKategori'],
                'selectedStatus' => $filters['selectedStatus'],
                'statusOptions' => $filters['statusOptions'],
            ]
        );
    }

    public function exportExcel(Request $request)
    {
        $filters = $this->validatedFilters($request);
        $pengajuan = $this->filteredQuery($filters)
            ->latest()
            ->get();

        return Excel::download(
            new PengajuanSuratAgendaExport($pengajuan),
            'buku-agenda-surat.xlsx'
        );
    }

    private function validatedFilters(Request $request): array
    {
        $kategoriOptions = PengajuanSurat::query()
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
            'kategori.*' => ['string', 'max:100', Rule::in($kategoriOptions)],
            'status' => ['sometimes', 'array'],
            'status.*' => ['string', Rule::in(array_column($statusOptions, 'value'))],
        ]);

        return [
            'search' => trim($validated['search'] ?? ''),
            'selectedKategori' => array_values($validated['kategori'] ?? []),
            'selectedStatus' => array_values($validated['status'] ?? []),
            'kategoriOptions' => $kategoriOptions,
            'statusOptions' => $statusOptions,
        ];
    }

    private function filteredQuery(array $filters): Builder
    {
        return PengajuanSurat::query()
            ->with(['user:id,name', 'validator:id,name'])
            ->when($filters['search'] !== '', function ($query) use ($filters) {
                $search = $filters['search'];
                $query->where(function ($query) use ($search) {
                    $query->where('nama_surat', 'like', "%{$search}%")
                        ->orWhere('kategori_surat', 'like', "%{$search}%");
                });
            })
            ->when(
                $filters['selectedKategori'] !== [],
                fn ($query) => $query->whereIn('kategori_surat', $filters['selectedKategori'])
            )
            ->when(
                $filters['selectedStatus'] !== [],
                fn ($query) => $query->whereIn('status', $filters['selectedStatus'])
            );
    }

    /*
    |--------------------------------------------------------------------------
    | CREATE
    |--------------------------------------------------------------------------
    */
    public function create()
    {
        return view('tu.pengajuan-surat.create');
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

            'user_id'         => Auth::id(),

            // PENGIRIM OTOMATIS
            'pengirim'        => Auth::user()->role,

            'nama_surat'      => $request->nama_surat,
            'kategori_surat'  => $request->kategori_surat,
            'perihal'         => $request->perihal,
            'tujuan_surat'    => $request->tujuan_surat,

            'file_surat'      => $namaFile,

            'status'          => 'draft'

        ]);

        return redirect()
            ->route('operator.pengajuan-surat.index')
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

        return view(
            'tu.pengajuan-surat.show',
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

        return view(
            'tu.pengajuan-surat.edit',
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
            ->route('operator.pengajuan-surat.index')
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
            ->route('operator.pengajuan-surat.index')
            ->with(
                'success',
                'Pengajuan surat berhasil dihapus'
            );
    }
}