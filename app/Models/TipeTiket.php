<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * SOAL 2 - Model Tipe Tiket (tabel: tipe_tikets)
 */
class TipeTiket extends Model
{
    use HasFactory;

    protected $fillable = [
        'nama',
    ];

    /**
     * Satu tipe tiket bisa dipakai oleh banyak tiket (di berbagai event).
     */
    public function tikets()
    {
        return $this->hasMany(Tiket::class);
    }
}
