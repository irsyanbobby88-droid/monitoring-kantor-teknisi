<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Bukti per langkah tiket: satu baris per jenis bukti. Bukti foto menyimpan
// path berkas, sedangkan bukti lokasi hanya menyimpan titik GPS. Keduanya bisa
// berisi keduanya (foto yang membawa EXIF GPS).
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hd_ticket_evidences', function (Blueprint $table) {
            $table->id();
            $table->foreignId('hd_ticket_id')->constrained()->cascadeOnDelete();
            $table->string('jenis', 40);
            $table->string('foto_path', 255)->nullable();
            $table->string('nama_file', 255)->nullable();
            $table->string('mime', 80)->nullable();
            $table->unsignedInteger('ukuran')->nullable();
            $table->decimal('lat', 10, 7)->nullable();
            $table->decimal('lng', 10, 7)->nullable();
            $table->decimal('akurasi', 8, 2)->nullable();
            // exif | device | manual
            $table->string('sumber_gps', 20)->nullable();
            $table->timestamp('diambil_at')->nullable();
            $table->foreignId('oleh_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();

            $table->unique(['hd_ticket_id', 'jenis']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hd_ticket_evidences');
    }
};
