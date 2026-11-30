<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Kolom jasa untuk kategori layanan Transfer Saldo (diatur per layanan
     * dari admin) dan rincian nominal transfer pada transaksi.
     */
    public function up(): void
    {
        if (!Schema::hasColumn('games', 'transfer_fee_type')) {
            Schema::table('games', function (Blueprint $table) {
                $table->string('transfer_fee_type')->default('flat')->after('category');
            });
        }
        if (!Schema::hasColumn('games', 'transfer_fee_value')) {
            Schema::table('games', function (Blueprint $table) {
                $table->decimal('transfer_fee_value', 12, 2)->default(0)->after('transfer_fee_type');
            });
        }
        if (!Schema::hasColumn('transactions', 'transfer_nominal')) {
            Schema::table('transactions', function (Blueprint $table) {
                $table->unsignedBigInteger('transfer_nominal')->nullable();
            });
        }
        if (!Schema::hasColumn('transactions', 'transfer_fee')) {
            Schema::table('transactions', function (Blueprint $table) {
                $table->unsignedBigInteger('transfer_fee')->nullable();
            });
        }
    }

    public function down(): void
    {
        Schema::table('games', function (Blueprint $table) {
            $table->dropColumn(['transfer_fee_type', 'transfer_fee_value']);
        });
        Schema::table('transactions', function (Blueprint $table) {
            $table->dropColumn(['transfer_nominal', 'transfer_fee']);
        });
    }
};
