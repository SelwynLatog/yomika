<?php

namespace Tests\Feature;

use App\Models\Title;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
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

    public function test_sync_mal_falls_back_to_anilist_when_jikan_is_unreachable(): void
    {
        Storage::fake('public');

        $title = Title::query()->create([
            'title' => 'Ping Pong the Animation',
            'slug' => 'ping-pong-the-animation',
            'media_type' => 'anime',
            'format' => 'TV',
            'publication_status' => 'completed',
            'episodes_total' => 11,
        ]);

        $fakePng = str_repeat('P', 1024);

        Http::fake([
            'https://api.jikan.moe/*' => function () {
                throw new ConnectionException('Connection timed out');
            },
            'https://graphql.anilist.co' => Http::response([
                'data' => [
                    'Page' => [
                        'media' => [[
                            'id' => 20607,
                            'idMal' => 22135,
                            'format' => 'TV',
                            'episodes' => 11,
                            'startDate' => ['year' => 2014],
                            'title' => ['romaji' => 'Ping Pong THE ANIMATION', 'english' => 'Ping Pong the Animation'],
                            'synonyms' => [],
                            'description' => 'Table tennis.<br><br>Pure passion.',
                            'genres' => ['Drama', 'Sports'],
                            'coverImage' => ['extraLarge' => 'https://cdn.example.test/pingpong.png'],
                            'studios' => ['nodes' => [['name' => 'Tatsunoko Production']]],
                            'staff' => ['edges' => []],
                        ]],
                    ],
                ],
            ], 200),
            'https://cdn.example.test/pingpong.png' => Http::response($fakePng, 200),
        ]);

        $this->artisan('yomika:sync-mal --slug=ping-pong-the-animation')
            ->expectsOutputToContain('Matched: Ping Pong THE ANIMATION (#22135) [OK]')
            ->assertSuccessful();

        $title->refresh();
        $this->assertSame(22135, $title->mal_id);
        $this->assertSame(2014, $title->release_year);
        $this->assertSame("Table tennis.\n\nPure passion.", $title->synopsis);
        $this->assertSame('covers/ping-pong-the-animation.png', $title->cover_path);
        Storage::disk('public')->assertExists('covers/ping-pong-the-animation.png');
        $this->assertTrue($title->creators()->where('name', 'Tatsunoko Production')->exists());
    }
}
