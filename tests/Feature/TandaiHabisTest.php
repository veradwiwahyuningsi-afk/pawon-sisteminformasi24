<?php

namespace Tests\Feature;

use App\Livewire\CatatPesananScreen;
use App\Livewire\TandaiHabisScreen;
use App\Models\AkunPengguna;
use App\Models\Menu;
use App\Services\KontrolAkses;
use Database\Seeders\PawonMbahDoelSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class TandaiHabisTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->withoutVite();
        $this->seed(PawonMbahDoelSeeder::class);
    }

    public function test_menu_habis_tidak_bisa_dipesan(): void
    {
        $pelayan = AkunPengguna::cariAkun('pelayan');
        $petugas = AkunPengguna::all()->first(fn ($a) => app(KontrolAkses::class)->verifikasiHakAkses($a, 'UC-12')
            && in_array($a->cabang_id, [null, $pelayan->cabang_id], true));
        $this->assertNotNull($petugas);
        $soto = Menu::where('nama', 'Soto')->value('id');

        $layar = Livewire::actingAs($petugas)->test(TandaiHabisScreen::class);
        if ($petugas->cabang_id === null) {
            $layar->call('pilihCabang', $pelayan->cabang_id);
        }
        $layar->call('atur', $soto, false)->assertSee('Habis');

        $this->assertDatabaseHas(\App\Models\MenuCabang::class, [
            'cabang_id' => $pelayan->cabang_id, 'menu_id' => $soto, 'tersedia' => false,
        ]);
        Livewire::actingAs($pelayan)->test(CatatPesananScreen::class)
            ->call('tambahItem', $soto)
            ->assertHasErrors(['item']);
    }

    public function test_peran_tanpa_uc12_ditolak(): void
    {
        $ditolak = AkunPengguna::all()->first(fn ($a) => ! app(KontrolAkses::class)->verifikasiHakAkses($a, 'UC-12'));
        $this->assertNotNull($ditolak);

        Livewire::actingAs($ditolak)->test(TandaiHabisScreen::class)->assertForbidden();
    }
}
