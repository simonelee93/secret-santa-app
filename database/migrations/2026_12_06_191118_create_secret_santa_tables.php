<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('is_organizer')->default(false);
        });

        Schema::create('exchanges', function (Blueprint $table) {
            $table->id();
            $table->foreignId('owner_id')->constrained('users')->restrictOnDelete();
            $table->string('name');
            $table->timestamp('drawn_at')->nullable();
            $table->timestamps();
        });

        Schema::create('participants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exchange_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->restrictOnDelete();
            $table->string('name');
            $table->unique(['exchange_id', 'user_id']);
            $table->unique(['exchange_id', 'id']);
            $table->timestamps();
        });

        Schema::create('invitations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('participant_id')->unique()->constrained()->cascadeOnDelete();
            $table->string('email');
            $table->string('token_hash', 64)->unique();
            $table->timestamp('expires_at');
            $table->timestamp('accepted_at')->nullable();
            $table->timestamps();
        });

        Schema::create('assignments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('exchange_id')->constrained()->cascadeOnDelete();
            $table->foreignId('giver_id');
            $table->foreignId('recipient_id');
            $table->foreign(['exchange_id', 'giver_id'])->references(['exchange_id', 'id'])->on('participants')->cascadeOnDelete();
            $table->foreign(['exchange_id', 'recipient_id'])->references(['exchange_id', 'id'])->on('participants')->cascadeOnDelete();
            $table->unique(['exchange_id', 'giver_id']);
            $table->unique(['exchange_id', 'recipient_id']);
            $table->timestamps();
        });

        Schema::create('wishlist_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('participant_id')->constrained()->cascadeOnDelete();
            $table->text('description')->nullable();
            $table->text('url')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('wishlist_items');
        Schema::dropIfExists('assignments');
        Schema::dropIfExists('invitations');
        Schema::dropIfExists('participants');
        Schema::dropIfExists('exchanges');
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('is_organizer'));
    }
};
