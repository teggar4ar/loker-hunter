<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('setup_codes', function (Blueprint $table) {
            $table->id();
            $table->string('code_hash', 64)->unique();
            $table->enum('purpose', ['create_account', 'reset']);
            $table->timestamp('created_at')->nullable();
            $table->timestamp('used_at')->nullable();
            $table->index(['purpose', 'used_at']);
        });

        DB::statement(
            'CREATE UNIQUE INDEX setup_codes_active_purpose_unique ON setup_codes ((CASE WHEN used_at IS NULL THEN purpose ELSE NULL END))',
        );
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('setup_codes');
    }
};
