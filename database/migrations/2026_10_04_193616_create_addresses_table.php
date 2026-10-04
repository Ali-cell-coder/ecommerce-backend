<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
  
    public function up(): void
    {
        Schema::create('addresses', function (Blueprint $table) {
            $table->id();

            $table->foreignId('user_id')
                ->constrained('users')
                ->cascadeOnDelete();

            $table->foreignId('district_id')
                ->constrained('districts')
                ->cascadeOnDelete();

            $table->string('address_name');
            $table->enum('address_type', ['billing', 'shipping']);
            $table->text('address');

            $table->timestamps();
        });
    }

   
    public function down(): void
    {
        Schema::dropIfExists('addresses');
    }
};