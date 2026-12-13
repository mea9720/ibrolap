<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Lang;

class Category extends Model
{
    use HasFactory;

    protected $fillable = ['parent_id', 'name', 'name_tr', 'slug', 'description', 'description_tr', 'image', 'sort_order', 'is_active'];

    protected function casts(): array
    {
        return ['sort_order' => 'integer', 'is_active' => 'boolean'];
    }

    public function localizedName(): string
    {
        if (app()->getLocale() === 'tr') {
            if (filled($this->name_tr)) {
                return (string) $this->name_tr;
            }

            $key = 'catalog.categories.'.$this->slug;
            if (Lang::has($key, 'tr')) {
                return __($key);
            }
        }

        return (string) $this->name;
    }

    public function localizedDescription(): ?string
    {
        if (app()->getLocale() === 'tr' && filled($this->description_tr)) {
            return (string) $this->description_tr;
        }

        return $this->description;
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(self::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(self::class, 'parent_id')->orderBy('sort_order');
    }

    public function products(): HasMany
    {
        return $this->hasMany(Product::class);
    }

    public function attributes(): BelongsToMany
    {
        return $this->belongsToMany(Attribute::class, 'category_attributes')
            ->using(CategoryAttribute::class)
            ->withPivot(['id', 'is_required', 'sort_order'])
            ->withTimestamps()
            ->orderByPivot('sort_order');
    }
}
