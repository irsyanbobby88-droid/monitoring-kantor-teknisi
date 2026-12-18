<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Pengguna dashboard punya peran yang menentukan menu yang boleh dibuka.
// Peran disimpan sebagai string (bukan enum database) agar penambahan peran
// baru cukup lewat validasi aplikasi tanpa mengubah struktur tabel.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('peran', 20)->default('viewer')->index()->after('email');
            $table->boolean('aktif')->default(true)->after('peran');
            $table->timestamp('login_terakhir_at')->nullable()->after('aktif');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['peran']);
            $table->dropColumn(['peran', 'aktif', 'login_terakhir_at']);
        });
    }
};
