<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** خدمة بسعر ومدة تنفيذ يعرضها محل خدمي (خياط، صالون، مغسلة...). */
class DashboardStoreService extends Model
{
    protected $table = 'dashboard_store_services';

    /** place_id لا يدخل هنا عمداً: يُحدد من الجلسة فقط. */
    protected $fillable = [
        'name', 'description', 'price', 'price_from', 'duration', 'item_category_id',
    ];

    protected function casts(): array
    {
        return [
            'place_id' => 'integer',
            'item_category_id' => 'integer',
            'price' => 'decimal:2',
            'price_from' => 'boolean',
        ];
    }

    /** تصنيف المتجر؛ المحل بلا تصنيف يُعامل كـ general. يتطلب تحميل علاقة storeCategory. */
    public static function supportsPlace(Place $place): bool
    {
        $variant = $place->storeCategory?->store_category_variant_key ?? 'general';

        return $place->place_type === 'store'
            && in_array($variant, config('dashboard_plan.service_items.variants'), true);
    }

    /** حد الخدمات حسب الباقة؛ null يعني بلا حد تجاري (الباقة المدفوعة). */
    public static function limitFor(?string $plan): ?int
    {
        return $plan === 'paid'
            ? null
            : (int) config('dashboard_plan.service_items.free_limit');
    }

    public function place(): BelongsTo
    {
        return $this->belongsTo(Place::class, 'place_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(DashboardItemCategory::class, 'item_category_id');
    }
}