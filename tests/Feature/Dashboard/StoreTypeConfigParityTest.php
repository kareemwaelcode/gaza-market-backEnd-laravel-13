<?php

namespace Tests\Feature\Dashboard;

use App\Enums\StoreCategoryVariant;
use PHPUnit\Framework\Attributes\DataProvider;
use Symfony\Component\Process\ExecutableFinder;
use Symfony\Component\Process\Process;
use Tests\TestCase;

/**
 * اتساق قواعد الأنشطة بين config/dashboard_plan.php (الخادم) و
 * public/gazaMarket/js/store-type-config.js (الفرونت). الملف الثاني يُحمَّل بـ node
 * عبر tests/Support/store-type-config-dump.cjs. يُتخطى الاختبار لو node غير موجود.
 *
 * خارج النطاق عمداً: حد تصنيفات المنتجات المجاني (الفرونت 5 لبعض الأنواع، والخادم 8 ثابت)،
 * إلى أن يُحسم أي الرقمين هو المقصود.
 */
class StoreTypeConfigParityTest extends TestCase
{
    /** @var array{stores: array<string, array<string, mixed>>, types: array<string, array<string, mixed>>}|null */
    private static ?array $dump = null;

    /** @return array<string, array{0: string}> */
    public static function variants(): array
    {
        $cases = [];

        foreach (StoreCategoryVariant::cases() as $case) {
            $cases[$case->value] = [$case->value];
        }

        return $cases;
    }

    /** @return array<string, array{0: string}> */
    public static function foodTypes(): array
    {
        return [
            'restaurant' => ['restaurant'],
            'cafe' => ['cafe'],
            'restaurant-cafe' => ['restaurant-cafe'],
        ];
    }

    #[DataProvider('variants')]
    public function test_store_variant_rules_match_server_config(string $variant): void
    {
        $js = $this->dump()['stores'][$variant];

        $this->assertTrue($js['exists'], "المفتاح [{$variant}] موجود في StoreCategoryVariant وغير معرّف في STORE_VARIANTS.");

        $this->assertSame(
            ! in_array($variant, config('dashboard_plan.store_products.no_product_variants'), true),
            $js['hasProducts'],
            "[{$variant}] hasProducts مقابل no_product_variants"
        );
        $this->assertSame(
            in_array($variant, config('dashboard_plan.store_products.discount_variants'), true),
            $js['hasDiscounts'],
            "[{$variant}] hasDiscounts مقابل discount_variants"
        );
        $this->assertSame(
            in_array($variant, config('dashboard_plan.service_items.variants'), true),
            $js['hasServiceItems'],
            "[{$variant}] hasServiceItems مقابل service_items.variants"
        );
        $this->assertSame(
            in_array($variant, config('dashboard_plan.appointments.variants'), true),
            $js['hasAppointments'],
            "[{$variant}] hasAppointments مقابل appointments.variants"
        );

        $free = $js['free'];

        $this->assertSame(config('dashboard_plan.ads.free_limit'), $free['ads'], "[{$variant}] حد الإعلانات المجاني");

        if ($js['hasProducts']) {
            $this->assertSame(
                config("dashboard_plan.store_products.free_by_variant.{$variant}")
                    ?? config('dashboard_plan.store_products.free_default'),
                $free['products'],
                "[{$variant}] حد المنتجات المجاني"
            );
        } else {
            $this->assertArrayNotHasKey('products', $free, "[{$variant}] لا منتجات لكن الفرونت يعرض حد منتجات");
        }

        if ($js['hasDiscounts']) {
            $this->assertSame(
                config('dashboard_plan.store_products.discounted_free'),
                $free['discountedProducts'],
                "[{$variant}] حد المنتجات المخفّضة المجاني"
            );
        }

        if ($js['hasAppointments']) {
            $this->assertSame(config('dashboard_plan.appointments.free_limit'), $free['appointments'], "[{$variant}] حد المواعيد المجاني");
        }
    }

    #[DataProvider('variants')]
    public function test_store_amenity_keys_match_server_config(string $variant): void
    {
        $this->assertSame(
            config("store_amenities.{$variant}"),
            $this->dump()['stores'][$variant]['services'],
            "[{$variant}] مفاتيح الخدمات في config/store_amenities.php مقابل services في الفرونت"
        );
    }

    #[DataProvider('foodTypes')]
    public function test_food_type_limits_match_server_config(string $type): void
    {
        $free = $this->dump()['types'][$type]['free'];

        $this->assertSame(config('dashboard_plan.item_limits.free.menu'), $free['menuItems'], "[{$type}] حد أصناف المنيو");
        $this->assertSame(config('dashboard_plan.category_limits.free.menu'), $free['menuCategories'], "[{$type}] حد تصنيفات المنيو");
        $this->assertSame(config('dashboard_plan.ads.free_limit'), $free['ads'], "[{$type}] حد الإعلانات");

        if (in_array($type, config('dashboard_plan.tables.place_types'), true)) {
            $this->assertSame(config('dashboard_plan.tables.free_limit'), $free['tables'], "[{$type}] حد الطاولات");
            $this->assertSame(config('dashboard_plan.reservations.free_limit'), $free['reservations'], "[{$type}] حد الحجوزات");
        } else {
            $this->assertArrayNotHasKey('tables', $free, "[{$type}] لا طاولات على الخادم لكن الفرونت يعرضها");
            $this->assertArrayNotHasKey('reservations', $free, "[{$type}] لا حجوزات على الخادم لكن الفرونت يعرضها");
        }
    }

    /** @return array{stores: array<string, array<string, mixed>>, types: array<string, array<string, mixed>>} */
    private function dump(): array
    {
        if (self::$dump !== null) {
            return self::$dump;
        }

        $node = (new ExecutableFinder)->find('node');

        if ($node === null) {
            $this->markTestSkipped('node غير مثبت: لا يمكن تحميل store-type-config.js.');
        }

        $process = new Process([
            $node,
            base_path('tests/Support/store-type-config-dump.cjs'),
            public_path('gazaMarket/js/store-type-config.js'),
            json_encode(array_map(fn (StoreCategoryVariant $v) => $v->value, StoreCategoryVariant::cases())),
        ]);
        $process->setTimeout(30)->run();

        $this->assertTrue($process->isSuccessful(), 'فشل تشغيل سكربت node: '.$process->getErrorOutput());

        return self::$dump = json_decode($process->getOutput(), true, 512, JSON_THROW_ON_ERROR);
    }
}