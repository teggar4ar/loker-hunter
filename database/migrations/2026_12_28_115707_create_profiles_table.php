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
        Schema::create('profiles', function (Blueprint $table) {
            $table->id();
            $table->unsignedSmallInteger('birth_year')->nullable();
            $table->string('domicile')->nullable();
            $table->json('target_positions');
            $table->json('target_fields');
            $table->json('preferences');
            $table->boolean('certifications_none')->default(false);
            $table->integer('current_version')->default(0);
            $table->string('profile_hash', 64)->nullable();
            $table->boolean('is_complete')->default(false);
            $table->timestamp('ever_complete_at', 3)->nullable();
            $table->timestamps(3);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('profiles');
    }
};
