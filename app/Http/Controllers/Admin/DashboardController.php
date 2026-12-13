<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OfferStatus;
use App\Http\Controllers\Controller;
use App\Models\Offer;
use App\Models\Product;
use App\Models\ProductView;
use App\Models\Setting;
use App\Services\OfferService;
use Carbon\CarbonImmutable;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(OfferService $offerService): View
    {
        $now = CarbonImmutable::now('UTC');

        $expiredOffers = Offer::query()
            ->where('status', OfferStatus::Expired->value)
            ->orWhere(function ($query) use ($now): void {
                $query->whereIn('status', [OfferStatus::Scheduled->value, OfferStatus::Active->value])
                    ->where('expires_at', '<=', $now);
            })
            ->count();

        return view('dashboard', [
            'totalProducts' => Product::query()->count(),
            'publishedProducts' => Product::query()->where('is_published', true)->count(),
            'unpublishedProducts' => Product::query()->where('is_published', false)->count(),
            'activeOffers' => $offerService->currentlyActiveOffersQuery()->count(),
            'scheduledOffers' => Offer::query()
                ->where('status', OfferStatus::Scheduled->value)
                ->where('starts_at', '>', $now)
                ->where('expires_at', '>', $now)
                ->count(),
            'expiredOffers' => $expiredOffers,
            'totalViews' => ProductView::query()->count(),
            'usdToTryRate' => Setting::query()->where('setting_key', 'usd_to_try_rate')->value('value'),
            'usdToTrySafetyMargin' => Setting::query()->where('setting_key', 'usd_to_try_safety_margin')->value('value'),
            'mostViewedProducts' => Product::query()
                ->where('is_published', true)
                ->whereHas('productViews')
                ->with(['brand', 'primaryImage', 'productPrice'])
                ->withCount('productViews')
                ->orderByDesc('product_views_count')
                ->limit(5)
                ->get(),
        ]);
    }
}
