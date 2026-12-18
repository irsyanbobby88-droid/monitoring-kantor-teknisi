<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Tiket permintaan ke HD. Isian berbeda tiap HD (PSB/ASSURANCE/LOGIC/DAMAN)
// disimpan sebagai JSON karena bentuknya mengikuti formulir masing-masing,
// sedangkan kolom yang dipakai untuk pencarian dan status dibuat kolom biasa.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('hd_tickets', function (Blueprint $table) {
            $table->id();
            $table->string('nomor', 40)->unique();
            $table->string('hd', 20)->index();
            $table->string('sc_order', 60)->index();
            $table->foreignId('order_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('technician_id')->nullable()->constrained()->nullOnDelete();
            // draft | terkirim | diproses | selesai | dibatalkan
            $table->string('status', 20)->default('draft')->index();
            $table->json('data');
            $table->boolean('status_manual')->default(false);
            $table->timestamp('dikirim_at')->nullable();
            $table->timestamp('diambil_at')->nullable();
            $table->timestamp('selesai_at')->nullable();
            $table->timestamp('batal_at')->nullable();
            $table->foreignId('diambil_oleh_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('selesai_oleh_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('batal_alasan', 255)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('hd_tickets');
    }
};
