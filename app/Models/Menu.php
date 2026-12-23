<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

/** Entity «Menu»; harga dan ketersediaan per cabang ada di MenuCabang. */
class Menu extends Model
{
    use SoftDeletes;

    protected $table = 'menu';

    protected $fillable = ['nama', 'kategori', 'varian', 'harga_min', 'harga_maks'];

    protected function casts(): array
    {
        return ['varian' => 'array'];
    }

    public function perCabang(): HasMany
    {
        return $this->hasMany(MenuCabang::class, 'menu_id');
    }
}