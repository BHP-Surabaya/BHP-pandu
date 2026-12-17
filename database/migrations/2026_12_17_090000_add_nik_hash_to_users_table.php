<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('nik_hash', 64)->nullable()->index()->after('nik');
        });

        $key = (string) config('app.key', '');
        DB::table('users')->whereNotNull('nik')->orderBy('id')->chunkById(100, function ($users) use ($key) {
            foreach ($users as $row) {
                $plain = (string) $row->nik;
                while (str_starts_with($plain, 'eyJ')) {
                    try {
                        $plain = Crypt::decryptString($plain);
                    } catch (Throwable) {
                        $plain = '';
                        break;
                    }
                }

                $plain = trim($plain);
                if ($plain !== '') {
                    DB::table('users')
                        ->where('id', $row->id)
                        ->update(['nik_hash' => hash_hmac('sha256', $plain, $key)]);
                }
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['nik_hash']);
            $table->dropColumn('nik_hash');
        });
    }
};
