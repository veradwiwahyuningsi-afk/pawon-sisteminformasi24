<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MenuCabang extends Model
{
    protected $table = 'menu_cabang';

    protected $fillable = ['menu_id', 'cabang_id', 'harga', 'tersedia'];

    protected function casts(): array
    {
        return ['tersedia' => 'boolean'];
    }

    public function menu(): BelongsTo
    {
        return $this->belongsTo(Menu::class, 'menu_id');
    }
}
