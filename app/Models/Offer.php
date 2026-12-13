<?php

namespace App\Models;

use App\Enums\OfferStatus;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use LogicException;

class Offer extends Model
{
    use HasFactory;

    protected $fillable = [
        'product_id', 'offer_price', 'starts_at', 'expires_at', 'status', 'created_by',
    ];

    protected static function booted(): void
    {
        static::updating(function (self $offer): void {
            if ($offer->isDirty('regular_price_snapshot')) {
                throw new LogicException('An offer regular price snapshot is immutable.');
            }
        });
    }

    protected function casts(): array
    {
        return [
            'regular_price_snapshot' => 'decimal:2',
            'offer_price' => 'decimal:2',
            'starts_at' => 'immutable_datetime',
            'expires_at' => 'immutable_datetime',
            'status' => OfferStatus::class,
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class)->withTrashed();
    }

    public function createdBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function effectiveStatus(): OfferStatus
    {
        $now = CarbonImmutable::now('UTC');

        if ($this->status === OfferStatus::Cancelled) {
            return OfferStatus::Cancelled;
        }

        if ($this->expires_at->lessThanOrEqualTo($now)) {
            return OfferStatus::Expired;
        }

        if ($this->starts_at->greaterThan($now)) {
            return OfferStatus::Scheduled;
        }

        return OfferStatus::Active;
    }
}
