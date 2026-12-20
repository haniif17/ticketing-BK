<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $this->call([
            CategorySeeder::class,
            UserSeeder::class,
            EventSeeder::class,
            TipeTiketSeeder::class, // SOAL 2 (harus sebelum TicketSeeder)
            TicketSeeder::class,
            OrderSeeder::class,
        ]);
    }
}
