<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Batas maksimal nominal per transaksi khusus layanan Transfer Saldo.
     * Null berarti memakai batas bawaan Rp1.000.000.
     */
    public function up(): void
    {
        if (!Schema::hasColumn('games', 'transfer_max_amount')) {
            Schema::table('games', function (Blueprint $table) {
                $table->unsignedBigInteger('transfer_max_amount')->nullable();
            });
        }
    }

    public function down(): void
    {
        Schema::table('games', function (Blueprint $table) {
            $table->dropColumn('transfer_max_amount');
        });
    }
};
