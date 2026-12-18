<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Order berasal dari berkas Data monitoring. Kolom sumber disimpan apa adanya
// agar catatan asli (BIMA/KPRO) tetap bisa ditelusuri, sedangkan status
// pengerjaan punya kolom sendiri (`tahap`) yang diubah teknisi.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('wonum', 40)->unique();
            $table->foreignId('sto_id')->nullable()->constrained('stos')->nullOnDelete();
            $table->foreignId('technician_id')->nullable()->constrained()->nullOnDelete();
            $table->string('customer_name', 150);
            $table->string('package_name', 80)->nullable();
            $table->string('sc_order', 60)->nullable()->index();
            $table->string('service_num', 40)->nullable();
            $table->string('tsel', 40)->nullable();
            $table->string('odp', 100)->nullable()->index();
            $table->decimal('lat_odp', 10, 7)->nullable();
            $table->decimal('lng_odp', 10, 7)->nullable();
            $table->string('sumber', 30)->default('Data monitoring');
            // terkirim | diterima | berangkat | pengerjaan | selesai | dibatalkan
            $table->string('tahap', 20)->default('terkirim')->index();
            $table->string('status_bima', 30)->nullable();
            $table->date('tanggal')->nullable();
            $table->date('status_date')->nullable();
            $table->text('engineer_memo')->nullable();
            // Durasi TTI dalam menit, dipakai menghitung performa.
            $table->decimal('durasi_tti', 8, 2)->nullable();
            $table->string('batal_alasan', 255)->nullable();
            $table->timestamp('diterima_at')->nullable();
            $table->timestamp('selesai_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
