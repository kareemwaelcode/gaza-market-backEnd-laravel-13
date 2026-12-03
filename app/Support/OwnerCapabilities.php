<?php

namespace App\Support;

use App\Models\DashboardAd;
use App\Models\DashboardAppointment;
use App\Models\DashboardSubscriber;
use App\Models\DashboardTable;
use App\Models\DashboardWorkspacePricing;
use App\Models\Place;

/**
 * مفاتيح صفحات وميزات لوحة صاحب المحل المتاحة لمحل معيّن.
 *
 * مصدر واحد للـ sidebar وحارس الصفحات (owner.feature). لا يعرّف قواعد جديدة للأنشطة:
 * يقرأ نفس شروط الـ APIs (supportsPlace في الموديلات وإعدادات config/dashboard_plan.php).
 * شروط المنيو والمنتجات والخدمات تعكس ما في Controllers لوحة التحكم، وتحرسها
 * OwnerCapabilitiesTest (اتساق القدرات مع ردود الـ APIs).
 *
 * إخفاء رابط بالـ sidebar لا يغني عن حماية الـ API؛ الخادم هو المرجع النهائي.
 */
final class OwnerCapabilities
{
    /** متاحة لكل الأنشطة. */
    public const ALWAYS = ['dashboard', 'profile', 'packages', 'notifications', 'settings'];

    /** أنواع النشاط التي تدعم المنيو (MenuItemController::MENU_PLACE_TYPES). */
    private const MENU_PLACE_TYPES = ['restaurant', 'cafe', 'restaurant-cafe'];

    /** مفاتيح الصفحات والميزات بعد استبعاد ALWAYS، لاستخدامها في الحارس والاختبارات. */
    public const FEATURES = [
        'menu', 'products', 'discounts', 'services', 'item-categories',
        'tables', 'reservations', 'appointments', 'clinic-hours',
        'prices', 'subscribers', 'subscription-requests', 'amenities', 'ads',
    ];

    /** @return list<string> */
    public static function for(Place $place): array
    {
        $place->loadMissing('storeCategory');

        $type = $place->place_type;
        $variant = $place->storeCategory?->store_category_variant_key ?? 'general';

        $menu = in_array($type, self::MENU_PLACE_TYPES, true);

        $products = $type === 'store'
            && ! in_array($variant, config('dashboard_plan.store_products.no_product_variants'), true);

        $services = $type === 'store'
            && in_array($variant, config('dashboard_plan.service_items.variants'), true);

        $booking = DashboardTable::supportsPlace($place);
        $clinic = DashboardAppointment::supportsPlace($place);
        $workspaceSubscribers = DashboardSubscriber::supportsPlace($place);

        $features = [
            'menu' => $menu,
            'products' => $products,
            'discounts' => $products
                && in_array($variant, config('dashboard_plan.store_products.discount_variants'), true),
            'services' => $services,
            'item-categories' => $menu || $products || $services,
            'tables' => $booking,
            'reservations' => $booking,
            'appointments' => $clinic,
            'clinic-hours' => $clinic,
            'prices' => DashboardWorkspacePricing::supportsPlace($place),
            'subscribers' => $workspaceSubscribers,
            'subscription-requests' => $workspaceSubscribers,
            // الخدمات والمزايا (التوصيل، الدفع، الضمان...): كل الأنشطة. الـ API لا يقيّد النوع،
            // و store-type-config.js يعرّف قائمة services لكل نوع، بما فيه الكافيه والمتجر والعيادة.
            'amenities' => true,
            'ads' => DashboardAd::allowedTypes($place) !== [],
        ];

        return [...self::ALWAYS, ...array_keys(array_filter($features))];
    }

    public static function allows(Place $place, string $feature): bool
    {
        return in_array($feature, self::for($place), true);
    }
}