<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('game_invitations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organizer_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('recipient_id')->constrained('users')->cascadeOnDelete();
            $table->string('sport', 32);
            $table->dateTime('scheduled_at');
            $table->string('location');
            $table->string('status', 16)->default('pending');
            $table->timestamps();
            $table->index(['organizer_id', 'id']);
            $table->index(['recipient_id', 'id']);
            $table->unique(['organizer_id', 'recipient_id', 'sport', 'scheduled_at', 'location'], 'invitations_details_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('game_invitations');
    }
};
