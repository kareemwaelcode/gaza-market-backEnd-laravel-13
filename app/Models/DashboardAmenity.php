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

    /**
     * مفاتيح خدمات مساحة العمل (نفس services للنوع workspace في store-type-config.js).
     * تُقبل عند الحفظ وتُعرض للزبون هذه المفاتيح فقط، ويتحقق اختبار من تطابقها مع ملف الإعدادات.
     */
    public const WORKSPACE_SERVICE_KEYS = [
        'wifi',
        'electricity',
        'printing',
        'screens',
        'private_rooms',
        'drinks',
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
     * مفاتيح الخدمات المسموح بها لنوع المحل: الأكل، المتجر حسب تصنيفه، ومساحة العمل.
     * أي نوع آخر يرجع قائمة فارغة. تُستخدم عند الحفظ (رفض المفتاح الغريب) وعند العرض.
     *
     * @return list<string>
     */
    public static function allowedKeysFor(Place $place): array
    {
        if (in_array($place->place_type, DashboardMenuItem::PLACE_TYPES, true)) {
            return self::FOOD_SERVICE_KEYS;
        }

        if (in_array($place->place_type, DashboardWorkspacePricing::PLACE_TYPES, true)) {
            return self::WORKSPACE_SERVICE_KEYS;
        }

        return self::storeKeysFor($place);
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