<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Bahan extends Model
{
    use SoftDeletes; // kolom deleted_at sudah dibuat migrasi sesi0

    protected $table = 'bahan';

    protected $fillable = ['nama', 'satuan', 'stok_minimum'];

    public function stok(): HasMany
    {
        return $this->hasMany(StokBahan::class, 'bahan_id');
    }
}
