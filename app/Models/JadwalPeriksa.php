<?php

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;

class JadwalPeriksa extends Model
{
    protected $table = 'jadwal_periksa';

    protected $fillable = [
        'id_dokter',
        'hari',
        'jam_mulai',
        'jam_selesai',
    ];

    public function tanggalTerdekat(): CarbonImmutable
    {
        $hari = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];
        $sekarang = CarbonImmutable::now('Asia/Jakarta');
        $selisih = (array_search($this->hari, $hari, true) - $sekarang->dayOfWeek + 7) % 7;
        $akhir = $sekarang->addDays($selisih)->setTimeFromTimeString($this->jam_selesai);

        return $akhir->isAfter($sekarang) ? $akhir : $akhir->addWeek();
    }

    public function dokter()
    {
        return $this->belongsTo(User::class, 'id_dokter');
    }

    public function daftarPolis()
    {
        return $this->hasMany(DaftarPoli::class, 'id_jadwal');
    }
}
