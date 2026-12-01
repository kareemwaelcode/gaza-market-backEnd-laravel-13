<?php
require __DIR__ . '/vendor/autoload.php';
$app = require __DIR__ . '/bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$u = App\Models\User::withTrashed()->where('user_phone', '0597379047')->first();

if ($u === null) {
    echo "user: NOT FOUND" . PHP_EOL;
} else {
    echo "user: found, trashed=" . var_export($u->trashed(), true)
        . ", status=" . $u->user_status
        . ", role=" . $u->user_role
        . ", owner_dashboard=" . var_export($u->canUseOwnerDashboard(), true) . PHP_EOL;
}

echo "jobs pending: " . DB::table('jobs')->count() . PHP_EOL;
echo "failed jobs: " . DB::table('failed_jobs')->count() . PHP_EOL;
