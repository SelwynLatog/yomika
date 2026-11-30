<?php

namespace Database\Seeders;

use App\Models\Genre;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class GenreSeeder extends Seeder
{
    public function run(): void
    {
        $names = [
            'Action',
            'Adventure',
            'Avant Garde',
            'Award Winning',
            'Comedy',
            'Drama',
            'Fantasy',
            'Gourmet',
            'Horror',
            'Mystery',
            'Romance',
            'Sci-Fi',
            'Slice of Life',
            'Sports',
            'Supernatural',
            'Suspense',
            'Psychological',
            'Seinen',
            'Shounen',
            'Shoujo',
            'Josei',
            'Music',
            'School',
            'Historical',
            'Mecha',
            'Iyashikei',
        ];

        foreach ($names as $name) {
            Genre::query()->firstOrCreate(
                ['slug' => Str::slug($name)],
                ['name' => $name]
            );
        }
    }
}
