<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('tikets')) {
            return;
        }

        if (Schema::hasColumn('tikets', 'tipe_tiket_id')) {
            $mapping = DB::table('tipe_tikets')
                ->pluck('nama', 'id')
                ->map(fn ($nama) => strtolower($nama));

            if (! Schema::hasColumn('tikets', 'tipe')) {
                Schema::table('tikets', function (Blueprint $table) {
                    $table->enum('tipe', ['reguler', 'premium'])->default('reguler')->after('event_id');
                });
            }

            foreach (DB::table('tikets')->whereNotNull('tipe_tiket_id')->get(['id', 'tipe_tiket_id']) as $ticket) {
                $nama = $mapping[(int) $ticket->tipe_tiket_id] ?? 'reguler';
                DB::table('tikets')->where('id', $ticket->id)->update([
                    'tipe' => str_contains($nama, 'premium') ? 'premium' : 'reguler',
                ]);
            }

            Schema::table('tikets', function (Blueprint $table) {
                $table->dropForeign(['tipe_tiket_id']);
            });
            Schema::table('tikets', function (Blueprint $table) {
                $table->dropColumn('tipe_tiket_id');
            });
        }
    }

    public function down(): void
    {
        // Module 10 type column is the canonical structure.
    }
};
