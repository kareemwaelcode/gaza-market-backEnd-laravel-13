<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\File;
use Tests\TestCase;

/**
 * يمنع تكرار خلل: دالة معرّفة بـ places-api.js ومستخدمة بالصفحة العامة لكنها غير مصدّرة
 * على window.GMPlaces، فيتجاهلها الاستهلاك بصمت (typeof api.x !== 'function').
 */
class PlacesApiExportsTest extends TestCase
{
    private const API_FILE = 'gazaMarket/js/places-api.js';

    private const CONSUMERS = [
        'gazaMarket/js/menu.js',
        'gazaMarket/js/booking.js',
        'gazaMarket/js/appointment-booking.js',
        'gazaMarket/js/workspace.js',
    ];

    public function test_every_api_method_used_by_public_pages_is_exported_on_gmplaces(): void
    {
        $source = File::get(public_path(self::API_FILE));

        $this->assertSame(1, preg_match('/window\.GMPlaces\s*=\s*\{(.*?)\};/s', $source, $block));

        $exported = array_filter(array_map(
            fn (string $entry) => trim(explode(':', $entry)[0]),
            explode(',', $block[1])
        ));

        $missing = [];

        foreach (self::CONSUMERS as $file) {
            preg_match_all('/\bapi\.([A-Za-z]+)\b/', File::get(public_path($file)), $matches);

            foreach (array_unique($matches[1]) as $method) {
                if (! in_array($method, $exported, true)) {
                    $missing[] = "{$file}: {$method}";
                }
            }
        }

        $this->assertSame([], $missing, 'Methods used by public pages but not exported by GMPlaces.');
    }

    public function test_clinic_hours_is_exported(): void
    {
        $this->assertMatchesRegularExpression(
            '/window\.GMPlaces\s*=\s*\{[^}]*\bgetClinicHours\b/s',
            File::get(public_path(self::API_FILE))
        );
    }
}