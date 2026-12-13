<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('categories', function (Blueprint $table): void {
            $table->string('name_tr')->nullable()->after('name');
            $table->text('description_tr')->nullable()->after('description');
        });

        Schema::table('attributes', function (Blueprint $table): void {
            $table->string('name_tr')->nullable()->after('name');
        });

        Schema::table('products', function (Blueprint $table): void {
            $table->string('name_tr')->nullable()->after('name');
            $table->text('short_description_tr')->nullable()->after('short_description');
            $table->longText('description_tr')->nullable()->after('description');
            $table->string('warranty_tr')->nullable()->after('warranty');
        });

        foreach ([
            'laptops' => 'Dizüstü Bilgisayarlar',
            'smartphones' => 'Akıllı Telefonlar',
            'accessories' => 'Aksesuarlar',
        ] as $slug => $turkishName) {
            DB::table('categories')
                ->where('slug', $slug)
                ->whereNull('name_tr')
                ->update(['name_tr' => $turkishName]);
        }

        foreach ([
            'processor' => 'İşlemci',
            'memory' => 'Bellek (RAM)',
            'storage' => 'Depolama',
            'screen_size' => 'Ekran Boyutu',
            'graphics' => 'Ekran Kartı',
            'operating_system' => 'İşletim Sistemi',
            'battery' => 'Batarya Kapasitesi',
            'camera' => 'Kamera',
            'network' => 'Ağ Bağlantısı',
            'compatibility' => 'Uyumluluk',
            'processor_generation' => 'İşlemci Nesli',
        ] as $slug => $turkishName) {
            DB::table('attributes')
                ->where('slug', $slug)
                ->whereNull('name_tr')
                ->update(['name_tr' => $turkishName]);
        }
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table): void {
            $table->dropColumn(['name_tr', 'short_description_tr', 'description_tr', 'warranty_tr']);
        });

        Schema::table('attributes', function (Blueprint $table): void {
            $table->dropColumn('name_tr');
        });

        Schema::table('categories', function (Blueprint $table): void {
            $table->dropColumn(['name_tr', 'description_tr']);
        });
    }
};
