<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

// Menghubungkan setiap tiket dengan akun (user) yang memesannya.
// nullable: tiket lama yang dibuat sebelum ada fitur login tetap aman.
// cascadeOnDelete: kalau akun dihapus, tiket miliknya ikut terhapus.
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('registrations', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->after('id')
                ->constrained()->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('registrations', function (Blueprint $table) {
            $table->dropConstrainedForeignId('user_id');
        });
    }
};
