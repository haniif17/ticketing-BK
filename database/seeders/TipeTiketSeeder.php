<?php

namespace Database\Seeders;

use App\Models\TipeTiket;
use Illuminate\Database\Seeder;

/**
 * SOAL 2 - Data awal tipe tiket.
 */
class TipeTiketSeeder extends Seeder
{
    public function run(): void
    {
        $tipeTikets = [
            ['nama' => 'Reguler'],
            ['nama' => 'Premium'],
            ['nama' => 'VIP'],
            ['nama' => 'Early Bird'],
        ];

        foreach ($tipeTikets as $tipe) {
            TipeTiket::create($tipe);
        }
    }
}
