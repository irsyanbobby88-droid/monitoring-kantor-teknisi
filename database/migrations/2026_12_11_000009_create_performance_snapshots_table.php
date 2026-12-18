<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Angka dasar performa satu teknisi pada satu periode. Skor, grade, dan
// peringkat disimpan sebagai hasil hitung agar halaman tidak menghitung ulang
// dengan rumus yang bisa berbeda; angka dasarnya tetap tersimpan untuk audit.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('performance_snapshots', function (Blueprint $table) {
            $table->id();
            $table->foreignId('performance_target_id')->constrained()->cascadeOnDelete();
            $table->foreignId('technician_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('closed_wo')->default(0);
            $table->decimal('sla_persen', 5, 2)->default(0);
            $table->decimal('tepat_waktu_persen', 5, 2)->default(0);
            $table->decimal('rata_tti_menit', 8, 2)->default(0);
            $table->unsignedTinyInteger('skor')->default(0);
            $table->unsignedSmallInteger('peringkat')->nullable();
            $table->timestamp('dihitung_at')->nullable();
            $table->timestamps();

            $table->unique(['performance_target_id', 'technician_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('performance_snapshots');
    }
};
