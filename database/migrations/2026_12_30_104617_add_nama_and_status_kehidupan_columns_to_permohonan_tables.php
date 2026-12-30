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
        Schema::table('pewasiats', function (Blueprint $table) {
            $table->string('ganti_nama')->nullable()->after('dahulu_bernama');
            $table->string('beda_nama')->nullable()->after('alias');
        });

        Schema::table('pasangans', function (Blueprint $table) {
            $table->string('status_kehidupan', 20)->default('hidup')->after('nama_lengkap');
            $table->string('jenis_kelamin', 10)->nullable()->change();
        });

        Schema::table('ahli_waris', function (Blueprint $table) {
            $table->string('status_kehidupan', 20)->default('hidup')->after('nama_lengkap');
            $table->string('jenis_kelamin', 10)->nullable()->change();
        });

        Schema::table('dokumens', function (Blueprint $table) {
            $table->boolean('is_revisi')->default(false)->after('status');
            $table->unsignedInteger('revisi_ke')->default(0)->after('is_revisi');
            $table->boolean('is_active')->default(true)->after('revisi_ke');
            $table->string('original_name')->nullable()->after('file_path');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('dokumens', function (Blueprint $table) {
            $table->dropColumn(['is_revisi', 'revisi_ke', 'is_active', 'original_name']);
        });

        Schema::table('ahli_waris', function (Blueprint $table) {
            $table->dropColumn('status_kehidupan');
        });

        Schema::table('pasangans', function (Blueprint $table) {
            $table->dropColumn('status_kehidupan');
        });

        Schema::table('pewasiats', function (Blueprint $table) {
            $table->dropColumn(['ganti_nama', 'beda_nama']);
        });
    }
};
