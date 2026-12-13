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
            $table->foreignId('category_id')->constrained()->restrictOnDelete();
            $table->foreignId('brand_id')->constrained()->restrictOnDelete();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('model')->nullable();
            $table->string('sku')->unique();
            $table->string('short_description')->nullable();
            $table->longText('description')->nullable();
            $table->enum('condition_status', ['new', 'used', 'refurbished'])->default('new');
            $table->enum('availability_status', ['available', 'unavailable', 'coming_soon'])->default('available');
            $table->string('warranty')->nullable();
            $table->boolean('is_featured')->default(false);
            $table->boolean('is_published')->default(false);
            $table->timestamp('published_at')->nullable();
            $table->string('meta_title')->nullable();
            $table->string('meta_description')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['category_id', 'is_published', 'deleted_at']);
            $table->index(['brand_id', 'is_published', 'deleted_at']);
            $table->index(['is_published', 'published_at']);
            $table->index(['is_featured', 'is_published']);
            $table->index(['condition_status', 'availability_status']);
            $table->index('name');
            $table->index('model');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
