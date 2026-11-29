<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PindahanPendaftar extends Model
{
    protected $table = 'pindahan_pendaftar';

    protected $guarded = [];

    public const JENIS_REGISTRASI_LABELS = [
        '01' => '01) Siswa Baru',
        '02' => '02) Pindahan',
        '03' => '03) Kembali Bersekolah',
    ];

    public const TINGKAT_TUJUAN_OPTIONS = ['I', 'II', 'III', 'IV', 'V', 'VI'];

    public function getJenisRegistrasiLabelAttribute(): string
    {
        return self::JENIS_REGISTRASI_LABELS[$this->jenis_registrasi] ?? $this->jenis_registrasi;
    }

    public function siswa()
    {
        return $this->belongsTo(Siswa::class, 'siswa_id');
    }

    public function orangtua()
    {
        return $this->hasMany(PindahanOrangtua::class, 'pindahan_pendaftar_id');
    }

    public function ayah()
    {
        return $this->hasOne(PindahanOrangtua::class, 'pindahan_pendaftar_id')->where('jenis', 'ayah');
    }

    public function ibu()
    {
        return $this->hasOne(PindahanOrangtua::class, 'pindahan_pendaftar_id')->where('jenis', 'ibu');
    }

    public function tahunAjaran()
    {
        return $this->belongsTo(TahunAjaran::class);
    }
}
