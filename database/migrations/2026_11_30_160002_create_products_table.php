<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('products', function (Blueprint $table) {
            $table->id();
            // restrictOnDelete: the database itself refuses to orphan products.
            $table->foreignId('category_id')->constrained()->restrictOnDelete();
            $table->string('name', 150)->index();
            $table->string('sku', 64)->unique();
            $table->text('description')->nullable();
            // Stored in the shop's base currency only (see config/shop.php).
            $table->decimal('selling_price', 12, 2);
            $table->unsignedInteger('quantity')->default(0);
            $table->unsignedInteger('low_stock_threshold')->default(0);
            $table->timestamps();
            // Soft deletes keep deleted products available to the audit history.
            $table->softDeletes();

            $table->index('category_id');
        });

        // Defence in depth. Raw SQL because Laravel has no fluent CHECK builder.
        DB::statement('ALTER TABLE products ADD CONSTRAINT products_price_not_negative CHECK (selling_price >= 0)');
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
