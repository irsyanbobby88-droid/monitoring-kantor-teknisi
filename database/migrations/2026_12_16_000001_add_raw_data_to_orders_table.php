<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Menyimpan baris mentah dari berkas BIMA dan KPRO (seluruh kolom Excel)
// agar seluruh header sumber bisa ditampilkan di Data monitoring.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->json('data_bima')->nullable()->after('status_date');
            $table->json('data_kpro')->nullable()->after('data_bima');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn(['data_bima', 'data_kpro']);
        });
    }
};
