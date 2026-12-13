<?php

namespace App\Http\Middleware;

use Carbon\Carbon;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    public const SUPPORTED_LOCALES = ['ar', 'tr'];

    private const ARAB_COUNTRIES = [
        'AE', 'BH', 'DJ', 'DZ', 'EG', 'IQ', 'JO', 'KM', 'KW', 'LB', 'LY',
        'MA', 'MR', 'OM', 'PS', 'QA', 'SA', 'SD', 'SO', 'SY', 'TN', 'YE',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $locale = $this->resolveLocale($request);

        App::setLocale($locale);
        Carbon::setLocale($locale);

        /** @var Response $response */
        $response = $next($request);
        $response->headers->set('Vary', 'Accept-Language', false);
        $response->headers->set('Cache-Control', 'no-cache, no-store, must-revalidate, private');

        return $response;
    }

    private function resolveLocale(Request $request): string
    {
        if ($request->hasSession()) {
            $sessionLocale = $request->session()->get('locale');
            if (is_string($sessionLocale) && in_array($sessionLocale, self::SUPPORTED_LOCALES, true)) {
                return $sessionLocale;
            }
        }

        $cookieLocale = $request->cookie('app_locale');
        if (is_string($cookieLocale) && in_array($cookieLocale, self::SUPPORTED_LOCALES, true)) {
            if ($request->hasSession()) {
                $request->session()->put('locale', $cookieLocale);
            }

            return $cookieLocale;
        }

        $country = strtoupper((string) ($request->header('CF-IPCountry') ?: $request->header('X-Country-Code')));
        if ($country === 'TR') {
            return 'tr';
        }
        if (in_array($country, self::ARAB_COUNTRIES, true)) {
            return 'ar';
        }

        foreach ($request->getLanguages() as $language) {
            $base = strtolower(substr((string) $language, 0, 2));
            if (in_array($base, self::SUPPORTED_LOCALES, true)) {
                return $base;
            }
        }

        $fallback = (string) config('app.locale', 'ar');

        return in_array($fallback, self::SUPPORTED_LOCALES, true) ? $fallback : 'ar';
    }
}
