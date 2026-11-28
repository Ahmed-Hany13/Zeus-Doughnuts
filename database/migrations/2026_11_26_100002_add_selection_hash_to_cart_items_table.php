<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cart_items', function (Blueprint $table) {
            $table->string('selection_hash', 64)->default('')->after('quantity');
            $table->index(['cart_id', 'product_id']);
            $table->dropUnique(['cart_id', 'product_id']);
            $table->unique(['cart_id', 'product_id', 'selection_hash'], 'cart_items_cart_product_selection_unique');
        });
    }

    public function down(): void
    {
        Schema::table('cart_items', function (Blueprint $table) {
            $table->dropUnique('cart_items_cart_product_selection_unique');
            $table->unique(['cart_id', 'product_id']);
            $table->dropIndex(['cart_id', 'product_id']);
            $table->dropColumn('selection_hash');
        });
    }
};
