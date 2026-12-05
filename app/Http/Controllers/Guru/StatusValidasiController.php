<?php

namespace App\Http\Controllers\Guru;

use App\Http\Controllers\Controller;
use App\Models\PengajuanJadwal;
use Illuminate\Support\Facades\Auth;
use Illuminate\Http\Request;

class StatusValidasiController extends Controller
{
    public function index(Request $request)
    {
        $guruId = Auth::user()->guru->id;
        $validated = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', 'array'],
            'status.*' => ['string', 'in:submitted,approved,rejected'],
        ]);
        $search = trim($validated['search'] ?? '');
        $selectedStatuses = array_values(array_unique(array_filter(
            $validated['status'] ?? [],
            static fn ($status): bool => is_string($status) && $status !== ''
        )));

        $query = PengajuanJadwal::with([
            'kelas',
            'mapel',
            'hari',
            'jamPelajaran',
        ])
            ->where('guru_id', $guruId)
            ->where('tahun_ajaran_id', current_tahun_id())
            ->whereIn('status', ['submitted', 'approved', 'rejected'])
            ->when($selectedStatuses !== [], fn ($query) => $query->whereIn('status', $selectedStatuses))
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('catatan', 'like', '%' . $search . '%')
                        ->orWhereHas('kelas', fn ($query) => $query->where('nama_kelas', 'like', '%' . $search . '%'))
                        ->orWhereHas('mapel', fn ($query) => $query->where('nama_mapel', 'like', '%' . $search . '%'))
                        ->orWhereHas('hari', fn ($query) => $query->where('nama', 'like', '%' . $search . '%'))
                        ->orWhereHas('jamPelajaran', function ($query) use ($search) {
                            $query->where('jam_ke', 'like', '%' . $search . '%')
                                ->orWhere('mulai', 'like', '%' . $search . '%')
                                ->orWhere('selesai', 'like', '%' . $search . '%');
                        });
                });
            })
            ->latest('updated_at');

        $jadwals = $query->paginate(20)->withQueryString();

        return view('guru.status-validasi.index', [
            'jadwals' => $jadwals,
            'search' => $search,
            'selectedStatuses' => $selectedStatuses,
            'statusOptions' => [
                ['value' => 'submitted', 'label' => 'Pending'],
                ['value' => 'approved', 'label' => 'Disetujui'],
                ['value' => 'rejected', 'label' => 'Ditolak'],
            ],
            'columns' => [
                'day' => ['label' => 'Hari', 'width' => '8rem'],
                'period' => ['label' => 'Jam', 'width' => '10rem'],
                'subject' => ['label' => 'Mata Pelajaran'],                                     
                'class' => ['label' => 'Kelas', 'width' => '8rem'],                                                
                'status' => ['label' => 'Status', 'width' => '10rem'],
                'note' => ['label' => 'Catatan'],
            ],
        ]);
    }
}