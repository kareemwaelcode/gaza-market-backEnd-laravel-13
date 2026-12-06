<?php

namespace App\Http\Controllers\Dashboard;

use App\Http\Controllers\Controller;
use App\Support\OwnerCapabilities;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class OwnerPageController extends Controller
{
    /**
     * مفتاح الميزة (OwnerCapabilities) => اسم الـ view.
     * صفحة prices.blade.php هي صفحة "المنتجات والأسعار" للمتاجر، لذلك مفتاحها products.
     * أما item-categories وclinic-hours وdiscounts وamenities وnotifications وأسعار workspace
     * فبانلات داخل صفحات أخرى بلا صفحة مستقلة.
     *
     * @var array<string, string>
     */
    public const PAGES = [
        'dashboard' => 'user-dashboard.dashboard',
        'profile' => 'user-dashboard.dashboard-profile',
        'packages' => 'user-dashboard.packages',
        'settings' => 'user-dashboard.settings',
        'menu' => 'user-dashboard.dashboard-menu',
        'products' => 'user-dashboard.prices',
        'services' => 'user-dashboard.services',
        'tables' => 'user-dashboard.tables',
        'reservations' => 'user-dashboard.reservations',
        'appointments' => 'user-dashboard.appointments',
        'subscribers' => 'user-dashboard.subscribers',
        'subscription-requests' => 'user-dashboard.subscription-requests',
        'ads' => 'user-dashboard.ads',
    ];

    /**
     * أجزاء الواجهة التي يحمّلها JS عبر fetch (الاسم بدون .html). قائمة بيضاء ثابتة؛
     * الأجزاء لا تحوي بيانات مستخدم (القائمة الجانبية يبنيها JS من القدرات).
     *
     * @var list<string>
     */
    public const PARTIALS = [
        'topnav', 'sidebar', 'topbar', 'mobile-nav',
        'ad-edit-panel', 'apt-hours-edit-panel', 'menu-category-panel', 'menu-item-edit-panel',
        'prices-hours-edit-panel', 'product-category-panel', 'product-item-edit-panel',
        'profile-edit-panel', 'service-category-panel', 'service-item-edit-panel',
        'services-edit-panel', 'subscriber-add-panel', 'table-edit-panel',
    ];

    public function login(): View
    {
        return view('user-dashboard.login');
    }

    public function show(Request $request): View
    {
        // قيمة الميزة تأتي من تعريف المسار (defaults) وليس من مدخل المستخدم.
        // القدرات تُطبع على <body> ليبني JS القوائم ويحرس الصفحات من نفس المصدر.
        return view(self::PAGES[$request->route('feature')], [
            'capabilities' => OwnerCapabilities::for($request->user()->place),
        ]);
    }

    public function partial(string $name): View
    {
        abort_unless(in_array($name, self::PARTIALS, true), 404);

        return view('user-dashboard.'.$name);
    }
}