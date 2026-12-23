<?php

namespace Tests\Feature;

use Database\Seeders\DatabaseSeeder;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class BasisDataMySqlTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        if (! in_array(DB::connection()->getDriverName(), ['mysql', 'mariadb'], true)) {
            $this->markTestSkipped('Khusus MySQL/MariaDB.');
        }
        $this->seed(DatabaseSeeder::class);
    }

    public function test_view_function_dan_bahan_wawancara(): void
    {
        $this->assertSame(22, DB::table('v_katalog_menu')->count());
        $this->assertSame(10, DB::table('bahan')->count());
        $this->assertSame(0, DB::table('bahan_menu')->count()); // G-21
        $this->assertSame(10000, (int) DB::selectOne('SELECT fn_kembalian(10000, 20000) AS k')->k);
    }

    public function test_check_constraint_menolak_harga_nol(): void
    {
        $this->expectException(QueryException::class);
        DB::table('menu_cabang')->limit(1)->update(['harga' => 0]);
    }
}
