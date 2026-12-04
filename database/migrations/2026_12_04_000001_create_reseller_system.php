<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasColumn('users', 'is_reseller')) {
            Schema::table('users', function (Blueprint $table) {
                $table->boolean('is_reseller')->default(false);
                $table->string('referral_code', 30)->nullable()->unique();
                $table->timestamp('reseller_joined_at')->nullable();
            });
        }

        if (!Schema::hasColumn('transactions', 'referral_referrer_id')) {
            Schema::table('transactions', function (Blueprint $table) {
                $table->unsignedBigInteger('referral_referrer_id')->nullable();
            });
        }

        if (!Schema::hasTable('reseller_commissions')) {
            Schema::create('reseller_commissions', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('reseller_user_id');
                $table->unsignedBigInteger('buyer_user_id')->nullable();
                $table->string('transaction_id', 100)->unique();
                $table->string('product_name')->nullable();
                $table->string('category_code', 20)->default('games');
                $table->unsignedBigInteger('base_amount')->default(0);
                $table->decimal('percent', 5, 2)->default(0);
                $table->unsignedBigInteger('commission_amount')->default(0);
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('reseller_commissions');

        if (Schema::hasColumn('transactions', 'referral_referrer_id')) {
            Schema::table('transactions', function (Blueprint $table) {
                $table->dropColumn('referral_referrer_id');
            });
        }

        if (Schema::hasColumn('users', 'is_reseller')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn(['is_reseller', 'referral_code', 'reseller_joined_at']);
            });
        }
    }
};
