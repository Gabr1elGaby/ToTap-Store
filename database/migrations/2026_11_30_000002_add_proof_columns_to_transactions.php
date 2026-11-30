<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Kolom bukti pengiriman (gambar) yang dikirim admin ke email customer.
     */
    public function up(): void
    {
        if (!Schema::hasColumn('transactions', 'proof_image')) {
            Schema::table('transactions', function (Blueprint $table) {
                $table->string('proof_image')->nullable();
            });
        }
        if (!Schema::hasColumn('transactions', 'proof_sent_at')) {
            Schema::table('transactions', function (Blueprint $table) {
                $table->timestamp('proof_sent_at')->nullable();
            });
        }
    }

    public function down(): void
    {
        Schema::table('transactions', function (Blueprint $table) {
            $table->dropColumn(['proof_image', 'proof_sent_at']);
        });
    }
};
