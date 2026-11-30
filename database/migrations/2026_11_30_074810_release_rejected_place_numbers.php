<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * المكان المرفوض ما يحجز أرقامه: الـ unique ينتقل من place_phone / place_whatsapp
 * إلى عمودين محسوبين بيصيروا NULL لما الحالة rejected (والـ unique بيسمح بأكتر من NULL).
 *
 * البيانات الحالية ما بتتغير. الـ unique القديم كان بيمنع التكرار أصلاً، فالجديد ما بيفشل عليها.
 * الأعمدة المحسوبة virtual (ما بتاخد مساحة) ومنقدر نعمل عليها index في MySQL 5.7+ / MariaDB 10.2+ / SQLite.
 */
return new class extends Migration
{
    public function up(): void
    {
        // الأول نضيف الحماية الجديدة، وبعدين نشيل القديمة، عشان ما يصير وقت بدون قيد.
        Schema::table('places', function (Blueprint $table) {
            $table->string('place_phone_active', 10)->nullable()
                ->virtualAs("CASE WHEN place_status = 'rejected' THEN NULL ELSE place_phone END")
                ->after('place_phone');
            $table->string('place_whatsapp_active', 15)->nullable()
                ->virtualAs("CASE WHEN place_status = 'rejected' THEN NULL ELSE place_whatsapp END")
                ->after('place_whatsapp');
        });

        Schema::table('places', function (Blueprint $table) {
            $table->unique('place_phone_active', 'places_phone_active_unique');
            $table->unique('place_whatsapp_active', 'places_whatsapp_active_unique');
        });

        Schema::table('places', function (Blueprint $table) {
            $table->dropUnique('places_place_phone_unique');
            $table->dropUnique('places_place_whatsapp_unique');
        });
    }

    /**
     * ملاحظة: بيفشل لو صار تكرار بين أماكن (مثلاً مرفوض ومعتمد بنفس الرقم) بعد تطبيق هاي الـ migration.
     * افحص التكرار قبل التراجع.
     */
    public function down(): void
    {
        Schema::table('places', function (Blueprint $table) {
            $table->unique('place_phone', 'places_place_phone_unique');
            $table->unique('place_whatsapp', 'places_place_whatsapp_unique');
        });

        Schema::table('places', function (Blueprint $table) {
            $table->dropUnique('places_phone_active_unique');
            $table->dropUnique('places_whatsapp_active_unique');
        });

        Schema::table('places', function (Blueprint $table) {
            $table->dropColumn(['place_phone_active', 'place_whatsapp_active']);
        });
    }
};