<?php

use App\Http\Controllers\Dashboard\OwnerPageController;
use Illuminate\Support\Facades\Route;

/*
| صفحات لوحة صاحب المحل تحت /places. تسمية المسارات: places.page.{feature}.
| الدخول (OTP) يتم عبر api، والصفحة تعرض فقط. الحماية: جلسة + مستخدم نشط + store_owner
| + owner.feature:{key} (يُرجع 404 لو النشاط لا يدعم الصفحة).
*/
Route::prefix('places')->name('places.')->group(function () {
    Route::get('login', [OwnerPageController::class, 'login'])->name('login');

    Route::middleware(['auth', 'active.user', 'store.owner'])->group(function () {
        // أجزاء الواجهة (sidebar/topbar/بانلات التعديل) يحمّلها JS باسم الملف مثل sidebar.html.
        Route::get('partials/{name}.html', [OwnerPageController::class, 'partial'])
            ->where('name', '[a-z-]+')
            ->name('partials');

        foreach (array_keys(OwnerPageController::PAGES) as $feature) {
            Route::get($feature, [OwnerPageController::class, 'show'])
                ->defaults('feature', $feature)
                ->middleware("owner.feature:{$feature}")
                ->name("page.{$feature}");
        }
    });
});