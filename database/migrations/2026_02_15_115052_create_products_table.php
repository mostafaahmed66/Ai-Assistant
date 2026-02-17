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
       Schema::create('products', function (Blueprint $table) {
    $table->id();

    $table->foreignId('category_id')
          ->constrained()
          ->cascadeOnDelete();

    $table->string('name');
    $table->text('description')->nullable();

    $table->decimal('price', 10, 2);

    $table->string('style')->nullable();    
    $table->string('color')->nullable();

    $table->float('rating')->default(0);
    $table->integer('sales_count')->default(0);

    $table->integer('stock')->default(0);

    $table->boolean('is_active')->default(true);

    $table->timestamps();

    $table->index(['price']);
    $table->index(['style']);
    $table->index(['rating']);
});

    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
