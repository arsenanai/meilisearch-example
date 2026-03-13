<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class () extends Migration {
    public function up(): void
    {
        Schema::create('profiles', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')
                  ->constrained()
                  ->cascadeOnDelete();
            $table->string('username')->unique();
            $table->string('name')->nullable();
            $table->text('bio')->nullable();
            $table->string('email');
            $table->unsignedBigInteger('likes_count')->default(0);
            $table->timestamp('last_scraped_at')->nullable();
            $table->timestamps();

            $table->index('likes_count');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('profiles');
    }
};
