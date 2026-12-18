<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Satu akun pengguna berperan teknisi bisa tertaut ke satu baris teknisi.
// Tautan ini yang dipakai menyaring order dan tiket milik orang tersebut.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('technicians', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->unique()->constrained()->nullOnDelete();
            $table->string('kode', 30)->unique();
            $table->string('nama', 120);
            $table->string('wilayah', 120)->nullable();
            $table->string('telepon', 30)->nullable();
            // bertugas | standby | offline
            $table->string('status', 20)->default('offline')->index();
            $table->decimal('rating', 2, 1)->nullable();
            $table->text('catatan')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('technicians');
    }
};
