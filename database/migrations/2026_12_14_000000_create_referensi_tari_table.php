<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('referensi_tari', function (Blueprint $table) {
            $table->id();
            $table->string('nama_tari');
            $table->string('gambar_referensi')->nullable();
            $table->text('nama_busana')->nullable();
            $table->text('gerakan_khas')->nullable();
            $table->text('filosofi')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('referensi_tari');
    }
};
