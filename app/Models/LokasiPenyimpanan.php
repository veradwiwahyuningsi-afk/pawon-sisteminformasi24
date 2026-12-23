<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** Entity «LokasiPenyimpanan»: RUMAH_PUSAT | CABANG_UTAMA | CABANG_KLATEN. */
class LokasiPenyimpanan extends Model
{
    protected $table = 'lokasi_penyimpanan';

    protected $fillable = ['kode', 'nama', 'alamat', 'cabang_id'];
}
