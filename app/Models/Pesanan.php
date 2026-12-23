<?php

namespace App\Models;

use App\Enums\KondisiMasakanBatal;
use App\Enums\PosisiMeja;
use App\Enums\StatusPesanan;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Validation\ValidationException;

/** «entity» Pesanan: data, relasi, cast, dan scope. Aturan bisnis ada di KontrolPesanan. */
class Pesanan extends Model
{
    protected $table = 'pesanan';

    protected $fillable = [
        'cabang_id', 'dibuat_oleh', 'nomor_meja', 'posisi_meja', 'status', 'total_harga',
        'waktu_pesan', 'waktu_siap', 'alasan_pembatalan', 'kondisi_masakan_batal',
    ];

    protected $attributes = ['status' => 'Menunggu', 'total_harga' => 0];

    protected function casts(): array
    {
        return [
            'status' => StatusPesanan::class,
            'posisi_meja' => PosisiMeja::class,
            'kondisi_masakan_batal' => KondisiMasakanBatal::class,
            'total_harga' => 'integer',
            'waktu_pesan' => 'datetime',
            'waktu_siap' => 'datetime',
        ];
    }

    public function cabang(): BelongsTo
    {
        return $this->belongsTo(Cabang::class, 'cabang_id');
    }

    public function dibuatOleh(): BelongsTo
    {
        return $this->belongsTo(AkunPengguna::class, 'dibuat_oleh');
    }

    public function item(): HasMany
    {
        return $this->hasMany(ItemPesanan::class, 'pesanan_id');
    }

    public function transaksi(): HasOne
    {
        return $this->hasOne(Transaksi::class, 'pesanan_id');
    }

    /** UC-03: yang lebih dulu masuk, lebih dulu dimasak. */
    public function scopeAntreanDapurFifo(Builder $query): Builder
    {
        return $query->whereIn('status', [StatusPesanan::Menunggu->value, StatusPesanan::Dimasak->value])
            ->orderBy('created_at')->orderBy('id');
    }

    /** UC-04: daftar untuk pelayan. */
    public function scopeSiapAntar(Builder $query): Builder
    {
        return $query->where('status', StatusPesanan::SiapAntar->value);
    }

    /**
     * Simpan hanya jika status di database masih sama dengan yang tadi dibaca.
     * Mencegah dua aksi bersamaan saling menimpa (juga pada SQLite, yang mengabaikan lockForUpdate).
     */
    public function perbaruiJikaStatusTetap(array $atribut): void
    {
        $jumlah = static::query()->whereKey($this->id)
            ->where('status', $this->status->value)
            ->update($atribut);

        if ($jumlah !== 1) {
            throw ValidationException::withMessages(['status' => 'Status pesanan sudah berubah. Muat ulang.']);
        }

        $this->refresh();
    }
}
