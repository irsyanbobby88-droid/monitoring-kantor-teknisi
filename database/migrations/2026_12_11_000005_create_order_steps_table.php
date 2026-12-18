<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Riwayat tahap order: setiap perpindahan tahap dicatat sekali (unique per
// tahap) beserta pelaku dan waktunya, sehingga urutan pengerjaan bisa diaudit.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_steps', function (Blueprint $table) {
            $table->id();
            $table->foreignId('order_id')->constrained()->cascadeOnDelete();
            $table->string('step', 20);
            $table->foreignId('oleh_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('catatan', 255)->nullable();
            $table->timestamp('terjadi_at');
            $table->timestamps();

            $table->unique(['order_id', 'step']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_steps');
    }
};
