<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('game_invitations', function (Blueprint $table) {
            $table->dateTime('alternate_at')->nullable();
            $table->string('backup_location')->nullable();
            $table->string('organizer_choice', 12)->default('primary');
            $table->string('recipient_choice', 12)->nullable();
            $table->boolean('backup_active')->default(false);
        });

        Schema::create('court_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('host_id')->constrained('users')->cascadeOnDelete();
            $table->string('title', 80);
            $table->string('sport', 32);
            $table->dateTime('scheduled_at')->index();
            $table->string('location');
            $table->string('notes', 500)->nullable();
            $table->unsignedSmallInteger('spots');
            $table->unsignedSmallInteger('spots_taken')->default(0);
            $table->timestamps();
        });

        Schema::create('court_requests', function (Blueprint $table) {
            $table->id();
            $table->foreignId('court_session_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('status', 16)->default('pending');
            $table->timestamps();
            $table->unique(['court_session_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('court_requests');
        Schema::dropIfExists('court_sessions');
        Schema::table('game_invitations', function (Blueprint $table) {
            $table->dropColumn(['alternate_at', 'backup_location', 'organizer_choice', 'recipient_choice', 'backup_active']);
        });
    }
};
