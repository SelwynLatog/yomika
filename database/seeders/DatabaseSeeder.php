<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            SettingSeeder::class,
            UserSeeder::class,
            GenreSeeder::class,
            LibrarySeeder::class,
        ]);

        if (! app()->runningUnitTests() && file_exists(database_path('data/catalog_extra.json'))) {
            $this->call(CatalogExtraSeeder::class);
        }
    }
}
