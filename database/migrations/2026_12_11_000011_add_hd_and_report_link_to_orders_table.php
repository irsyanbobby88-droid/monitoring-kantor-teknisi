<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Dua kolom yang hilang dari skema awal (lihat docs/RENCANA-PINDAH-UI.md):
 *
 * - `orders.hd` menyimpan jenis HD terakhir yang diajukan untuk order. Tiket
 *   HD tetap sumber kebenaran isi dan statusnya; kolom ini hanya salinan
 *   ringkas supaya tabel monitoring bisa menandai "menunggu HD" tanpa join.
 * - `orders.foto_laporan_url` adalah tautan kolom "Foto & Laporan" pada Data
 *   monitoring. Sel kosong atau "-" dianggap tidak ada tautan.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('hd', 20)->nullable()->after('tahap')->index();
            $table->string('foto_laporan_url', 2048)->nullable()->after('engineer_memo');
        });

        // Isi jenis HD dari tiket terakhir yang tidak dibatalkan, agar order
        // lama tidak kehilangan penanda HD setelah kolom ini ditambahkan.
        DB::table('orders')->orderBy('id')->chunkById(200, function ($orders) {
            foreach ($orders as $order) {
                $hd = DB::table('hd_tickets')
                    ->where('order_id', $order->id)
                    ->where('status', '!=', 'dibatalkan')
                    ->latest('id')
                    ->value('hd');

                if ($hd) {
                    DB::table('orders')->where('id', $order->id)->update(['hd' => $hd]);
                }
            }
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex(['hd']);
            $table->dropColumn(['hd', 'foto_laporan_url']);
        });
    }
};
