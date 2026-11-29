<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PindahanOrangtua extends Model
{
    protected $table = 'pindahan_orangtua';

    protected $guarded = [];

    public function pendaftar()
    {
        return $this->belongsTo(PindahanPendaftar::class, 'pindahan_pendaftar_id');
    }
}
