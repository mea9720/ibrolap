<?php

namespace Database\Seeders;

use App\Models\Setting;
use Illuminate\Database\Seeder;

class SettingSeeder extends Seeder
{
    public function run(): void
    {
        $settings = [
            'business_name' => 'general',
            'usd_to_try_rate' => 'general',
            'logo' => 'general',
            'favicon' => 'general',
            'whatsapp_number' => 'contact',
            'contact_phone' => 'contact',
            'address' => 'contact',
            'social_links' => 'contact',
            'homepage_title' => 'seo',
            'homepage_description' => 'seo',
            'footer_content' => 'appearance',
            'appearance' => 'appearance',
        ];

        foreach ($settings as $key => $group) {
            Setting::query()->firstOrCreate(
                ['setting_key' => $key],
                ['value' => null, 'group_name' => $group],
            );
        }
    }
}
