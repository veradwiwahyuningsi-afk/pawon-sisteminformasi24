<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use InvalidArgumentException;

/** «entity» Komposisi menu. Tabel tanpa kolom id: tulis lewat upsert(), jangan $model->save(). */
class BahanMenu extends Model
{
    protected $table = 'bahan_menu';

    protected $primaryKey = null;

    public $incrementing = false;

    public $timestamps = false;

    protected $fillable = ['menu_id', 'bahan_id', 'jumlah_per_porsi'];

    protected function casts(): array
    {
        return ['jumlah_per_porsi' => 'decimal:3'];
    }

    public function menu(): BelongsTo
    {
        return $this->belongsTo(Menu::class);
    }

    public function bahan(): BelongsTo
    {
        return $this->belongsTo(Bahan::class);
    }

    public function hitungKebutuhan(int $jumlahPorsi): string
    {
        if ($jumlahPorsi < 0) {
            throw new InvalidArgumentException('Jumlah porsi tidak boleh negatif.');
        }

        return number_format((float) $this->jumlah_per_porsi * $jumlahPorsi, 3, '.', '');
    }
}
