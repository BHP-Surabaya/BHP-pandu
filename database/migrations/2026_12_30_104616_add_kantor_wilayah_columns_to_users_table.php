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
        Schema::table('users', function (Blueprint $table) {
            $table->string('kantor_provinsi_kode', 10)->nullable()->after('alamat_kantor');
            $table->string('kantor_provinsi_nama', 150)->nullable()->after('kantor_provinsi_kode');
            $table->string('kantor_kabupaten_kode', 10)->nullable()->after('kantor_provinsi_nama');
            $table->string('kantor_kabupaten_nama', 150)->nullable()->after('kantor_kabupaten_kode');
            $table->string('kantor_kecamatan', 150)->nullable()->after('kantor_kabupaten_nama');
            $table->string('kantor_kelurahan', 150)->nullable()->after('kantor_kecamatan');
            $table->text('kantor_detail_alamat')->nullable()->after('kantor_kelurahan');
            $table->string('kantor_wilayah_visit', 30)->nullable()->after('kantor_detail_alamat');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'kantor_provinsi_kode',
                'kantor_provinsi_nama',
                'kantor_kabupaten_kode',
                'kantor_kabupaten_nama',
                'kantor_kecamatan',
                'kantor_kelurahan',
                'kantor_detail_alamat',
                'kantor_wilayah_visit',
            ]);
        });
    }
};
