<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
   public function up(): void
{
    Schema::create('products', function (Blueprint $table) {
        $table->id();

        $table->string('name');
        $table->string('slug')->unique();
        $table->string('sku')->unique();
        $table->decimal('price', 10, 2);
        $table->decimal('tax_rate', 5, 2);
        $table->string('thumbnail')->nullable();
        $table->json('gallery')->nullable();

        $table->timestamps();
    });
}
   public function down(): void
{
    Schema::dropIfExists('products');
}
};
