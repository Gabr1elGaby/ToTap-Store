<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('email_broadcasts')) {
            Schema::table('email_broadcasts', function (Blueprint $table) {
                if (!Schema::hasColumn('email_broadcasts', 'image_path')) {
                    $table->string('image_path')->nullable()->after('body');
                }
                if (!Schema::hasColumn('email_broadcasts', 'image_link')) {
                    $table->string('image_link')->nullable()->after('image_path');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('email_broadcasts')) {
            Schema::table('email_broadcasts', function (Blueprint $table) {
                $columns = [];
                if (Schema::hasColumn('email_broadcasts', 'image_path')) {
                    $columns[] = 'image_path';
                }
                if (Schema::hasColumn('email_broadcasts', 'image_link')) {
                    $columns[] = 'image_link';
                }
                if ($columns) {
                    $table->dropColumn($columns);
                }
            });
        }
    }
};
