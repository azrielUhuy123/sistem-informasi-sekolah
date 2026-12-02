<?php

namespace App\Exports;

use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class PengajuanSuratAgendaExport implements FromCollection, WithHeadings, WithMapping, ShouldAutoSize
{
    private int $rowNumber = 0;

    public function __construct(private Collection $pengajuan)
    {
    }

    public function collection(): Collection
    {
        return $this->pengajuan;
    }

    public function headings(): array
    {
        return [
            'No',
            'Tanggal Pengajuan',
            'Nama Surat',
            'Kategori',
            'Perihal',
            'Tujuan Surat',
            'Pengaju',
            'Peran Pengaju',
            'Status',
            'Validator',
            'Tanggal Validasi',
        ];
    }

    public function map($pengajuan): array
    {
        return [
            ++$this->rowNumber,
            $pengajuan->created_at
                ? Carbon::parse($pengajuan->created_at)->format('d/m/Y H:i')
                : null,
            $pengajuan->nama_surat,
            $pengajuan->kategori_surat,
            $pengajuan->perihal,
            $pengajuan->tujuan_surat,
            $pengajuan->user?->name,
            $pengajuan->pengirim,
            $this->statusLabel($pengajuan->status),
            $pengajuan->validator?->name,
            $pengajuan->validated_at
                ? Carbon::parse($pengajuan->validated_at)->format('d/m/Y H:i')
                : null,
        ];
    }

    private function statusLabel(string $status): string
    {
        return [
            'draft' => 'Draft',
            'pending' => 'Menunggu Validasi',
            'disetujui' => 'Valid',
            'ditolak' => 'Ditolak',
        ][$status] ?? $status;
    }
}
