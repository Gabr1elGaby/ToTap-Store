<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Teks contoh isian (placeholder) kolom target yang dapat diatur admin.
     */
    public function up(): void
    {
        if (!Schema::hasColumn('games', 'target_field_1_placeholder')) {
            Schema::table('games', function (Blueprint $table) {
                $table->string('target_field_1_placeholder')->nullable();
            });
        }
        if (!Schema::hasColumn('games', 'target_field_2_placeholder')) {
            Schema::table('games', function (Blueprint $table) {
                $table->string('target_field_2_placeholder')->nullable();
            });
        }
    }

    public function down(): void
    {
        Schema::table('games', function (Blueprint $table) {
            $table->dropColumn(['target_field_1_placeholder', 'target_field_2_placeholder']);
        });
    }
};
