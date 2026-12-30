#!/bin/sh
set -e

mkdir -p storage/framework/cache/data storage/framework/sessions storage/framework/views storage/logs bootstrap/cache public/uploads
chmod -R 775 storage bootstrap/cache public/uploads || true

# Clear stale caches before booting with Railway env vars
php artisan config:clear || true
php artisan route:clear || true
php artisan view:clear || true

# Run database migrations safely on deploy
php artisan migrate --force

# Idempotent first-boot setup (only runs RbacSeeder + creates 1 branch & 1 Super Admin if DB has no users)
php artisan db:seed --class=RbacSeeder --force || true
php -r '
require "vendor/autoload.php";
$app = require "bootstrap/app.php";
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

if (\App\Models\Branch::count() === 0) {
    \App\Models\Branch::create([
        "name" => "Main Branch",
        "code" => "MAIN-01",
        "address" => "42 Galle Road, Colombo 03",
        "phone" => "+94 11 234 5678",
        "is_active" => true,
    ]);
}

$branch = \App\Models\Branch::orderBy("id")->first();
if (\App\Models\User::count() === 0 && $branch) {
    $role = \App\Models\Role::where("slug", "super_admin")->first();
    $admin = \App\Models\User::create([
        "name" => "Super Administrator",
        "email" => env("ADMIN_EMAIL", "admin@restaurant365.lk"),
        "password" => \Illuminate\Support\Facades\Hash::make(env("ADMIN_PASSWORD", "ChangeMe@123")),
        "role_id" => $role?->id,
        "default_branch_id" => $branch->id,
        "is_active" => true,
    ]);
    \Illuminate\Support\Facades\DB::table("branch_user")->insertOrIgnore([
        "branch_id" => $branch->id,
        "user_id" => $admin->id,
        "is_primary" => 1,
    ]);
}

if (\App\Models\MeasurementUnit::count() === 0) {
    foreach ([
        ["name" => "Kilogram", "symbol" => "kg", "unit_type" => "weight", "is_base" => true],
        ["name" => "Gram", "symbol" => "g", "unit_type" => "weight", "is_base" => false],
        ["name" => "Litre", "symbol" => "L", "unit_type" => "volume", "is_base" => true],
        ["name" => "Millilitre", "symbol" => "ml", "unit_type" => "volume", "is_base" => false],
        ["name" => "Piece", "symbol" => "pcs", "unit_type" => "count", "is_base" => true],
    ] as $u) {
        \App\Models\MeasurementUnit::firstOrCreate(["symbol" => $u["symbol"]], $u);
    }
}
'

# Link public storage & optimize caches
php artisan storage:link || true
php artisan config:cache
php artisan route:cache
php artisan view:cache

echo "Starting Restaurant365 on 0.0.0.0:${PORT:-8080}..."
exec php artisan serve --host=0.0.0.0 --port="${PORT:-8080}"
