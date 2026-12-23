<?php

namespace Tests\Feature;

use App\Models\AkunPengguna;
use App\Services\{KontrolAkses, KontrolAkun};
use Database\Seeders\PawonMbahDoelSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class KelolaAkunTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(PawonMbahDoelSeeder::class);
    }

    private function pemilik(): AkunPengguna
    {
        return AkunPengguna::cariAkun('pemilik');
    }

    private function buat(string $username = 'uji', array $peran = ['Kasir', 'Pelayan']): AkunPengguna
    {
        return app(KontrolAkun::class)->simpanAkun($this->pemilik(), ['nama' => 'Akun Uji', 'username' => $username, 'pin' => '123456', 'peran' => $peran,
            'cabang_id' => AkunPengguna::cariAkun('kasir')->cabang_id]);
    }

    private function ditolak(callable $aksi): void
    {
        try {
            $aksi();
            $this->fail('Seharusnya ditolak.');
        } catch (ValidationException $e) {
            $this->assertNotEmpty($e->errors());
        }
    }

    public function test_bb32_buat_ubah_peran_dan_nonaktifkan(): void
    {
        $akun = $this->buat();
        $this->assertTrue(Hash::check('123456', $akun->pin));
        $this->assertDatabaseCount('akun_peran', 2);

        app(KontrolAkun::class)->ubahPeran($this->pemilik(), $akun->id, ['Koki']);
        $this->assertSame(['Koki'], array_map(fn ($p) => $p->value, $akun->fresh()->daftarPeran()));

        app(KontrolAkun::class)->nonaktifkanAkun($this->pemilik(), $akun->id);
        $this->assertFalse((bool) $akun->fresh()->aktif);
    }

    public function test_bb33_username_duplikat_pin_pendek_dan_non_pemilik(): void
    {
        $this->buat();
        $this->ditolak(fn () => $this->buat('UJI'));
        $this->ditolak(fn () => app(KontrolAkun::class)->resetPin($this->pemilik(), $this->pemilik()->id, '12345'));
        $this->actingAs(AkunPengguna::cariAkun('kasir'))->get('/akun')->assertForbidden();
    }

    public function test_peran_jamak_menggabungkan_hak_akses(): void
    {
        $akun = $this->buat();

        foreach (['/pesanan', '/antar', '/bayar'] as $uri) {
            $this->actingAs($akun)->get($uri)->assertOk();
        }
        $this->actingAs($akun)->get('/akun')->assertForbidden();
    }

    public function test_anti_lockout(): void
    {
        $k = app(KontrolAkun::class);
        $this->ditolak(fn () => $k->nonaktifkanAkun($this->pemilik(), $this->pemilik()->id));
        $this->ditolak(fn () => $k->ubahPeran($this->pemilik(), $this->pemilik()->id, ['Kasir']));
    }

    public function test_bb27_akun_nonaktif_ditolak_hak_aksesnya(): void
    {
        $akun = $this->buat();
        app(KontrolAkun::class)->nonaktifkanAkun($this->pemilik(), $akun->id);

        $this->assertFalse(app(KontrolAkses::class)->verifikasiHakAkses($akun->fresh(), 'UC-02'));
    }

    public function test_bb27_akun_nonaktif_gagal_login(): void
    {
        $this->markTestIncomplete('LoginScreen belum tersedia saat tes ditulis; lengkapi sesuai properti aslinya.');
    }
}
