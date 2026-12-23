<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $columns = ['id_pasien', 'id_jadwal', 'tanggal_jadwal'];
        $duplicates = DB::table('daftar_poli')
            ->select($columns)
            ->whereNotNull('tanggal_jadwal')
            ->groupBy($columns)
            ->havingRaw('COUNT(*) > 1')
            ->exists();

        if ($duplicates) {
            throw new RuntimeException('Pendaftaran poli duplikat. Rekonsiliasi data sebelum menambahkan indeks unik.');
        }

        Schema::table('daftar_poli', function (Blueprint $table) use ($columns) {
            $table->unique($columns, 'daftar_poli_booking_unique');
        });
    }

    public function down(): void
    {
        // InnoDB dapat mengganti indeks FK otomatis dengan indeks unik di atas.
        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)
            && ! Schema::hasIndex('daftar_poli', ['id_pasien'])) {
            Schema::table('daftar_poli', function (Blueprint $table) {
                $table->index('id_pasien');
            });
        }

        Schema::table('daftar_poli', function (Blueprint $table) {
            $table->dropUnique('daftar_poli_booking_unique');
        });
    }
};
