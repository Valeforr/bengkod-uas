<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $duplicates = DB::table('users')
            ->select('no_rm')
            ->whereNotNull('no_rm')
            ->groupBy('no_rm')
            ->havingRaw('COUNT(*) > 1')
            ->exists();

        if ($duplicates) {
            throw new RuntimeException('Nomor rekam medis duplikat. Rekonsiliasi data sebelum menambahkan indeks unik.');
        }

        Schema::table('users', function (Blueprint $table) {
            $table->unique('no_rm');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['no_rm']);
        });
    }
};
