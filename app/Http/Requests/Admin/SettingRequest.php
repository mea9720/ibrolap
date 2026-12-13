<?php

namespace App\Http\Requests\Admin;

use App\Models\Setting;
use Illuminate\Foundation\Http\FormRequest;

class SettingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('update', new Setting);
    }

    public function rules(): array
    {
        return [
            'settings' => ['required', 'array'],
            'settings.business_name' => ['nullable', 'string', 'max:255'],
            'settings.whatsapp_number' => ['nullable', 'string', 'max:32', 'regex:/^\+?[0-9 ()-]{8,24}$/'],
            'settings.contact_phone' => ['nullable', 'string', 'max:32'],
            'settings.business_email' => ['nullable', 'email', 'max:255'],
            'settings.address' => ['nullable', 'string', 'max:2000'],
            'settings.facebook_url' => ['nullable', 'url', 'regex:/^https?:\/\//i', 'max:500'],
            'settings.instagram_url' => ['nullable', 'url', 'regex:/^https?:\/\//i', 'max:500'],
            'settings.youtube_url' => ['nullable', 'url', 'regex:/^https?:\/\//i', 'max:500'],
            'settings.homepage_title' => ['nullable', 'string', 'max:255'],
            'settings.homepage_title_tr' => ['nullable', 'string', 'max:255'],
            'settings.homepage_description' => ['nullable', 'string', 'max:1000'],
            'settings.homepage_description_tr' => ['nullable', 'string', 'max:1000'],
            'settings.footer_content' => ['nullable', 'string', 'max:5000'],
            'settings.footer_content_tr' => ['nullable', 'string', 'max:5000'],
            'settings.usd_to_try_rate' => ['nullable', 'numeric', 'gt:0', 'max:999999'],
            'settings.usd_to_try_safety_margin' => ['nullable', 'numeric', 'min:0', 'max:9999'],
            'settings.primary_color' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'settings.accent_color' => ['nullable', 'regex:/^#[0-9A-Fa-f]{6}$/'],
            'assets' => ['nullable', 'array'],
            'assets.logo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120', 'dimensions:max_width=4000,max_height=4000'],
            'assets.favicon' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120', 'dimensions:max_width=1000,max_height=1000'],
        ];
    }
}
