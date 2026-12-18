<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// STO adalah sektor kerja (KTM, PKL, TEG, ...). Dibuat sebagai tabel acuan
// supaya teknisi dan order menunjuk kode STO yang benar-benar ada, bukan teks
// bebas yang gampang salah ketik.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stos', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 10)->unique();
            $table->string('nama', 80);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stos');
    }
};
