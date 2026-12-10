<?php

namespace App\Support;

use App\Models\DashboardAd;
use App\Models\DashboardAppointment;
use App\Models\DashboardSubscriber;
use App\Models\DashboardTable;
use App\Models\DashboardWorkspacePricing;
use App\Models\Place;

final class OwnerCapabilities
{
    public const ALWAYS = ['dashboard', 'profile', 'packages', 'notifications'];

    private const MENU_PLACE_TYPES = ['restaurant', 'cafe', 'restaurant-cafe'];

    public const FEATURES = [
        'menu', 'products', 'discounts', 'services', 'item-categories',
        'tables', 'reservations', 'appointments', 'clinic-hours',
        'prices', 'subscribers', 'subscription-requests', 'amenities', 'ads',
    ];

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