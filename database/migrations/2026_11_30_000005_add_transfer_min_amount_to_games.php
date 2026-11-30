<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Batas minimal nominal per transaksi khusus layanan Transfer Saldo.
     * Null berarti memakai batas bawaan Rp10.000.
     */
    public function up(): void
    {
        if (!Schema::hasColumn('games', 'transfer_min_amount')) {
            Schema::table('games', function (Blueprint $table) {
                $table->unsignedBigInteger('transfer_min_amount')->nullable();
            });
        }
    }

    public function down(): void
    {
        Schema::table('games', function (Blueprint $table) {
            $table->dropColumn('transfer_min_amount');
        });
    }
};
