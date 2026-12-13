<?php

use App\Http\Controllers\Admin\AttributeController;
use App\Http\Controllers\Admin\BrandController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\OfferController;
use App\Http\Controllers\Admin\ProductController;
use App\Http\Controllers\Admin\ProductImageController;
use App\Http\Controllers\Admin\ProductPriceController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\SupplierController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Public\ComparisonController;
use App\Http\Controllers\Public\HomeController;
use App\Http\Controllers\Public\LocaleController;
use App\Http\Controllers\Public\OfferController as PublicOfferController;
use App\Http\Controllers\Public\ProductController as PublicProductController;
use App\Http\Controllers\Public\SitemapController;
use Illuminate\Support\Facades\Route;

Route::get('/', HomeController::class)->name('home');
Route::post('/locale', LocaleController::class)->name('locale.switch');
Route::get('/products', [PublicProductController::class, 'index'])->name('products.index');
Route::get('/products/{slug}', [PublicProductController::class, 'show'])->name('products.show');
Route::get('/offers', [PublicOfferController::class, 'index'])->name('offers.index');
Route::get('/sitemap.xml', SitemapController::class)->name('sitemap');
Route::get('/robots.txt', fn () => response("User-agent: *\nDisallow: /admin\nDisallow: /profile\nSitemap: ".url('/sitemap.xml')."\n", 200, ['Content-Type' => 'text/plain; charset=UTF-8']))->name('robots');
Route::get('/compare', [ComparisonController::class, 'index'])->name('compare.index');
Route::post('/compare/add', [ComparisonController::class, 'add'])->middleware('throttle:30,1')->name('compare.add');
Route::post('/compare/remove', [ComparisonController::class, 'remove'])->name('compare.remove');
Route::post('/compare/clear', [ComparisonController::class, 'clear'])->name('compare.clear');

Route::get('/dashboard', fn () => redirect()->route('admin.dashboard'))
    ->middleware(['auth', 'active', 'role:admin,manager,editor'])->name('dashboard');

Route::middleware(['auth', 'active'])->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
});

Route::prefix('admin')->name('admin.')->middleware(['auth', 'active', 'role:admin,manager,editor'])->group(function () {
    Route::get('/', DashboardController::class)->name('dashboard');

    Route::resource('categories', CategoryController::class)->except('show');
    Route::resource('brands', BrandController::class)->except('show');
    Route::resource('attributes', AttributeController::class)->except('show');
    Route::resource('suppliers', SupplierController::class);
    Route::get('settings', [SettingController::class, 'edit'])->name('settings.edit');
    Route::put('settings', [SettingController::class, 'update'])->name('settings.update');
    Route::patch('settings/exchange-rate', [SettingController::class, 'updateExchangeRate'])->name('settings.exchange-rate.update');
    Route::post('settings/exchange-rate/sync', [SettingController::class, 'syncExchangeRate'])->name('settings.exchange-rate.sync');

    Route::get('offers', [OfferController::class, 'index'])->name('offers.index');
    Route::get('offers/create', [OfferController::class, 'create'])->name('offers.create');
    Route::post('offers', [OfferController::class, 'store'])->name('offers.store');
    Route::patch('offers/{offer}/cancel', [OfferController::class, 'cancel'])->name('offers.cancel');

    Route::patch('products/{product}/restore', [ProductController::class, 'restore'])->name('products.restore');
    Route::patch('products/{product}/publication', [ProductController::class, 'publication'])->name('products.publication');
    Route::put('products/{product}/price', [ProductPriceController::class, 'update'])->name('products.price.update');
    Route::get('products/{product}/price-history', [ProductPriceController::class, 'history'])->name('products.price-history');
    Route::resource('products', ProductController::class)->except('show');
    Route::post('products/{product}/images', [ProductImageController::class, 'store'])->name('products.images.store');
    Route::put('products/{product}/images/{image}', [ProductImageController::class, 'replace'])->name('products.images.replace');
    Route::delete('products/{product}/images/{image}', [ProductImageController::class, 'destroy'])->name('products.images.destroy');
    Route::patch('products/{product}/images/{image}/primary', [ProductImageController::class, 'primary'])->name('products.images.primary');
    Route::patch('products/{product}/images/order', [ProductImageController::class, 'reorder'])->name('products.images.reorder');
});

require __DIR__.'/auth.php';
