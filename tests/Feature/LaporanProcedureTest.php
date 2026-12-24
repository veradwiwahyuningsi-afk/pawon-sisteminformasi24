<?php

namespace Tests\Feature;

use App\Services\KontrolLaporan;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class LaporanProcedureTest extends TestCase
{
    use RefreshDatabase;

    public function test_omzet_periode_memanggil_procedure_di_mysql(): void
    {
        $this->seed();
        DB::enableQueryLog();
        $this->assertSame(0, app(KontrolLaporan::class)->omzetPeriode(1, '2026-01-01', '2026-12-31'));

        if (in_array(DB::connection()->getDriverName(), ['mysql', 'mariadb'], true)) {
            $queries = array_column(DB::getQueryLog(), 'query');
            $this->assertTrue(
                collect($queries)->contains(fn (string $q) => str_contains($q, 'CALL sp_rekap_omzet')),
                'Query CALL sp_rekap_omzet tidak ditemukan di log MySQL/MariaDB.'
            );
        }
    }
}
