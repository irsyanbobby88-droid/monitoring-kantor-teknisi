<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Serah terima tiket PSB ke DAMAN untuk pelurusan/kosongkan ODP lalu kembali
// ke PSB. Catatan tiap tim dipisah supaya keterangan PSB, hasil DAMAN, dan
// konfirmasi akhir ke teknisi tidak saling menimpa.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('hd_tickets', function (Blueprint $table) {
            $table->text('catatan_psb')->nullable()->after('catatan_hd');
            $table->text('catatan_daman')->nullable()->after('catatan_psb');
            $table->timestamp('dialihkan_daman_at')->nullable()->after('catatan_daman');
            $table->timestamp('daman_diambil_at')->nullable()->after('dialihkan_daman_at');
            $table->timestamp('daman_selesai_at')->nullable()->after('daman_diambil_at');
            $table->foreignId('daman_oleh_user_id')->nullable()->after('daman_selesai_at')->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('hd_tickets', function (Blueprint $table) {
            $table->dropConstrainedForeignId('daman_oleh_user_id');
            $table->dropColumn([
                'catatan_psb',
                'catatan_daman',
                'dialihkan_daman_at',
                'daman_diambil_at',
                'daman_selesai_at',
            ]);
        });
    }
};
