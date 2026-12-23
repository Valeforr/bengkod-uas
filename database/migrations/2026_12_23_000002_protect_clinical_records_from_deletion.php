<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    // Protect every entry point: MySQL cascades do not fire child triggers.
    private const REFERENCES = [
        'poli' => ['users' => 'id_poli'],
        'users' => ['jadwal_periksa' => 'id_dokter', 'daftar_poli' => 'id_pasien'],
        'jadwal_periksa' => ['daftar_poli' => 'id_jadwal'],
        'daftar_poli' => ['periksa' => 'id_daftar_poli'],
        'periksa' => ['detail_periksa' => 'id_periksa'],
        'obat' => ['detail_periksa' => 'id_obat'],
    ];

    public function up(): void
    {
        $driver = DB::getDriverName();
        if (! in_array($driver, ['mysql', 'mariadb', 'sqlite'], true)) {
            throw new RuntimeException('Unsupported database for clinical record protection.');
        }

        foreach (self::REFERENCES as $table => $references) {
            $checks = [];
            $lock = $driver === 'sqlite' ? '' : ' LOCK IN SHARE MODE';
            foreach ($references as $child => $column) {
                $checks[] = "EXISTS (SELECT 1 FROM {$child} WHERE {$column} = OLD.id{$lock})";
            }

            $condition = implode(' OR ', $checks);
            $trigger = "CREATE TRIGGER protect_{$table}_history BEFORE DELETE ON {$table} FOR EACH ROW";
            if ($driver === 'sqlite') {
                DB::unprepared("{$trigger} WHEN {$condition}
                    BEGIN SELECT RAISE(ABORT, 'Clinical record in use'); END");
            } else {
                DB::unprepared("{$trigger} BEGIN IF {$condition} THEN
                    SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'Clinical record in use';
                    END IF; END");
            }
        }
    }

    public function down(): void
    {
        foreach (array_keys(self::REFERENCES) as $table) {
            DB::unprepared("DROP TRIGGER IF EXISTS protect_{$table}_history");
        }
    }
};
