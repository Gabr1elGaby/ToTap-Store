<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('email_broadcasts') && !Schema::hasColumn('email_broadcasts', 'scheduled_at')) {
            Schema::table('email_broadcasts', function (Blueprint $table) {
                // Waktu kirim yang dijadwalkan admin (disimpan dalam UTC,
                // sama seperti kolom waktu lain). Kosong berarti broadcast
                // dikirim langsung tanpa jadwal.
                $table->timestamp('scheduled_at')->nullable()->after('status');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('email_broadcasts') && Schema::hasColumn('email_broadcasts', 'scheduled_at')) {
            Schema::table('email_broadcasts', function (Blueprint $table) {
                $table->dropColumn('scheduled_at');
            });
        }
    }
};
