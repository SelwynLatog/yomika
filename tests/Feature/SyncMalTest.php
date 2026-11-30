<?php

namespace Tests\Feature;

use App\Models\Title;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SyncMalTest extends TestCase
{
    use RefreshDatabase;

    public function test_sync_mal_populates_only_null_fields_strips_rewrite_and_downloads_cover(): void
    {
        Storage::fake('public');

        $title = Title::query()->create([
            'title' => 'Mushishi',
            'slug' => 'mushishi',
            'media_type' => 'anime',
            'format' => 'TV',
            'publication_status' => 'completed',
            'episodes_total' => 26,
        ]);

        $fakeJpg = str_repeat('J', 1024);

        Http::fake([
            'https://api.jikan.moe/v4/anime*' => Http::response([
                'data' => [[
                    'mal_id' => 457,
                    'title' => 'Mushishi',
                    'title_english' => 'Mushi-Shi',
                    'episodes' => 26,
                    'year' => 2005,
                    'synopsis' => "Mysterious creatures walk the forest.\n\n[Written by MAL Rewrite]",
                    'images' => ['jpg' => ['large_image_url' => 'https://cdn.example.test/mushishi.jpg']],
                    'genres' => [['name' => 'Adventure'], ['name' => 'Mystery']],
                    'themes' => [['name' => 'Iyashikei']],
                    'demographics' => [['name' => 'Seinen']],
                    'studios' => [['name' => 'Artland']],
                ]],
            ], 200),
            'https://cdn.example.test/mushishi.jpg' => Http::response($fakeJpg, 200),
        ]);

        $this->artisan('yomika:sync-mal --slug=mushishi')
            ->expectsOutputToContain('[1/1] Mushishi -> Matched: Mushishi (#457) [OK]')
            ->assertSuccessful();

        $title->refresh();
        $this->assertSame(457, $title->mal_id);
        $this->assertSame(2005, $title->release_year);
        $this->assertSame('Mysterious creatures walk the forest.', $title->synopsis);
        $this->assertSame('covers/mushishi.jpg', $title->cover_path);
        Storage::disk('public')->assertExists('covers/mushishi.jpg');
        $this->assertTrue($title->genres()->where('name', 'Iyashikei')->exists());
        $this->assertTrue($title->creators()->where('name', 'Artland')->exists());
    }
}
