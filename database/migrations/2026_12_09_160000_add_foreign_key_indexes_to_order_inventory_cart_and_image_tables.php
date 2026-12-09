<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('order_items', function (Blueprint $table) {
            $table->index('order_id', 'order_items_order_id_index');
            $table->index('product_id', 'order_items_product_id_index');
        });

        Schema::table('inventories', function (Blueprint $table) {
            $table->unique('product_id', 'inventories_product_id_unique');
        });

        Schema::table('stock_movements', function (Blueprint $table) {
            $table->index(['inventory_id', 'created_at'], 'stock_movements_inventory_id_created_at_index');
        });

        Schema::table('carts', function (Blueprint $table) {
            $table->unique('user_id', 'carts_user_id_unique');
        });

        Schema::table('product_images', function (Blueprint $table) {
            $table->index('product_id', 'product_images_product_id_index');
        });
    }

    public function down(): void
    {
        Schema::table('order_items', function (Blueprint $table) {
            $table->dropIndex('order_items_order_id_index');
            $table->dropIndex('order_items_product_id_index');
        });

        Schema::table('inventories', function (Blueprint $table) {
            $table->dropUnique('inventories_product_id_unique');
        });

        Schema::table('stock_movements', function (Blueprint $table) {
            $table->dropIndex('stock_movements_inventory_id_created_at_index');
        });

        Schema::table('carts', function (Blueprint $table) {
            $table->dropUnique('carts_user_id_unique');
        });

        Schema::table('product_images', function (Blueprint $table) {
            $table->dropIndex('product_images_product_id_index');
        });
    }
};
