<?php

namespace App\Models;

use App\Enums\AvailabilityStatus;
use App\Enums\ConditionStatus;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Product extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $fillable = [
        'category_id', 'brand_id', 'name', 'name_tr', 'slug', 'model', 'sku',
        'short_description', 'short_description_tr', 'description', 'description_tr',
        'condition_status', 'availability_status', 'warranty', 'warranty_tr',
        'is_featured', 'meta_title', 'meta_description',
    ];

    public function localizedName(): string
    {
        if (app()->getLocale() === 'tr' && filled($this->name_tr)) {
            return (string) $this->name_tr;
        }

        return (string) $this->name;
    }

    public function localizedShortDescription(): ?string
    {
        if (app()->getLocale() === 'tr' && filled($this->short_description_tr)) {
            return (string) $this->short_description_tr;
        }

        return $this->short_description;
    }

    public function localizedDescription(): ?string
    {
        if (app()->getLocale() === 'tr' && filled($this->description_tr)) {
            return (string) $this->description_tr;
        }

        return $this->description;
    }

    public function localizedWarranty(): ?string
    {
        if (app()->getLocale() === 'tr' && filled($this->warranty_tr)) {
            return (string) $this->warranty_tr;
        }

        return $this->warranty;
    }

    protected function casts(): array
    {
        return [
            'condition_status' => ConditionStatus::class,
            'availability_status' => AvailabilityStatus::class,
            'is_featured' => 'boolean',
            'is_published' => 'boolean',
            'published_at' => 'immutable_datetime',
        ];
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }

    public function images(): HasMany
    {
        return $this->hasMany(ProductImage::class)->orderBy('sort_order');
    }

    public function primaryImage(): HasOne
    {
        return $this->hasOne(ProductImage::class)->where('is_primary', true);
    }

    public function productPrice(): HasOne
    {
        return $this->hasOne(ProductPrice::class);
    }

    public function priceHistories(): HasMany
    {
        return $this->hasMany(PriceHistory::class)->orderByDesc('created_at');
    }

    public function offers(): HasMany
    {
        return $this->hasMany(Offer::class);
    }

    public function productAttributeValues(): HasMany
    {
        return $this->hasMany(ProductAttributeValue::class);
    }

    public function productViews(): HasMany
    {
        return $this->hasMany(ProductView::class);
    }

    public function suppliers(): BelongsToMany
    {
        return $this->belongsToMany(Supplier::class, 'product_supplier')
            ->withPivot(['cost_price', 'notes'])
            ->withTimestamps()
            ->orderBy('name');
    }

    /**
     * @return array<int, array{supplier_id: int, supplier_name: string, cost_price: float}>
     */
    public function supplierCosts(): array
    {
        return $this->suppliers
            ->filter(fn (Supplier $supplier) => $supplier->pivot?->cost_price !== null)
            ->map(fn (Supplier $supplier) => [
                'supplier_id' => $supplier->id,
                'supplier_name' => $supplier->name,
                'cost_price' => (float) $supplier->pivot->cost_price,
            ])
            ->values()
            ->all();
    }

    public function lowestSupplierCost(): ?float
    {
        $costs = array_column($this->supplierCosts(), 'cost_price');

        return $costs !== [] ? min($costs) : null;
    }

    public function highestSupplierCost(): ?float
    {
        $costs = array_column($this->supplierCosts(), 'cost_price');

        return $costs !== [] ? max($costs) : null;
    }
}
