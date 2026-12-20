<?php
declare(strict_types=1);
use StockGuard\Config\Settings;
use StockGuard\Services\Container;
if (PHP_SAPI !== 'cli') { http_response_code(404); exit; }
if (getenv('STOCKGUARD_ALLOW_DEMO') !== '1') {
    fwrite(STDERR, "Development only. Set STOCKGUARD_ALLOW_DEMO=1 for a disposable local database.\n");
    exit(1);
}
require dirname(__DIR__) . '/backend/vendor/autoload.php';
$users = (new Container(Settings::load()))->resources()['users'];
if (count($users->all()) !== 0) {
    fwrite(STDERR, "Refusing to add public demo credentials to a database with existing users.\n");
    exit(1);
}
foreach (['admin' => 'LocalAdmin!2026', 'staff' => 'LocalStaff!2026'] as $role => $password) {
    $users->create(['name' => ucfirst($role) . ' Demo', 'email' => $role . '@stockguard.test', 'password' => $password, 'role' => $role]);
}
echo "Created two local demo users.\n";
