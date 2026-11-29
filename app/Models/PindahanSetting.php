<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PindahanSetting extends Model
{
    protected $table = 'pindahan_settings';

    protected $guarded = [];

    public function tahunAjaran()
    {
        return $this->belongsTo(TahunAjaran::class);
    }
}
