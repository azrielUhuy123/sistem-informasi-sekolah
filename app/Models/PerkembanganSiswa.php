<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PerkembanganSiswa extends Model
{
    protected $table = 'perkembangan_siswa';

    public const LABEL_PERKEMBANGAN = [
        'baik' => 'Baik',
        'cukup' => 'Cukup',
        'perlu_perhatian' => 'Perlu Perhatian',
        'perlu_ditindak' => 'Perlu Ditindak',
    ];

    protected $fillable = [

        'siswa_id',
        'kelas_id',
        'guru_id',
        'tahun_ajaran_id',
        'semester',
        'karakter',
        'sosial',
        'disiplin',
        'kebersihan',
        'catatan',
        'label_perkembangan',

    ];

    public function siswa()
    {
        return $this->belongsTo(Siswa::class);
    }

    public function kelas()
    {
        return $this->belongsTo(Kelas::class);
    }

    public function guru()
    {
        return $this->belongsTo(Guru::class);
    }

    public function tahunAjaran()
    {
        return $this->belongsTo(TahunAjaran::class);
    }
}