<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** «entity» satu baris menu di dalam Pesanan. */
class ItemPesanan extends Model
{
    protected $table = 'item_pesanan';

    protected $fillable = ['pesanan_id', 'menu_id', 'varian', 'jumlah', 'harga_satuan', 'subtotal'];

    protected function casts(): array
    {
        return ['jumlah' => 'integer', 'harga_satuan' => 'integer', 'subtotal' => 'integer'];
    }

    public function pesanan(): BelongsTo
    {
        return $this->belongsTo(Pesanan::class, 'pesanan_id');
    }

    public function menu(): BelongsTo
    {
        return $this->belongsTo(Menu::class, 'menu_id');
    }
}
