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
        Schema::create('sidang_rooms', function (Blueprint $table) {
            $table->id();
            $table->foreignId('permohonan_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('room_code', 40)->unique();
            $table->string('guest_token', 64)->unique();
            $table->boolean('guest_access_enabled')->default(true);
            $table->string('status', 20)->default('menunggu');
            $table->foreignId('host_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('ended_at')->nullable();
            $table->timestamps();
        });

        Schema::create('sidang_participants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sidang_room_id')->constrained()->cascadeOnDelete();
            $table->string('peer_id', 64)->unique();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('display_name', 120);
            $table->string('role_label', 60);
            $table->boolean('is_host')->default(false);
            $table->boolean('is_guest')->default(false);
            $table->boolean('audio_enabled')->default(true);
            $table->boolean('video_enabled')->default(true);
            $table->boolean('screen_sharing')->default(false);
            $table->timestamp('joined_at')->useCurrent();
            $table->timestamp('last_seen_at')->useCurrent();
            $table->timestamp('left_at')->nullable();
            $table->timestamps();

            $table->index(['sidang_room_id', 'left_at', 'last_seen_at']);
        });

        Schema::create('sidang_signals', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sidang_room_id')->constrained()->cascadeOnDelete();
            $table->string('from_peer_id', 64);
            $table->string('to_peer_id', 64)->nullable();
            $table->string('type', 30);
            $table->longText('payload');
            $table->timestamp('created_at')->useCurrent();

            $table->index(['sidang_room_id', 'id']);
            $table->index(['sidang_room_id', 'to_peer_id', 'id']);
        });

        Schema::create('sidang_recordings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sidang_room_id')->constrained()->cascadeOnDelete();
            $table->foreignId('permohonan_id')->constrained()->cascadeOnDelete();
            $table->foreignId('recorded_by_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('upload_token', 64)->unique();
            $table->string('title', 180);
            $table->string('file_path')->nullable();
            $table->string('mime_type', 80)->default('video/webm');
            $table->unsignedBigInteger('file_size_bytes')->default(0);
            $table->unsignedInteger('duration_seconds')->default(0);
            $table->unsignedInteger('chunks_received')->default(0);
            $table->string('status', 20)->default('recording');
            $table->timestamp('started_at')->nullable();
            $table->timestamp('ended_at')->nullable();
            $table->timestamps();

            $table->index(['permohonan_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sidang_recordings');
        Schema::dropIfExists('sidang_signals');
        Schema::dropIfExists('sidang_participants');
        Schema::dropIfExists('sidang_rooms');
    }
};
