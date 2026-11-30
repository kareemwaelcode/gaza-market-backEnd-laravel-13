<?php

namespace Tests\Feature;

use App\Jobs\SendOtpMessage;
use App\Models\Listing;
use App\Models\Place;
use App\Models\SavedListing;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\Concerns\BuildsMarketData;
use Tests\Concerns\BuildsProductPrices;
use Tests\TestCase;

class ProfilePageApiTest extends TestCase
{
    use BuildsMarketData, BuildsProductPrices {
        BuildsMarketData::makeUser insteadof BuildsProductPrices;
    }
    use RefreshDatabase;

    private const NEW_PHONE = '0561234567';

    // ---------------------------------------------------------------- me

    public function test_me_requires_a_session(): void
    {
        $this->getJson('/api/auth/me')->assertUnauthorized();
    }

    public function test_me_returns_real_join_date_area_and_points(): void
    {
        $lookups = $this->lookups();
        $user = $this->makeUser('سامي');
        $user->area_id = $lookups['area']->id;
        $user->user_points_total = 42;
        $user->save();

        $this->actingAs($user)->getJson('/api/auth/me')
            ->assertOk()
            ->assertJsonPath('data.points_total', 42)
            ->assertJsonPath('data.area.id', $lookups['area']->id)
            ->assertJsonPath('data.area.name_ar', 'الرمال')
            ->assertJsonPath('data.area.region_name_ar', 'غزة')
            ->assertJsonPath('data.created_at', $user->refresh()->user_created_at->toIso8601String());
    }

    public function test_me_area_is_null_when_no_area_is_chosen(): void
    {
        $this->actingAs($this->makeUser())->getJson('/api/auth/me')
            ->assertOk()
            ->assertJsonPath('data.area', null);
    }

    public function test_contributions_count_only_admin_accepted_items_of_the_user(): void
    {
        $lookups = $this->lookups();
        $me = $this->makeUser();
        $other = $this->makeUser();

        $product = $this->makeProduct($lookups, $me, 'active');
        $this->makeProduct($lookups, $me, 'pending');
        $this->makeProduct($lookups, $me, 'hidden');

        $this->makePrice($product, $lookups, $me, 'approved');
        $this->makePrice($product, $lookups, $me, 'approved');
        $this->makePrice($product, $lookups, $me, 'pending');
        $this->makePrice($product, $lookups, $me, 'rejected');
        $this->makePrice($product, $lookups, $me, 'flagged');

        $this->makeListing($me, Listing::STATUS_APPROVED);
        $this->makeListing($me, Listing::STATUS_SOLD);
        $this->makeListing($me, Listing::STATUS_PENDING);
        $this->makeListing($me, Listing::STATUS_REJECTED);

        $this->makePlace($me, Place::STATUS_APPROVED);

        // مساهمات مستخدم ثاني ما بتنعدّ
        $this->makeProduct($lookups, $other, 'active');
        $this->makeListing($other, Listing::STATUS_APPROVED);

        // 1 منتج + 2 سعر + 2 إعلان (approved وsold) + 1 مكان
        $this->actingAs($me)->getJson('/api/auth/me')
            ->assertOk()
            ->assertJsonPath('data.contributions', 6);

        $this->actingAs($other)->getJson('/api/auth/me')
            ->assertOk()
            ->assertJsonPath('data.contributions', 2);
    }

    public function test_pending_place_is_not_counted(): void
    {
        $me = $this->makeUser();
        $this->makePlace($me, Place::STATUS_PENDING);

        $this->actingAs($me)->getJson('/api/auth/me')->assertJsonPath('data.contributions', 0);
    }

    public function test_product_options_areas_carry_region_names_for_grouping(): void
    {
        $lookups = $this->lookups();

        $area = $this->getJson('/api/product-options')->assertOk()->json('data.areas.0');

        $this->assertSame($lookups['area']->id, $area['id']);
        $this->assertSame('غزة', $area['region_name_ar']);
        $this->assertSame('Gaza', $area['region_name_en']);
        $this->assertNotNull($area['region_id']);
    }

    // ---------------------------------------------------------------- update

    public function test_name_and_area_are_saved_on_the_server_and_returned(): void
    {
        $lookups = $this->lookups();
        $user = $this->makeUser();

        $this->actingAs($user)->patchJson('/api/auth/me', [
            'full_name' => 'اسم جديد',
            'area_id' => $lookups['area']->id,
        ])
            ->assertOk()
            ->assertJsonPath('data.full_name', 'اسم جديد')
            ->assertJsonPath('data.area.id', $lookups['area']->id)
            ->assertJsonPath('data.area.name_ar', 'الرمال');

        $user->refresh();
        $this->assertSame('اسم جديد', $user->user_full_name);
        $this->assertSame($lookups['area']->id, $user->area_id);
    }

    public function test_update_rejects_unknown_area_and_too_long_name(): void
    {
        $user = $this->makeUser();

        $this->actingAs($user)->patchJson('/api/auth/me', ['area_id' => 999999])->assertStatus(422);
        $this->actingAs($user)->patchJson('/api/auth/me', ['full_name' => str_repeat('ا', 46)])->assertStatus(422);
    }

    public function test_update_cannot_change_phone_or_points(): void
    {
        $user = $this->makeUser();
        $phone = $user->user_phone;

        $this->actingAs($user)->patchJson('/api/auth/me', [
            'full_name' => 'تعديل',
            'phone' => self::NEW_PHONE,
            'user_phone' => self::NEW_PHONE,
            'user_points_total' => 9999,
        ])->assertOk();

        $user->refresh();
        $this->assertSame($phone, $user->user_phone);
        $this->assertSame(0, $user->user_points_total);
    }

    // ---------------------------------------------------------------- change phone (OTP)

    public function test_phone_change_endpoints_require_a_session(): void
    {
        $this->postJson('/api/auth/me/phone/otp', ['phone' => self::NEW_PHONE])->assertUnauthorized();
        $this->postJson('/api/auth/me/phone', ['phone' => self::NEW_PHONE, 'code' => '123456'])->assertUnauthorized();
    }

    public function test_code_is_sent_to_the_new_phone_and_phone_changes_only_after_verification(): void
    {
        config(['otp.fixed_code' => '123456', 'otp.resend_cooldown' => 0]);
        Queue::fake();
        $user = $this->makeUser();
        $old = $user->user_phone;

        $this->actingAs($user)->postJson('/api/auth/me/phone/otp', ['phone' => self::NEW_PHONE])
            ->assertStatus(202);

        Queue::assertPushed(SendOtpMessage::class, fn (SendOtpMessage $job) => $job->phone === self::NEW_PHONE);
        $this->assertSame($old, $user->refresh()->user_phone);

        $this->actingAs($user)->postJson('/api/auth/me/phone', ['phone' => self::NEW_PHONE, 'code' => '123456'])
            ->assertOk()
            ->assertJsonPath('data.phone', self::NEW_PHONE);

        $user->refresh();
        $this->assertSame(self::NEW_PHONE, $user->user_phone);
        $this->assertNotNull($user->user_phone_verified_at);
    }

    public function test_972_format_is_normalized_to_the_local_identity(): void
    {
        config(['otp.fixed_code' => '123456', 'otp.resend_cooldown' => 0]);
        Queue::fake();
        $user = $this->makeUser();

        $this->actingAs($user)->postJson('/api/auth/me/phone/otp', ['phone' => '+972561234567'])->assertStatus(202);
        $this->actingAs($user)->postJson('/api/auth/me/phone', ['phone' => '972561234567', 'code' => '123456'])
            ->assertOk();

        $this->assertSame(self::NEW_PHONE, $user->refresh()->user_phone);
    }

    public function test_wrong_code_does_not_change_the_phone(): void
    {
        config(['otp.fixed_code' => '123456', 'otp.resend_cooldown' => 0]);
        Queue::fake();
        $user = $this->makeUser();
        $old = $user->user_phone;

        $this->actingAs($user)->postJson('/api/auth/me/phone/otp', ['phone' => self::NEW_PHONE])->assertStatus(202);
        $this->actingAs($user)->postJson('/api/auth/me/phone', ['phone' => self::NEW_PHONE, 'code' => '000000'])
            ->assertStatus(422)
            ->assertJsonPath('code', 'INVALID_CODE');

        $this->assertSame($old, $user->refresh()->user_phone);
    }

    public function test_verify_without_requesting_a_code_fails(): void
    {
        $user = $this->makeUser();

        $this->actingAs($user)->postJson('/api/auth/me/phone', ['phone' => self::NEW_PHONE, 'code' => '123456'])
            ->assertStatus(422)
            ->assertJsonPath('code', 'INVALID_CODE');
    }

    public function test_a_code_requested_by_another_user_cannot_be_used(): void
    {
        config(['otp.fixed_code' => '123456', 'otp.resend_cooldown' => 0]);
        Queue::fake();
        $owner = $this->makeUser();
        $thief = $this->makeUser();

        $this->actingAs($owner)->postJson('/api/auth/me/phone/otp', ['phone' => self::NEW_PHONE])->assertStatus(202);

        $this->actingAs($thief)->postJson('/api/auth/me/phone', ['phone' => self::NEW_PHONE, 'code' => '123456'])
            ->assertStatus(422)
            ->assertJsonPath('code', 'INVALID_CODE');

        $this->assertNotSame(self::NEW_PHONE, $thief->refresh()->user_phone);
    }

    public function test_same_phone_taken_phone_and_deleted_accounts_phone_are_rejected(): void
    {
        Queue::fake();
        $user = $this->makeUser();
        $taken = $this->makeUser();
        $gone = $this->makeUser();
        $gone->delete();

        $this->actingAs($user)->postJson('/api/auth/me/phone/otp', ['phone' => $user->user_phone])
            ->assertStatus(422)->assertJsonPath('code', 'SAME_PHONE');
        $this->actingAs($user)->postJson('/api/auth/me/phone/otp', ['phone' => $taken->user_phone])
            ->assertStatus(409)->assertJsonPath('code', 'PHONE_TAKEN');
        $this->actingAs($user)->postJson('/api/auth/me/phone/otp', ['phone' => $gone->user_phone])
            ->assertStatus(409)->assertJsonPath('code', 'PHONE_TAKEN');

        Queue::assertNothingPushed();
    }

    public function test_phone_taken_between_request_and_verify_is_rejected(): void
    {
        config(['otp.fixed_code' => '123456', 'otp.resend_cooldown' => 0]);
        Queue::fake();
        $user = $this->makeUser();
        $old = $user->user_phone;

        $this->actingAs($user)->postJson('/api/auth/me/phone/otp', ['phone' => self::NEW_PHONE])->assertStatus(202);

        $racer = $this->makeUser();
        $racer->user_phone = self::NEW_PHONE;
        $racer->save();

        $this->actingAs($user)->postJson('/api/auth/me/phone', ['phone' => self::NEW_PHONE, 'code' => '123456'])
            ->assertStatus(409)->assertJsonPath('code', 'PHONE_TAKEN');

        $this->assertSame($old, $user->refresh()->user_phone);
    }

    public function test_invalid_phone_format_is_rejected(): void
    {
        $this->actingAs($this->makeUser())->postJson('/api/auth/me/phone/otp', ['phone' => '12345'])
            ->assertStatus(422)->assertJsonPath('code', 'VALIDATION');
    }

    // ---------------------------------------------------------------- delete account

    public function test_delete_requires_a_session(): void
    {
        $this->deleteJson('/api/auth/me')->assertUnauthorized();
    }

    public function test_delete_removes_only_the_account_and_keeps_contributions(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('avatars/x.webp', 'img');

        $lookups = $this->lookups();
        $me = $this->makeUser('سامي');
        $other = $this->makeUser('ثاني');
        $me->user_avatar = 'avatars/x.webp';
        $me->area_id = $lookups['area']->id;
        $me->user_password = 'secret-pass';
        $me->save();
        $oldPhone = $me->user_phone;

        $product = $this->makeProduct($lookups, $me, 'active');
        $price = $this->makePrice($product, $lookups, $me, 'approved');
        $listing = $this->makeListing($me, Listing::STATUS_APPROVED);
        $place = $this->makePlace($me, Place::STATUS_APPROVED);

        $theirListing = $this->makeListing($other, Listing::STATUS_APPROVED);
        $this->makeVote($price, $other, 'confirm');
        SavedListing::create(['user_id' => $me->id, 'listing_id' => $theirListing->id]);
        SavedListing::create(['user_id' => $other->id, 'listing_id' => $listing->id]);

        $this->actingAs($me)->deleteJson('/api/auth/me')->assertNoContent();

        // الحساب: مقفول ومحذوف الهوية
        $gone = User::withTrashed()->findOrFail($me->id);
        $this->assertNotNull($gone->user_deleted_at);
        $this->assertSame('deleted', $gone->user_status);
        $this->assertNotSame('سامي', $gone->user_full_name);
        $this->assertNotSame($oldPhone, $gone->user_phone);
        $this->assertNull($gone->user_avatar);
        $this->assertNull($gone->user_password);
        $this->assertNull($gone->area_id);
        Storage::disk('public')->assertMissing('avatars/x.webp');
        $this->assertSame(0, SavedListing::where('user_id', $me->id)->count());

        // المساهمات بتضل
        $this->assertSame('approved', $price->fresh()->product_price_status);
        $this->assertSame('active', $product->fresh()->product_status);
        $this->assertSame('approved', $listing->fresh()->listing_status);
        $this->assertSame('approved', $place->fresh()->place_status);
        $this->assertSame($me->id, $listing->fresh()->user_id);

        // مستخدم ثاني ما انمسّ شي منه
        $this->assertNull(User::find($other->id)->user_deleted_at);
        $this->assertSame(1, SavedListing::where('user_id', $other->id)->count());
        $this->assertSame(1, DB::table('price_votes')->where('user_id', $other->id)->count());

        // الرقم القديم صار حر
        $this->assertFalse(User::withTrashed()->where('user_phone', $oldPhone)->exists());
    }

    public function test_session_ends_after_delete_and_old_phone_can_register_again(): void
    {
        Queue::fake();
        $me = $this->makeUser();
        $phone = $me->user_phone;

        $this->actingAs($me)->deleteJson('/api/auth/me')->assertNoContent();

        $this->assertGuest('web');
        $this->getJson('/api/auth/me')->assertUnauthorized();

        $this->postJson('/api/auth/otp/request', [
            'purpose' => 'register',
            'phone' => $phone,
            'full_name' => 'مستخدم جديد',
        ])->assertStatus(202);
    }

    public function test_deleted_account_cannot_log_in_with_its_old_phone(): void
    {
        Queue::fake();
        $me = $this->makeUser();
        $phone = $me->user_phone;

        $this->actingAs($me)->deleteJson('/api/auth/me')->assertNoContent();

        $this->postJson('/api/auth/otp/request', ['purpose' => 'login', 'phone' => $phone])->assertStatus(202);
        Queue::assertNothingPushed();
    }

    // ---------------------------------------------------------------- page markup

    public function test_profile_page_has_its_modals_once_and_no_duplicated_ids(): void
    {
        $html = $this->get('/gazamarket/profile')->assertOk()->getContent();

        foreach (['editModal', 'confirmModal', 'regionDropdown', 'phoneCodeGroup', 'modalPhoneCode', 'additionModal', 'authOverlay'] as $id) {
            $this->assertSame(1, substr_count($html, 'id="'.$id.'"'), "id {$id} must appear exactly once");
        }

        // المناطق بتيجي من السيرفر، مش مكتوبة يدوياً
        $this->assertStringNotContainsString('data-value="DeirBalah"', $html);
    }
}