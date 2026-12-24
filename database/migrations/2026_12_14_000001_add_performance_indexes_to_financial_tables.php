<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('incomes', function (Blueprint $table) {
            $table->index('date', 'incomes_date_idx');
            $table->index(['user_id', 'date'], 'incomes_user_date_idx');
            $table->index(['category', 'date'], 'incomes_category_date_idx');
        });

        Schema::table('expenses', function (Blueprint $table) {
            $table->index(['status', 'date'], 'expenses_status_date_idx');
            $table->index(['user_id', 'status', 'date'], 'expenses_user_status_date_idx');
        });

        Schema::table('fund_requests', function (Blueprint $table) {
            $table->index(['status', 'month'], 'fund_requests_status_month_idx');
            $table->index(['user_id', 'status', 'created_at'], 'fund_requests_user_status_created_idx');
        });

        Schema::table('notifications', function (Blueprint $table) {
            $table->index(['user_id', 'read_at'], 'notifications_user_read_idx');
            $table->index(['notifiable_type', 'notifiable_id'], 'notifications_notifiable_idx');
        });
    }

    public function down(): void
    {
        Schema::table('incomes', function (Blueprint $table) {
            $table->dropIndex('incomes_date_idx');
            $table->dropIndex('incomes_user_date_idx');
            $table->dropIndex('incomes_category_date_idx');
        });

        Schema::table('expenses', function (Blueprint $table) {
            $table->dropIndex('expenses_status_date_idx');
            $table->dropIndex('expenses_user_status_date_idx');
        });

        Schema::table('fund_requests', function (Blueprint $table) {
            $table->dropIndex('fund_requests_status_month_idx');
            $table->dropIndex('fund_requests_user_status_created_idx');
        });

        Schema::table('notifications', function (Blueprint $table) {
            $table->dropIndex('notifications_user_read_idx');
            $table->dropIndex('notifications_notifiable_idx');
        });
    }
};
