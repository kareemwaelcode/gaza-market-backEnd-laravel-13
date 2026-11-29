<?php

return [

    // حدود "اليوم" للحد اليومي للنقاط: بتوقيت غزة، بدون تغيير config('app.timezone') (UTC).
    'timezone' => env('POINTS_TIMEZONE', 'Asia/Gaza'),

    // المتصدرين: عدد الصفوف، وعدد الأيام، وعمر الكاش بالثواني (0 = بدون كاش)
    'leaderboard_limit' => 5,
    'leaderboard_days' => 7,
    'cache_ttl' => (int) env('POINTS_CACHE_TTL', 60),

];