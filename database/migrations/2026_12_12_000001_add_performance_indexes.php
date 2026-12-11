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
        if (! Schema::hasIndex('orders', ['created_at']) && ! Schema::hasIndex('orders', 'orders_created_at_index')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->index('created_at', 'orders_created_at_index');
            });
        }

        if (! Schema::hasIndex('orders', ['status', 'created_at']) && ! Schema::hasIndex('orders', 'orders_status_created_at_index')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->index(['status', 'created_at'], 'orders_status_created_at_index');
            });
        }

        if (! Schema::hasIndex('products', ['is_active', 'category']) && ! Schema::hasIndex('products', 'products_is_active_category_index')) {
            Schema::table('products', function (Blueprint $table) {
                $table->index(['is_active', 'category'], 'products_is_active_category_index');
            });
        }

        if (! Schema::hasIndex('reviews', ['is_approved', 'rating']) && ! Schema::hasIndex('reviews', 'reviews_is_approved_rating_index')) {
            Schema::table('reviews', function (Blueprint $table) {
                $table->index(['is_approved', 'rating'], 'reviews_is_approved_rating_index');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::hasIndex('orders', 'orders_created_at_index')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->dropIndex('orders_created_at_index');
            });
        }

        if (Schema::hasIndex('orders', 'orders_status_created_at_index')) {
            Schema::table('orders', function (Blueprint $table) {
                $table->dropIndex('orders_status_created_at_index');
            });
        }

        if (Schema::hasIndex('products', 'products_is_active_category_index')) {
            Schema::table('products', function (Blueprint $table) {
                $table->dropIndex('products_is_active_category_index');
            });
        }

        if (Schema::hasIndex('reviews', 'reviews_is_approved_rating_index')) {
            Schema::table('reviews', function (Blueprint $table) {
                $table->dropIndex('reviews_is_approved_rating_index');
            });
        }
    }
};
