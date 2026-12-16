<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'paddle_customer_id')) {
                $table->string('paddle_customer_id')->nullable()->index()->after('is_pro');
            }
            if (!Schema::hasColumn('users', 'paddle_subscription_id')) {
                $table->string('paddle_subscription_id')->nullable()->after('paddle_customer_id');
            }
            if (!Schema::hasColumn('users', 'paddle_transaction_id')) {
                $table->string('paddle_transaction_id')->nullable()->after('paddle_subscription_id');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'paddle_customer_id',
                'paddle_subscription_id',
                'paddle_transaction_id',
            ]);
        });
    }
};

