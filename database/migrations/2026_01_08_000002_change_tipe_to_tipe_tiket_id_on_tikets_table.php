<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * SOAL 2 - Tiket sekarang memakai tipe dari tabel tipe_tikets.
 *
 * Sebelumnya kolom `tikets.tipe` berupa enum('reguler', 'premium') yang ditulis tetap di kode,
 * sehingga admin tidak bisa menambah tipe baru seperti VIP atau Early Bird.
 * Migration ini:
 *   1. menambah kolom relasi `tipe_tiket_id`
 *   2. memindahkan data tipe lama (jika ada) ke tabel tipe_tikets
 *   3. menghapus kolom enum `tipe`
 */
return new class extends Migration
{
    public function up(): void
    {
        // 1. Tambah kolom relasi ke tipe_tikets
        Schema::table('tikets', function (Blueprint $table) {
            $table->foreignId('tipe_tiket_id')
                ->nullable()
                ->after('event_id')
                ->constrained('tipe_tikets')
                ->restrictOnDelete(); // tipe yang masih dipakai tiket tidak bisa dihapus
        });

        // 2. Pindahkan data lama: 'reguler' -> Reguler, 'premium' -> Premium
        $tipeLama = DB::table('tikets')->whereNotNull('tipe')->distinct()->pluck('tipe');

        foreach ($tipeLama as $tipe) {
            $nama = ucfirst($tipe);

            $tipeTiketId = DB::table('tipe_tikets')->where('nama', $nama)->value('id')
                ?? DB::table('tipe_tikets')->insertGetId([
                    'nama' => $nama,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);

            DB::table('tikets')->where('tipe', $tipe)->update(['tipe_tiket_id' => $tipeTiketId]);
        }

        // 3. Hapus kolom enum lama
        Schema::table('tikets', function (Blueprint $table) {
            $table->dropColumn('tipe');
        });
    }

    public function down(): void
    {
        Schema::table('tikets', function (Blueprint $table) {
            $table->string('tipe')->nullable()->after('event_id');
        });

        // Kembalikan nama tipe ke kolom lama
        foreach (DB::table('tipe_tikets')->get() as $tipeTiket) {
            DB::table('tikets')
                ->where('tipe_tiket_id', $tipeTiket->id)
                ->update(['tipe' => strtolower($tipeTiket->nama)]);
        }

        Schema::table('tikets', function (Blueprint $table) {
            $table->dropConstrainedForeignId('tipe_tiket_id');
        });
    }
};
