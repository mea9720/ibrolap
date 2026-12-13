<?php

namespace App\Services;

use App\Enums\OfferStatus;
use App\Models\Offer;
use App\Models\Product;
use Carbon\CarbonImmutable;
use DomainException;
use InvalidArgumentException;

class WhatsAppUrlService
{
    public function __construct(
        private readonly OfferService $offerService,
        private readonly PublicCatalogCache $cache,
    ) {}

    public function forProduct(Product $product, string $productUrl): string
    {
        $activeOffer = $this->offerService->findCurrentlyActiveOffer($product);

        return $this->buildProductUrl($product, $productUrl, $activeOffer);
    }

    public function forProductWithOffer(Product $product, string $productUrl, ?Offer $activeOffer): string
    {
        if ($activeOffer !== null && $activeOffer->product_id !== $product->id) {
            throw new InvalidArgumentException('Offer must belong to the selected product.');
        }

        if ($activeOffer !== null && $activeOffer->effectiveStatus() !== OfferStatus::Active) {
            $activeOffer = null;
        }

        return $this->buildProductUrl($product, $productUrl, $activeOffer);
    }

    private function buildProductUrl(Product $product, string $productUrl, ?Offer $activeOffer): string
    {
        $phoneNumber = $this->cache->settings()['whatsapp_number'] ?? null;

        if (! is_string($phoneNumber) || trim($phoneNumber) === '') {
            throw new DomainException('The business WhatsApp number has not been configured.');
        }

        $phoneNumber = preg_replace('/\D+/', '', $phoneNumber) ?? '';

        if (str_starts_with($phoneNumber, '00')) {
            $phoneNumber = substr($phoneNumber, 2);
        }

        if (preg_match('/^[1-9]\d{7,14}$/D', $phoneNumber) !== 1) {
            throw new InvalidArgumentException('The configured WhatsApp number is not a valid international number.');
        }

        $urlParts = parse_url($productUrl);

        if (
            filter_var($productUrl, FILTER_VALIDATE_URL) === false
            || ! in_array(strtolower($urlParts['scheme'] ?? ''), ['http', 'https'], true)
        ) {
            throw new InvalidArgumentException('Product URL must be an absolute HTTP or HTTPS URL.');
        }

        $product->loadMissing('productPrice');
        $regularPrice = $product->productPrice?->price;

        if ($regularPrice === null) {
            throw new DomainException('A regular price is required to build a WhatsApp inquiry link.');
        }

        $displayedPrice = $activeOffer?->offer_price ?? $regularPrice;

        $lines = [
            __('whatsapp.inquiry'),
            __('whatsapp.product', ['name' => $product->localizedName()]),
            __('whatsapp.model', ['model' => $product->model ?: __('whatsapp.not_specified')]),
            __('whatsapp.displayed_price', ['price' => $this->formatUsd($displayedPrice)]),
        ];

        if ($activeOffer !== null) {
            $expiresAt = CarbonImmutable::createFromInterface($activeOffer->expires_at)
                ->utc()
                ->format('Y-m-d H:i:s');

            $lines[] = __('whatsapp.offer_price', ['price' => $this->formatUsd($activeOffer->offer_price)]);
            $lines[] = __('whatsapp.offer_expires_at', ['expires_at' => $expiresAt]);
        }

        $lines[] = __('whatsapp.product_url', ['url' => $productUrl]);
        $message = implode("\n", $lines);

        return 'https://wa.me/'.$phoneNumber.'?text='.rawurlencode($message);
    }

    public function businessContactUrl(): ?string
    {
        $phoneNumber = $this->cache->settings()['whatsapp_number'] ?? null;

        if (! is_string($phoneNumber) || trim($phoneNumber) === '') {
            return null;
        }

        $phoneNumber = preg_replace('/\D+/', '', $phoneNumber) ?? '';

        if (str_starts_with($phoneNumber, '00')) {
            $phoneNumber = substr($phoneNumber, 2);
        }

        return preg_match('/^[1-9]\d{7,14}$/D', $phoneNumber) === 1
            ? 'https://wa.me/'.$phoneNumber
            : null;
    }

    private function formatUsd(string|int $amount): string
    {
        return $amount.' USD';
    }
}
