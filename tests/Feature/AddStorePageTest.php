<?php

namespace Tests\Feature;

use App\Models\Area;
use App\Models\Regions;
use App\Models\StoreCategory;
use App\Models\StoreCategoryGroup;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AddStorePageTest extends TestCase
{
    use RefreshDatabase;

    private function makeGroup(string $slug, string $nameEn, string $nameAr, int $order = 1): StoreCategoryGroup
    {
        $group = new StoreCategoryGroup;
        $group->forceFill([
            'store_category_group_slug' => $slug,
            'store_category_group_name_en' => $nameEn,
            'store_category_group_name_ar' => $nameAr,
            'store_category_group_sort_order' => $order,
        ])->save();

        return $group;
    }

    private function makeCategory(StoreCategoryGroup $group, string $slug, string $nameEn, string $nameAr, bool $active = true, int $order = 1): StoreCategory
    {
        $category = new StoreCategory;
        $category->forceFill([
            'store_category_slug' => $slug,
            'store_category_variant_key' => $slug,
            'store_category_name_en' => $nameEn,
            'store_category_name_ar' => $nameAr,
            'store_category_is_active' => $active,
            'store_category_sort_order' => $order,
            'store_category_group_id' => $group->id,
        ])->save();

        return $category;
    }

    public function test_page_renders_groups_and_active_categories_from_the_database(): void
    {
        $group = $this->makeGroup('food-groceries', 'Food and Groceries', 'مواد غذائية');
        $this->makeCategory($group, 'supermarket', 'Supermarket', 'سوبرماركت');

        $this->get('/gazamarket/add-store')
            ->assertOk()
            ->assertSee('data-sub="Supermarket"', false)
            ->assertSee('data-name-ar="سوبرماركت"', false)
            ->assertSee('data-name-en="Supermarket"', false)
            ->assertSee('data-name-ar="مواد غذائية"', false)
            ->assertSee('data-name-en="Food and Groceries"', false)
            ->assertSee(config('store_category_icons.groups.food-groceries'), false);
    }

    public function test_inactive_categories_and_groups_without_active_categories_are_hidden(): void
    {
        $visible = $this->makeGroup('food-groceries', 'Food and Groceries', 'مواد غذائية', 1);
        $this->makeCategory($visible, 'supermarket', 'Supermarket', 'سوبرماركت', true);
        $this->makeCategory($visible, 'old-bakery', 'Old Bakery', 'مخبز قديم', false);

        $empty = $this->makeGroup('health-pharmacy', 'Health Only Inactive', 'صحة غير فعالة', 2);
        $this->makeCategory($empty, 'old-pharmacy', 'Old Pharmacy', 'صيدلية قديمة', false);

        $this->get('/gazamarket/add-store')
            ->assertOk()
            ->assertSee('data-sub="Supermarket"', false)
            ->assertDontSee('Old Bakery')
            ->assertDontSee('Old Pharmacy')
            ->assertDontSee('Health Only Inactive');
    }

    public function test_unknown_group_slug_uses_the_default_icon(): void
    {
        $group = $this->makeGroup('brand-new-group', 'Brand New', 'مجموعة جديدة');
        $this->makeCategory($group, 'gadgets', 'Gadgets', 'أدوات');

        $this->get('/gazamarket/add-store')
            ->assertOk()
            ->assertSee('<span>'.config('store_category_icons.default').'</span>', false);
    }

    public function test_page_has_no_hardcoded_store_categories_when_database_is_empty(): void
    {
        $this->get('/gazamarket/add-store')
            ->assertOk()
            ->assertDontSee('data-sub="General Grocery"', false)
            ->assertDontSee('data-sub="Pharmacy"', false);
    }

    public function test_new_category_appears_after_being_added(): void
    {
        $group = $this->makeGroup('food-groceries', 'Food and Groceries', 'مواد غذائية');
        $this->makeCategory($group, 'supermarket', 'Supermarket', 'سوبرماركت');

        $this->get('/gazamarket/add-store')->assertDontSee('data-sub="Bakery"', false);

        $this->makeCategory($group, 'bakery', 'Bakery', 'مخبز', true, 2);

        $this->get('/gazamarket/add-store')->assertSee('data-sub="Bakery"', false);
    }

    private function makeArea(string $slug = 'deir-al-balah'): Area
    {
        $region = Regions::create([
            'region_slug' => 'central-gaza',
            'region_name_en' => 'Central Gaza',
            'region_name_ar' => 'وسط غزة',
            'region_sort_order' => 1,
        ]);

        return Area::create([
            'area_slug' => $slug,
            'area_name_en' => 'Deir al-Balah',
            'area_name_ar' => 'دير البلح',
            'area_sort_order' => 1,
            'region_id' => $region->id,
        ]);
    }

    public function test_region_picker_options_come_from_the_database_with_the_area_slug(): void
    {
        $this->makeArea('deir-al-balah');

        $this->get('/gazamarket/add-store')
            ->assertOk()
            ->assertSee('data-val="deir-al-balah"', false)
            ->assertSee('data-name-ar="دير البلح"', false)
            ->assertSee('data-name-en="Deir al-Balah"', false)
            ->assertSee('data-name-ar="وسط غزة"', false)
            ->assertDontSee('data-val="Nuseirat"', false);
    }

    public function test_the_slug_rendered_in_the_picker_is_accepted_when_registering_a_place(): void
    {
        Storage::fake('public');
        $this->makeArea('deir-al-balah');

        $user = new User;
        $user->user_phone = '0591000001';
        $user->user_full_name = 'Owner';
        $user->save();

        $this->actingAs($user)->postJson('/api/places', [
            'type' => 'cafe',
            'name' => 'Cafe',
            'region' => 'deir-al-balah',
            'address' => 'Main street',
            'phone' => '0561000001',
            'whatsapp' => '970592000001',
            'image' => UploadedFile::fake()->image('shop.jpg'),
        ])->assertCreated();
    }
}