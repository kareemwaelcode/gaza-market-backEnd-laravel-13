<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class Place extends Model
{
    public const STATUS_PENDING = 'pending';

    public const STATUS_APPROVED = 'approved';

    public const STATUS_REJECTED = 'rejected';

    public const STATUSES = [
        self::STATUS_PENDING,
        self::STATUS_APPROVED,
        self::STATUS_REJECTED,
    ];

    public const TYPES = ['workspace', 'cafe', 'restaurant', 'restaurant-cafe', 'store'];

    protected $table = 'places';

    protected $fillable = [
        'place_name',
        'place_type',
        'place_address',
        'place_phone',
        'place_whatsapp',
        'store_category_id',
        'area_id',
    ];

    protected function casts(): array
    {
        return [
            'place_is_open' => 'boolean',
            'place_lat' => 'decimal:7',
            'place_lng' => 'decimal:7',
            'place_approved_at' => 'datetime',
            'place_activated_at' => 'datetime',
            'store_category_id' => 'integer',
            'area_id' => 'integer',
            'user_id' => 'integer',
            'place_plan_expires_at' => 'datetime',
        ];
    }

    protected function placePlan(): Attribute
    {
        return Attribute::get(function (?string $value) {
            if ($value === 'paid' && $this->place_plan_expires_at !== null && $this->place_plan_expires_at->isPast()) {
                return 'free';
            }

            return $value;
        });
    }

    protected function logoUrl(): Attribute
    {
        return Attribute::get(fn () => $this->place_logo
            ? Storage::disk('public')->url($this->place_logo)
            : null);
    }

    protected function whatsappLink(): Attribute
    {
        return Attribute::get(fn () => $this->place_whatsapp
            ? 'https://wa.me/'.ltrim($this->place_whatsapp, '+')
            : null);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id')->withTrashed();
    }

    public function subscriptions(): HasMany
    {
        return $this->hasMany(PlaceSubscription::class, 'place_id');
    }

    public function menuItems(): HasMany
    {
        return $this->hasMany(DashboardMenuItem::class, 'place_id');
    }

    public function area(): BelongsTo
    {
        return $this->belongsTo(Area::class, 'area_id');
    }

    public function storeCategory(): BelongsTo
    {
        return $this->belongsTo(StoreCategory::class, 'store_category_id');
    }

    /**
     * مفتاح تصنيف المتجر الذي تعتمده الواجهة (مصدر واحد مع OwnerCapabilities).
     * null لغير المتاجر، و general لمتجر بلا تصنيف. يتطلب تحميل store_category_variant_key.
     */
    public function storeVariant(): ?string
    {
        if ($this->place_type !== 'store') {
            return null;
        }

        return $this->storeCategory?->store_category_variant_key ?? 'general';
    }

    public function scopeApproved(Builder $query): Builder
    {
        return $query->where('place_status', self::STATUS_APPROVED);
    }

    public function scopeNotRejected(Builder $query): Builder
    {
        return $query->where('place_status', '!=', self::STATUS_REJECTED);
    }

    public function scopePending(Builder $query): Builder
    {
        return $query->where('place_status', self::STATUS_PENDING);
    }

    public function deleteWithSubscriptions(): void
    {
        DB::transaction(function () {
            $locked = self::whereKey($this->id)->lockForUpdate()->firstOrFail();

            PlaceSubscription::where('place_id', $locked->id)->delete();

            $locked->delete();

            if ($locked->place_status === self::STATUS_APPROVED) {
                User::whereKey($locked->user_id)->where('user_role', 'store_owner')->update(['user_role' => 'user']);
            }
        });
    }
}