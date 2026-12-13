<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SettingRequest;
use App\Models\Setting;
use App\Services\ActivityLogService;
use App\Services\ExchangeRateService;
use App\Services\ImageService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use RuntimeException;

class SettingController extends Controller
{
    /** @var array<string, array{group: string, label: string}> */
    private const FIELDS = [
        'business_name' => ['group' => 'general', 'label' => 'settings.business_name'],
        'whatsapp_number' => ['group' => 'general', 'label' => 'settings.whatsapp_number'],
        'contact_phone' => ['group' => 'general', 'label' => 'settings.contact_phone'],
        'business_email' => ['group' => 'general', 'label' => 'settings.business_email'],
        'address' => ['group' => 'general', 'label' => 'settings.address'],
        'facebook_url' => ['group' => 'social', 'label' => 'settings.facebook_url'],
        'instagram_url' => ['group' => 'social', 'label' => 'settings.instagram_url'],
        'youtube_url' => ['group' => 'social', 'label' => 'settings.youtube_url'],
        'homepage_title' => ['group' => 'homepage', 'label' => 'settings.homepage_title'],
        'homepage_title_tr' => ['group' => 'homepage', 'label' => 'settings.homepage_title_tr'],
        'homepage_description' => ['group' => 'homepage', 'label' => 'settings.homepage_description'],
        'homepage_description_tr' => ['group' => 'homepage', 'label' => 'settings.homepage_description_tr'],
        'footer_content' => ['group' => 'homepage', 'label' => 'settings.footer_content'],
        'footer_content_tr' => ['group' => 'homepage', 'label' => 'settings.footer_content_tr'],
        'usd_to_try_rate' => ['group' => 'currency', 'label' => 'settings.usd_to_try_rate'],
        'usd_to_try_safety_margin' => ['group' => 'currency', 'label' => 'settings.usd_to_try_safety_margin'],
        'primary_color' => ['group' => 'appearance', 'label' => 'settings.primary_color'],
        'accent_color' => ['group' => 'appearance', 'label' => 'settings.accent_color'],
    ];

    /** @var array<string, string> */
    private const ASSETS = ['logo' => 'settings.logo', 'favicon' => 'settings.favicon'];

    public function edit(): View
    {
        $this->authorize('viewAny', Setting::class);
        $settings = Setting::query()->get()->keyBy('setting_key');

        return view('admin.settings.edit', [
            'fields' => self::FIELDS,
            'assets' => self::ASSETS,
            'settings' => $settings,
        ]);
    }

    public function update(SettingRequest $request, ImageService $images, ActivityLogService $logs): RedirectResponse
    {
        $data = $request->validated();
        $settings = array_intersect_key($data['settings'], self::FIELDS);

        $pathsToDelete = [];
        $newPaths = [];

        try {
            DB::transaction(function () use ($settings, $data, $images, $logs, &$pathsToDelete, &$newPaths): void {
                foreach ($settings as $key => $value) {
                    $setting = Setting::query()->firstOrNew(['setting_key' => $key]);
                    $oldValue = $setting->value;
                    $setting->forceFill(['value' => $value, 'group_name' => self::FIELDS[$key]['group']])->save();
                    $logs->record('setting.updated', $setting, 'Website setting updated.', ['key' => $key, 'old_value' => $oldValue, 'new_value' => $value]);
                }

                foreach (array_keys(self::ASSETS) as $key) {
                    $upload = $data['assets'][$key] ?? null;

                    if ($upload === null) {
                        continue;
                    }

                    $setting = Setting::query()->firstOrNew(['setting_key' => $key]);
                    $oldPath = $setting->value;
                    $path = $images->storeOptimized($upload, 'settings');
                    $newPaths[] = $path;
                    $setting->forceFill(['value' => $path, 'group_name' => 'general'])->save();
                    $logs->record('setting.updated', $setting, 'Website image setting updated.', ['key' => $key]);
                    if ($oldPath) {
                        $pathsToDelete[] = $oldPath;
                    }
                }
            });
        } catch (\Throwable $exception) {
            foreach ($newPaths as $path) {
                $images->delete($path);
            }

            throw $exception;
        }

        foreach ($pathsToDelete as $path) {
            $images->delete($path);
        }

        return to_route('admin.settings.edit')->with('success', __('admin.settings_updated'));
    }

    public function updateExchangeRate(Request $request, ActivityLogService $logs): RedirectResponse
    {
        $this->authorize('update', new Setting);

        $validated = $request->validate([
            'usd_to_try_rate' => ['nullable', 'numeric', 'gt:0', 'max:999999'],
        ]);

        $value = $validated['usd_to_try_rate'] ?? null;

        DB::transaction(function () use ($value, $logs): void {
            $setting = Setting::query()->firstOrNew(['setting_key' => 'usd_to_try_rate']);
            $oldValue = $setting->value;
            $setting->forceFill([
                'value' => $value !== null ? (string) $value : null,
                'group_name' => 'currency',
            ])->save();

            $logs->record('setting.updated', $setting, 'Exchange rate updated.', [
                'key' => 'usd_to_try_rate',
                'old_value' => $oldValue,
                'new_value' => $setting->value,
            ]);
        });

        return back()->with('success', __('admin.settings_updated'));
    }

    public function syncExchangeRate(
        Request $request,
        ExchangeRateService $exchangeRates,
        ActivityLogService $logs,
    ): RedirectResponse {
        $this->authorize('update', new Setting);

        $validated = $request->validate([
            'usd_to_try_safety_margin' => ['nullable', 'numeric', 'min:0', 'max:9999'],
        ]);

        if (array_key_exists('usd_to_try_safety_margin', $validated)) {
            $marginInput = $validated['usd_to_try_safety_margin'];
            $safetyMargin = ($marginInput !== null && $marginInput !== '') ? (float) $marginInput : 0.0;
        } else {
            $storedMargin = Setting::query()->where('setting_key', 'usd_to_try_safety_margin')->value('value');
            $safetyMargin = is_numeric($storedMargin) ? max(0.0, (float) $storedMargin) : 0.0;
        }

        try {
            $fetched = $exchangeRates->fetchLiveUsdToTryRate();
        } catch (RuntimeException) {
            return back()->with('error', __('admin.exchange_rate_sync_failed'));
        }

        $finalRate = $exchangeRates->applySafetyMargin($fetched['base_rate'], $safetyMargin);

        DB::transaction(function () use ($finalRate, $safetyMargin, $fetched, $validated, $logs): void {
            if (array_key_exists('usd_to_try_safety_margin', $validated)) {
                Setting::query()->updateOrCreate(
                    ['setting_key' => 'usd_to_try_safety_margin'],
                    ['value' => (string) $safetyMargin, 'group_name' => 'currency'],
                );
            }

            $setting = Setting::query()->firstOrNew(['setting_key' => 'usd_to_try_rate']);
            $oldValue = $setting->value;
            $setting->forceFill([
                'value' => $finalRate,
                'group_name' => 'currency',
            ])->save();

            $logs->record('setting.updated', $setting, 'Exchange rate synced automatically.', [
                'key' => 'usd_to_try_rate',
                'old_value' => $oldValue,
                'new_value' => $finalRate,
                'base_rate' => $fetched['base_rate'],
                'safety_margin' => $safetyMargin,
                'provider' => $fetched['provider'],
            ]);
        });

        return back()->with('success', __('admin.exchange_rate_synced', [
            'base' => number_format($fetched['base_rate'], 2),
            'margin' => number_format($safetyMargin, 2),
            'final' => $finalRate,
            'provider' => $fetched['provider'],
        ]));
    }
}
