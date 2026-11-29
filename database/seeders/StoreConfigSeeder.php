<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Shopper\Core\Models\Currency;
use Shopper\Core\Models\Inventory;
use Shopper\Core\Models\Setting;

class StoreConfigSeeder extends Seeder
{
    public function run(): void
    {
        $this->command->warn(PHP_EOL.'Creating admin user...');

        /** @var User $admin */
        $admin = User::factory()->create([
            'first_name' => 'Shopper',
            'last_name' => 'Admin',
            'email' => env('SHOPPER_ADMIN_EMAIL', 'admin@example.com'),
            'password' => Hash::make(env('SHOPPER_ADMIN_PASSWORD', 'ChangeMe-Immediately-2026!')),
        ]);

        /** @var string $role */
        $role = config('shopper.admin.roles.admin');
        $admin->assignRole($role);

        $this->command->info('Admin user created.');

        $this->command->warn(PHP_EOL.'Configuring store settings...');

        $bdt = Currency::query()->where('code', 'BDT')->first();
        if (! $bdt) {
            throw new \RuntimeException('BDT currency is not available in the Shopper currency records.');
        }

        $settings = [
            'name' => env('SHOPPER_STORE_NAME', 'My Store'),
            'email' => env('SHOPPER_STORE_EMAIL', 'store@example.com'),
            'about' => null,
            'phone_number' => null,
            'street_address' => fake()->streetAddress(),
            'postal_code' => fake()->postcode(),
            'state' => 'Littoral',
            'city' => fake()->city(),
            'country_id' => 47,
            'default_currency_id' => $bdt->id,
            'currencies' => [$bdt->id],
            'facebook_link' => null,
            'instagram_link' => '',
            'twitter_link' => 'https://twitter.com/laravelshopper',
        ];

        foreach ($settings as $key => $value) {
            Setting::query()->updateOrCreate(['key' => $key], [
                'value' => $value,
                'locked' => true,
                'display_name' => Setting::lockedAttributesDisplayName($key),
            ]);
        }

        Inventory::query()->create([
            'name' => 'ShopStation',
            'code' => 'shopstation',
            'email' => 'contact@shopstation.com',
            'street_address' => fake()->streetAddress(),
            'postal_code' => fake()->postcode(),
            'city' => fake()->city(),
            'state' => 'Littoral',
            'is_default' => true,
            'country_id' => 47,
        ]);

        $this->command->info('Store settings configured.');
    }
}
