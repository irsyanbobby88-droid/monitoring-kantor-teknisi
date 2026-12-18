<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Satu teknisi bisa memegang beberapa STO; satu STO dilayani beberapa teknisi.
// Kolom `utama` menandai sektor utama, sedangkan teknisi cadangan punya banyak
// STO dan tidak punya sektor utama.
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('technician_sto', function (Blueprint $table) {
            $table->id();
            $table->foreignId('technician_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sto_id')->constrained('stos')->cascadeOnDelete();
            $table->boolean('utama')->default(false);
            $table->unique(['technician_id', 'sto_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('technician_sto');
    }
};
