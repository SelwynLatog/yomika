<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([SettingSeeder::class, GenreSeeder::class]);

        if (! app()->environment(['local', 'testing'])) {
            return;
        }

        $this->call([UserSeeder::class, LibrarySeeder::class]);

        if (app()->runningUnitTests()) {
            return;
        }

        if (file_exists(database_path('data/catalog_extra.json'))) {
            $this->call(CatalogExtraSeeder::class);
        }

        $this->call(CommunitySeeder::class);
    }
}
