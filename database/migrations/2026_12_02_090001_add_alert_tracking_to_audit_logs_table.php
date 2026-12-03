<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('audit_logs', function (Blueprint $table) {
            $table->timestamp('alert_sent_at')->nullable()->after('details');
            $table->foreignId('alert_sent_by')->nullable()->after('alert_sent_at')->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('audit_logs', function (Blueprint $table) {
            $table->dropForeign(['alert_sent_by']);
            $table->dropColumn(['alert_sent_by', 'alert_sent_at']);
        });
    }
};
