<?php

namespace App\Http\Controllers\Public;

use App\Http\Controllers\Controller;
use App\Services\PublicCatalogCache;
use App\Services\PublicCatalogService;
use Illuminate\Http\Response;

class SitemapController extends Controller
{
    public function __invoke(PublicCatalogService $catalog, PublicCatalogCache $cache): Response
    {
        $xml = $cache->remember('sitemap.xml', now()->addMinutes(10), function () use ($catalog): string {
            $urls = [route('home'), route('products.index'), route('offers.index')];
            $escaped = fn (string $url): string => htmlspecialchars($url, ENT_XML1 | ENT_QUOTES, 'UTF-8');
            $output = '<?xml version="1.0" encoding="UTF-8"?>'."\n".'<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">';

            foreach ($urls as $url) {
                $output .= '<url><loc>'.$escaped($url).'</loc></url>';
            }

            $catalog->publishedProductsQuery()->select(['products.id', 'products.slug', 'products.updated_at'])
                ->orderBy('products.id')->chunkById(500, function ($products) use (&$output, $escaped): void {
                    foreach ($products as $product) {
                        $output .= '<url><loc>'.$escaped(route('products.show', $product->slug)).'</loc><lastmod>'.$product->updated_at->toAtomString().'</lastmod></url>';
                    }
                });

            return $output.'</urlset>';
        });

        return response($xml, 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
            'Cache-Control' => 'public, max-age=300, s-maxage=600',
        ]);
    }
}
