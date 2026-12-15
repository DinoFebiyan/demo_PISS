<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('referensi_tari', function (Blueprint $table) {
            $table->string('kategori')->default('tari')->nullable()->after('nama_tari');
        });
    }

    public function down(): void
    {
        Schema::table('referensi_tari', function (Blueprint $table) {
            $table->dropColumn('kategori');
        });
    }
};
