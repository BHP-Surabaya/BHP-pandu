<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('permohonan_revisis', function (Blueprint $table) {
            $table->id();
            $table->foreignId('permohonan_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedInteger('revisi_ke')->default(1);
            $table->text('alasan_revisi')->nullable();
            $table->string('diminta_oleh')->nullable();
            $table->text('catatan_pemohon')->nullable();
            $table->json('data_sebelum_revisi')->nullable();
            $table->json('data_sesudah_revisi')->nullable();
            $table->json('dokumen_sebelum_revisi')->nullable();
            $table->json('dokumen_revisi_baru')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('permohonan_revisis');
    }
};
