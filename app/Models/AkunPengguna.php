<?php

namespace App\Models;

use App\Enums\PeranPengguna;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Support\Facades\Hash;

/** Entity «AkunPengguna» (UML): username + PIN (hash) + peran + aktif + cabang. */
class AkunPengguna extends Authenticatable
{
    use Concerns\PunyaPeranJamak;
    use SoftDeletes;

    protected $table = 'akun_pengguna';

    protected $fillable = ['nama', 'username', 'pin', 'peran', 'aktif', 'cabang_id'];

    protected $hidden = ['pin', 'remember_token'];

    protected function casts(): array
    {
        return ['pin' => 'hashed', 'aktif' => 'boolean', 'peran' => PeranPengguna::class];
    }

    public function getAuthPassword(): string
    {
        return $this->pin;
    }

    public function cabang(): BelongsTo
    {
        return $this->belongsTo(Cabang::class, 'cabang_id');
    }

    /** UML: cariAkun(username) */
    public static function cariAkun(string $username): ?self
    {
        return static::query()->where('username', mb_strtolower(trim($username)))->first();
    }

    /** UML: cocokkanKataSandi → di sini PIN */
    public function cocokkanPin(string $pin): bool
    {
        return Hash::check($pin, $this->pin);
    }

    public function bisaPilihCabang(): bool
    {
        return $this->peran === PeranPengguna::Pemilik;
    }
}