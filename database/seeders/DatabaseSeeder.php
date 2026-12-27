<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            SuperadminSeeder::class,
            CategorySeeder::class,
            SystemSettingSeeder::class,
        ]);

        if (app()->isLocal()) {
            $this->call(DemoDataSeeder::class);
        }
    }
}
