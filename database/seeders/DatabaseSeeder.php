<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $isLocalOrTesting = app()->environment(['local', 'testing']);

        $adminEmail = config('inventory_permissions.admin_seed.email');
        $adminPassword = config('inventory_permissions.admin_seed.password');
        $adminName = config('inventory_permissions.admin_seed.name');

        $adminEmail = is_string($adminEmail) && $adminEmail !== ''
            ? $adminEmail
            : ($isLocalOrTesting ? 'test@example.com' : null);

        $adminPassword = is_string($adminPassword) && $adminPassword !== ''
            ? $adminPassword
            : ($isLocalOrTesting ? 'password' : null);

        $adminName = is_string($adminName) && $adminName !== ''
            ? $adminName
            : 'Admin User';

        if (! $adminEmail || ! $adminPassword) {
            throw new RuntimeException(
                'ADMIN_EMAIL and ADMIN_PASSWORD must be set when seeding outside local/testing environments.'
            );
        }

        User::updateOrCreate(
            [
                'email' => $adminEmail,
            ],
            [
                'name' => $adminName,
                'password' => Hash::make($adminPassword),
                'role' => 'admin',
                'is_active' => true,
            ]
        );

        /*
        |--------------------------------------------------------------------------
        | Legacy Source Data
        |--------------------------------------------------------------------------
        */

        $this->call([
            BrandSeeder::class,
            CategorySeeder::class,

            // Bed Janssen
            BedJanssenKingCottonSeeder::class,
            BedJanssenFullMattressSeeder::class,
            BedJanssenPillowsSeeder::class,
            BedJanssenMiltonBlanketsToppersSeeder::class,

            // Englander
            EnglanderMattressSeeder::class,
            EnglanderAccessoriesSeeder::class,

            // Janssen Prestige
            JanssenPrestigeSeeder::class,

            // Air Bed
            AirBedMattressSeeder::class,
        ]);

        /*
        |--------------------------------------------------------------------------
        | New Inventory Catalog
        |--------------------------------------------------------------------------
        |
        | Converts:
        |
        | ProductLine
        | ProductLinePrice
        |
        | into:
        |
        | Product
        | ProductVariant
        | ProductSku
        | PriceListSkuPrice
        |
        */

        $this->call([
            CatalogSeeder::class,
        ]);
    }
}
