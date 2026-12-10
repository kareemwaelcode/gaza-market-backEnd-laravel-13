<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class DashboardStoreProduct extends Model
{
public const EXTRA_KEYS = ['unit' => 40, 'origin' => 40, 'condition' => 40, 'expiry' => 20];
protected $table = 'dashboard_store_products';
protected $fillable = [
'name', 'price', 'is_available', 'has_discount', 'item_category_id',
'details', 'brand', 'size', 'color', 'material', 'extra',
];

protected function casts(): array
{
return [
    'place_id' => 'integer',
    'item_category_id' => 'integer',
    'price' => 'decimal:2',
    'is_available' => 'boolean',
    'has_discount' => 'boolean',
    'extra' => 'array',
];
}

protected function imageUrl(): Attribute
{
return Attribute::get(fn () => $this->image
    ? Storage::disk('public')->url($this->image)
    : null);
}

/** تصنيف المتجر؛ المحل بلا تصنيف يُعامل كـ general. يتطلب تحميل علاقة storeCategory. */
public static function variantOf(Place $place): string
{
return $place->storeCategory?->store_category_variant_key ?? 'general';
}

/** نفس شرط StoreProductController::supportsProducts: متجر، وتصنيفه ليس من الأنواع الخدمية بلا منتجات. */
public static function supportsPlace(Place $place): bool
{
return $place->place_type === 'store'
    && ! in_array(self::variantOf($place), config('dashboard_plan.store_products.no_product_variants'), true);
}

/** حد المنتجات حسب الباقة؛ null يعني بلا حد تجاري (الباقة المدفوعة). */
public static function limitFor(string $variant, ?string $plan): ?int
{
if ($plan === 'paid') {
    return null;
}

return (int) (config("dashboard_plan.store_products.free_by_variant.{$variant}")
    ?? config('dashboard_plan.store_products.free_default'));
}

/** حد المنتجات المخفّضة؛ null يعني بلا حد (باقة مدفوعة أو نوع لا يدعم الخصم). */
public static function discountLimitFor(string $variant, ?string $plan): ?int
{
if ($plan === 'paid' || ! in_array($variant, config('dashboard_plan.store_products.discount_variants'), true)) {
    return null;
}

return (int) config('dashboard_plan.store_products.discounted_free');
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