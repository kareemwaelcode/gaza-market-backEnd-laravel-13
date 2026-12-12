<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DashboardAmenity extends Model
{
    public const KEY_PATTERN = '/^[a-z][a-z0-9_-]{0,31}$/';

    public const MAX_PER_PLACE = 30;

    public const DETAILS_MAX_LENGTH = 120;

    /**
     * مفاتيح خدمات المطعم والكافيه ومطعم-كافيه (نفس services في store-type-config.js لهذه الأنواع).
     * تُعرض للزبون هذه المفاتيح فقط، وأي مفتاح آخر محفوظ للمحل لا يظهر في صفحته.
     */
    public const FOOD_SERVICE_KEYS = [
        'ac',
        'family_section',
        'outdoor_seating',
        'payment_methods',
        'payment_methods-tow',
        'parking',
    ];

    public const LOCKED_ON_FREE = ['card_payment', 'payment_methods-tow', 'whatsapp_order', 'installments'];

    protected $table = 'dashboard_amenities';

    protected $fillable = ['service_key', 'details'];

    protected function casts(): array
    {
        return [
            'place_id' => 'integer',
        ];
    }

    /**
     * مفاتيح الخدمات المعروضة للزبون لمحل من نوع متجر حسب تصنيفه (config/store_amenities.php).
     * المحل بلا تصنيف يُعامل كـ general. غير المتجر يرجع قائمة فارغة. يتطلب تحميل علاقة storeCategory.
     *
     * @return list<string>
     */
    public static function storeKeysFor(Place $place): array
    {
        if ($place->place_type !== 'store') {
            return [];
        }

        $variant = $place->storeCategory?->store_category_variant_key ?? 'general';

        return array_values(config("store_amenities.{$variant}", []));
    }

    public function place(): BelongsTo
    {
        return $this->belongsTo(Place::class, 'place_id');
    }
}