<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'paddle_customer_id')) {
                $table->string('paddle_customer_id')->nullable()->index()->after('email');
            }
            if (!Schema::hasColumn('users', 'sprint_expires_at')) {
                $table->timestamp('sprint_expires_at')->nullable()->index()->after('paddle_customer_id');
            }
            if (!Schema::hasColumn('users', 'has_lifetime_access')) {
                $table->boolean('has_lifetime_access')->default(false)->after('sprint_expires_at');
            }
            if (!Schema::hasColumn('users', 'ai_credits')) {
                $table->integer('ai_credits')->default(3)->after('has_lifetime_access');
            }
            if (!Schema::hasColumn('users', 'unlocked_template_slugs')) {
                $table->json('unlocked_template_slugs')->nullable()->after('ai_credits');
            }
            if (!Schema::hasColumn('users', 'free_downloads_used')) {
                $table->integer('free_downloads_used')->default(0)->after('unlocked_template_slugs');
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $columnsToDrop = [];
            foreach ([
                'sprint_expires_at',
                'has_lifetime_access',
                'ai_credits',
                'unlocked_template_slugs',
                'free_downloads_used',
            ] as $col) {
                if (Schema::hasColumn('users', $col)) {
                    $columnsToDrop[] = $col;
                }
            }

            if (!empty($columnsToDrop)) {
                $table->dropColumn($columnsToDrop);
            }
        });
    }
};

