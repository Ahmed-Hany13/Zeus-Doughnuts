<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->boolean('is_custom_box')->default(false)->after('is_featured');
            $table->unsignedInteger('box_size')->nullable()->after('is_custom_box');
            $table->json('allowed_categories')->nullable()->after('box_size');
            $table->boolean('allow_duplicates')->default(false)->after('allowed_categories');
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn([
                'is_custom_box',
                'box_size',
                'allowed_categories',
                'allow_duplicates',
            ]);
        });
    }
};
