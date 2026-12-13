<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Services\PublicCatalogService;
use Carbon\CarbonImmutable;
use Illuminate\View\View;

class OfferController extends Controller
{
    public function index(PublicCatalogService $catalog): View
    {
        $offers = $catalog->activeOffersQuery()
            ->with(['product.category', 'product.brand', 'product.primaryImage', 'product.images', 'product.productPrice', 'product.productAttributeValues.attribute'])
            ->orderBy('expires_at')
            ->paginate(12);

        $offers->getCollection()->each(function ($offer): void {
            $referencePrice = (float) $offer->regular_price_snapshot;
            $discountAmount = $referencePrice - (float) $offer->offer_price;
            $offer->setAttribute('discount_amount', number_format($discountAmount, 2, '.', ''));
            $offer->setAttribute('discount_percentage', $referencePrice > 0 ? round(($discountAmount / $referencePrice) * 100) : 0);
            $offer->setAttribute('countdown_seconds', max(0, CarbonImmutable::now('UTC')->diffInSeconds($offer->expires_at, false)));
        });

        return view('public.offers.index', [
            'offers' => $offers,
            'settings' => $catalog->settings(),
            'whatsappUrls' => $offers->getCollection()->mapWithKeys(fn ($offer) => [
                $offer->id => $catalog->whatsappUrl($offer->product, $offer),
            ]),
        ]);
    }
}
