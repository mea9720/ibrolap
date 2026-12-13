<?php

namespace App\Models;

use App\Enums\AttributeInputType;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Lang;

class Attribute extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'name_tr', 'slug', 'input_type', 'unit', 'options', 'is_filterable', 'sort_order'];

    protected function casts(): array
    {
        return [
            'input_type' => AttributeInputType::class,
            'options' => 'array',
            'is_filterable' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function localizedName(): string
    {
        if (app()->getLocale() === 'tr') {
            if (filled($this->name_tr)) {
                return (string) $this->name_tr;
            }

            $key = 'catalog.attributes.'.$this->slug;
            if (Lang::has($key, 'tr')) {
                return __($key);
            }
        }

        return (string) $this->name;
    }

    public function localizedUnit(): ?string
    {
        if (! filled($this->unit)) {
            return null;
        }

        if (app()->getLocale() === 'tr') {
            $key = 'catalog.units.'.strtolower((string) $this->unit);
            if (Lang::has($key, 'tr')) {
                return __($key);
            }
        }

        return (string) $this->unit;
    }

    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class, 'category_attributes')
            ->using(CategoryAttribute::class)
            ->withPivot(['id', 'is_required', 'sort_order'])
            ->withTimestamps()
            ->orderByPivot('sort_order');
    }

    public function productAttributeValues(): HasMany
    {
        return $this->hasMany(ProductAttributeValue::class);
    }
}
