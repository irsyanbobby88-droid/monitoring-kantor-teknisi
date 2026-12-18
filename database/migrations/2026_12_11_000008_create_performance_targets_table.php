<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Target performa berlaku untuk seluruh tim dalam satu periode bulanan.
// Nilai ini menjadi acuan perhitungan skor, bukan hasil hitung per teknisi.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('performance_targets', function (Blueprint $table) {
            $table->id();
            // Format YYYY-MM, mis. 2026-12.
            $table->char('periode', 7)->unique();
            $table->unsignedInteger('target_wo')->default(0);
            $table->unsignedInteger('target_tti_menit')->default(0);
            $table->decimal('target_sla_persen', 5, 2)->default(95);
            $table->decimal('target_tepat_waktu_persen', 5, 2)->default(90);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('performance_targets');
    }
};
