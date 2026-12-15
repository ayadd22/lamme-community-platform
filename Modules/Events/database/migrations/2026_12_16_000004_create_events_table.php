<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('community_id')->constrained()->cascadeOnDelete();
            $table->foreignId('organizer_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('category_id')->nullable()->constrained()->nullOnDelete();

            $table->string('title');
            $table->string('slug')->unique();
            $table->text('description');

            $table->string('type')->default('in_person');
            $table->string('visibility')->default('public');
            $table->string('status')->default('draft');

            $table->dateTime('starts_at');
            $table->dateTime('ends_at');

            $table->string('location')->nullable();
            $table->string('online_url')->nullable();
            $table->unsignedInteger('capacity');

            $table->timestamps();

            $table->index(['status', 'starts_at']);
            $table->index(['community_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('events');
    }
};
