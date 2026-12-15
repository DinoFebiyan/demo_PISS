<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ReferensiTari extends Model
{
    protected $table = 'referensi_tari';

    protected $fillable = [
        'nama_tari',
        'kategori',
        'gambar_referensi',
        'nama_busana',
        'gerakan_khas',
        'filosofi',
    ];
}
