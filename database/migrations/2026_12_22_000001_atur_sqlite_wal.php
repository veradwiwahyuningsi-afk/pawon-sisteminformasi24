<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    // PRAGMA journal_mode tidak boleh dijalankan di dalam transaksi.
    public $withinTransaction = false;

    public function up(): void
    {
        if (DB::connection()->getDriverName() === 'sqlite') {
            DB::statement('PRAGMA journal_mode=WAL');
            DB::statement('PRAGMA synchronous=NORMAL');
        }
    }

    public function down(): void
    {
    }
};
