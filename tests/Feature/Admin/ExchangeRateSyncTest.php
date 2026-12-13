<?php

namespace Tests\Feature\Admin;

use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class ExchangeRateSyncTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_sync_live_usd_to_try_rate_with_safety_margin(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin);

        Http::fake([
            'https://open.er-api.com/*' => Http::response([
                'result' => 'success',
                'rates' => ['TRY' => 34.85],
            ], 200),
        ]);

        $this->from(route('admin.dashboard'))
            ->post(route('admin.settings.exchange-rate.sync'), [
                'usd_to_try_safety_margin' => '0.50',
            ])
            ->assertRedirect(route('admin.dashboard'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('settings', [
            'setting_key' => 'usd_to_try_rate',
            'value' => '35.35',
        ]);
        $this->assertDatabaseHas('settings', [
            'setting_key' => 'usd_to_try_safety_margin',
            'value' => '0.5',
        ]);
        $this->assertDatabaseHas('activity_logs', [
            'action' => 'setting.updated',
        ]);
    }

    public function test_sync_falls_back_to_tcmb_xml_when_json_providers_fail(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin);

        $tcmbXml = <<<'XML'
<?xml version="1.0" encoding="UTF-8"?>
<Tarih_Date>
    <Currency CurrencyCode="USD">
        <ForexSelling>35.1200</ForexSelling>
    </Currency>
</Tarih_Date>
XML;

        Http::fake([
            'https://open.er-api.com/*' => Http::response([], 500),
            'https://api.frankfurter.app/*' => Http::response([], 503),
            'https://www.tcmb.gov.tr/kurlar/today.xml' => Http::response($tcmbXml, 200),
        ]);

        $this->from(route('admin.settings.edit'))
            ->post(route('admin.settings.exchange-rate.sync'), [
                'usd_to_try_safety_margin' => '0.38',
            ])
            ->assertRedirect(route('admin.settings.edit'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('settings', [
            'setting_key' => 'usd_to_try_rate',
            'value' => '35.5',
        ]);
    }

    public function test_sync_keeps_existing_rate_and_flashes_error_when_all_providers_fail(): void
    {
        $admin = User::factory()->admin()->create();
        $this->actingAs($admin);

        Setting::query()->create(['setting_key' => 'usd_to_try_rate', 'value' => '34.00', 'group_name' => 'currency']);

        Http::fake([
            '*' => Http::response([], 500),
        ]);

        $this->from(route('admin.dashboard'))
            ->post(route('admin.settings.exchange-rate.sync'), [
                'usd_to_try_safety_margin' => '0.50',
            ])
            ->assertRedirect(route('admin.dashboard'))
            ->assertSessionHas('error');

        $this->assertDatabaseHas('settings', [
            'setting_key' => 'usd_to_try_rate',
            'value' => '34.00',
        ]);
    }

    public function test_editor_and_guest_cannot_sync_exchange_rate(): void
    {
        $this->post(route('admin.settings.exchange-rate.sync'))->assertRedirect(route('login'));

        $editor = User::factory()->create();
        $this->actingAs($editor)
            ->post(route('admin.settings.exchange-rate.sync'))
            ->assertForbidden();
    }
}
