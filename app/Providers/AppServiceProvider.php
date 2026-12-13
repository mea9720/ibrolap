<?php

namespace App\Providers;

use App\Models\Attribute;
use App\Models\Brand;
use App\Models\Category;
use App\Models\Offer;
use App\Models\Product;
use App\Models\ProductAttributeValue;
use App\Models\ProductImage;
use App\Models\ProductPrice;
use App\Models\Setting;
use App\Models\Supplier;
use App\Policies\AttributePolicy;
use App\Policies\BrandPolicy;
use App\Policies\CategoryPolicy;
use App\Policies\OfferPolicy;
use App\Policies\ProductPolicy;
use App\Policies\SettingPolicy;
use App\Policies\SupplierPolicy;
use App\Services\PublicCatalogCache;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Gate::policy(Category::class, CategoryPolicy::class);
        Gate::policy(Brand::class, BrandPolicy::class);
        Gate::policy(Attribute::class, AttributePolicy::class);
        Gate::policy(Product::class, ProductPolicy::class);
        Gate::policy(Offer::class, OfferPolicy::class);
        Gate::policy(Setting::class, SettingPolicy::class);
        Gate::policy(Supplier::class, SupplierPolicy::class);

        $invalidateCatalog = static fn () => app(PublicCatalogCache::class)->invalidate();
        foreach ([Product::class, ProductPrice::class, ProductImage::class, Offer::class, Category::class, Brand::class, Attribute::class, ProductAttributeValue::class, Setting::class] as $model) {
            $model::saved($invalidateCatalog);
            $model::deleted($invalidateCatalog);
        }
        Product::restored($invalidateCatalog);
    }
}
