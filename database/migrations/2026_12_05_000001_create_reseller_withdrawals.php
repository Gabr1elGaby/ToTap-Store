<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (!Schema::hasTable('reseller_withdrawals')) {
            Schema::create('reseller_withdrawals', function (Blueprint $table) {
                $table->id();
                $table->unsignedBigInteger('user_id');
                $table->unsignedBigInteger('amount');
                $table->unsignedBigInteger('fee')->default(0);
                $table->string('destination_type', 20)->default('bank'); // bank | ewallet
                $table->string('destination_name'); // nama bank atau merek e-wallet
                $table->string('account_number');
                $table->string('account_name');
                $table->string('email');
                $table->string('status', 20)->default('pending'); // pending | completed | rejected
                $table->string('proof_image')->nullable();
                $table->timestamp('proof_sent_at')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('reseller_withdrawals');
    }
};
