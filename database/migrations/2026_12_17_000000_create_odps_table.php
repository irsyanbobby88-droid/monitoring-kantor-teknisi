<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Master data ODP yang diunggah dari halaman Unggah data. Kolom tetap (kode,
// nama, sto, koordinat) diisi dari deteksi header; seluruh kolom berkas asli
// disimpan di `data` agar struktur berkas bisa bervariasi.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('odps', function (Blueprint $table) {
            $table->id();
            $table->string('kode', 100)->nullable()->index();
            $table->string('nama', 150)->nullable();
            $table->string('sto', 20)->nullable();
            $table->decimal('lat', 10, 7)->nullable();
            $table->decimal('lng', 10, 7)->nullable();
            $table->json('data')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('odps');
    }
};
