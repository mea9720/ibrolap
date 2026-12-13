<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('attributes')
            ->whereIn('slug', ['processor', 'memory', 'storage', 'screen_size'])
            ->update(['is_filterable' => true]);
    }

    public function down(): void
    {
        DB::table('attributes')
            ->whereIn('slug', ['processor', 'memory', 'storage', 'screen_size'])
            ->update(['is_filterable' => false]);
    }
};
