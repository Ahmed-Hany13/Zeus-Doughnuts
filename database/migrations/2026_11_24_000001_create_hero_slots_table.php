<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('hero_slots', function (Blueprint $table) {
            $table->id();
            $table->string('slot')->unique();
            $table->foreignId('product_id')->nullable()->constrained('products')->nullOnDelete();
            $table->boolean('is_auto')->default(false);
            $table->string('badge_text', 20)->nullable();
            $table->timestamps();
        });

        $pinkBerryId = DB::table('products')->whereIn('slug', ['zeus-signature-pink-berry', 'zeus-pink-berry'])->value('id');
        $whiteChocoId = DB::table('products')->whereIn('slug', ['white-choco-glazed', 'white-chocolate-glazed'])->value('id');
        $chocoSprinklesId = DB::table('products')->whereIn('slug', ['choco-sprinkles', 'chocolate-sprinkles', 'mix-chocolate-sprinkles'])->value('id');

        DB::table('hero_slots')->insert([
            [
                'slot' => 'special_left',
                'product_id' => $whiteChocoId,
                'is_auto' => false,
                'badge_text' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'slot' => 'best_seller',
                'product_id' => $pinkBerryId,
                'is_auto' => false,
                'badge_text' => 'HOT SELLER',
                'created_at' => now(),
                'updated_at' => now(),
            ],
            [
                'slot' => 'special_right',
                'product_id' => $chocoSprinklesId,
                'is_auto' => false,
                'badge_text' => 'NEW',
                'created_at' => now(),
                'updated_at' => now(),
            ],
        ]);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('hero_slots');
    }
};
