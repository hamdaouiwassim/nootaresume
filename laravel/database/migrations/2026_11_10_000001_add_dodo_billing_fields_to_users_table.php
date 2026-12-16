<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'dodo_customer_id')) {
                $table->string('dodo_customer_id')->nullable()->index()->after('is_pro');
            }
            if (!Schema::hasColumn('users', 'dodo_subscription_id')) {
                $table->string('dodo_subscription_id')->nullable()->index()->after('dodo_customer_id');
            }
            if (!Schema::hasColumn('users', 'dodo_payment_id')) {
                $table->string('dodo_payment_id')->nullable()->after('dodo_subscription_id');
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $columns = [];
            foreach (['dodo_customer_id', 'dodo_subscription_id', 'dodo_payment_id'] as $col) {
                if (Schema::hasColumn('users', $col)) {
                    $columns[] = $col;
                }
            }

            if (!empty($columns)) {
                $table->dropColumn($columns);
            }
        });
    }
};

