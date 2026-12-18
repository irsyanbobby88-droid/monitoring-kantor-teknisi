<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Keterangan dari tim HD disimpan terpisah dari alasan batal supaya teknisi
// bisa membaca hasil pengerjaan HD pada order yang sama.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('hd_tickets', function (Blueprint $table) {
            $table->text('catatan_hd')->nullable()->after('batal_alasan');
            $table->index(['technician_id', 'status']);
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->index(['technician_id', 'tahap']);
            $table->index('selesai_at');
            $table->index(['sto_id', 'tanggal']);
        });
    }

    public function down(): void
    {
        Schema::table('hd_tickets', function (Blueprint $table) {
            $table->dropIndex(['technician_id', 'status']);
            $table->dropColumn('catatan_hd');
        });

        Schema::table('orders', function (Blueprint $table) {
            $table->dropIndex(['technician_id', 'tahap']);
            $table->dropIndex(['selesai_at']);
            $table->dropIndex(['sto_id', 'tanggal']);
        });
    }
};
