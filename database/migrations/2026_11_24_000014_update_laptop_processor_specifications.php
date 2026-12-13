<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    private const PROCESSOR_OPTIONS = ['CORE I3', 'CORE I5', 'CORE I7'];

    public function up(): void
    {
        $now = now();

        DB::table('attributes')->where('slug', 'processor')->update([
            'options' => json_encode(self::PROCESSOR_OPTIONS),
            'updated_at' => $now,
        ]);

        $generationId = DB::table('attributes')->where('slug', 'processor_generation')->value('id');

        if (! $generationId) {
            $generationId = DB::table('attributes')->insertGetId([
                'name' => 'جيل المعالج',
                'slug' => 'processor_generation',
                'input_type' => 'text',
                'unit' => null,
                'options' => null,
                'is_filterable' => false,
                'sort_order' => 11,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        $laptopCategoryId = DB::table('categories')->where('slug', 'laptops')->value('id');

        if ($laptopCategoryId) {
            DB::table('category_attributes')->insertOrIgnore([
                'category_id' => $laptopCategoryId,
                'attribute_id' => $generationId,
                'is_required' => false,
                'sort_order' => 20,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }
    }

    public function down(): void
    {
        $generationId = DB::table('attributes')->where('slug', 'processor_generation')->value('id');

        if ($generationId) {
            DB::table('category_attributes')->where('attribute_id', $generationId)->delete();

            if (! DB::table('product_attribute_values')->where('attribute_id', $generationId)->exists()) {
                DB::table('attributes')->where('id', $generationId)->delete();
            }
        }

        DB::table('attributes')->where('slug', 'processor')->update([
            'options' => null,
            'updated_at' => now(),
        ]);
    }
};
