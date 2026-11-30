<?php

namespace Database\Seeders;

use App\Enums\CreatorKind;
use App\Enums\MalKind;
use App\Enums\MediaType;
use App\Enums\PublicationStatus;
use App\Models\Creator;
use App\Models\Genre;
use App\Models\Title;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class CatalogExtraSeeder extends Seeder
{
    public function run(): void
    {
        $path = database_path('data/catalog_extra.json');
        if (! file_exists($path)) {
            return;
        }

        $rows = json_decode((string) file_get_contents($path), true);
        if (! is_array($rows) || empty($rows)) {
            return;
        }

        $adminId = User::query()->orderBy('id')->value('id');
        $existingSlugs = Title::withTrashed()->pluck('slug')->flip()->all();
        $genreCache = Genre::query()->pluck('id', 'slug')->all();
        $creatorCache = [];
        foreach (Creator::query()->get(['id', 'name', 'kind']) as $c) {
            $creatorCache[$c->kind->value . ':' . mb_strtolower($c->name)] = $c->id;
        }

        DB::transaction(function () use ($rows, $adminId, &$existingSlugs, &$genreCache, &$creatorCache) {
            foreach ($rows as $row) {
                $slug = $row['slug'] ?? (Str::slug($row['title'] ?? '') ?: 'title');
                if (isset($existingSlugs[$slug])) {
                    continue;
                }
                $existingSlugs[$slug] = true;

                $coverPath = $row['cover_path'] ?? null;
                if ($coverPath && ! Storage::disk('public')->exists($coverPath)) {
                    $coverPath = null;
                }

                $title = Title::query()->create([
                    'title' => $row['title'],
                    'slug' => $slug,
                    'alternative_title' => $row['alternative_title'] ?? null,
                    'media_type' => MediaType::from($row['media_type']),
                    'synopsis' => $row['synopsis'] ?? null,
                    'cover_path' => $coverPath,
                    'release_year' => $row['release_year'] ?? null,
                    'format' => $row['format'] ?? null,
                    'publication_status' => PublicationStatus::from($row['publication_status'] ?? 'completed'),
                    'episodes_total' => $row['episodes_total'] ?? null,
                    'chapters_total' => $row['chapters_total'] ?? null,
                    'volumes_total' => $row['volumes_total'] ?? null,
                    'mal_id' => $row['mal_id'] ?? null,
                    'mal_kind' => ! empty($row['mal_kind']) ? MalKind::from($row['mal_kind']) : null,
                    'created_by' => $adminId,
                ]);

                if (! empty($row['genres'])) {
                    $gIds = [];
                    foreach ($row['genres'] as $gData) {
                        $gSlug = $gData['slug'];
                        if (! isset($genreCache[$gSlug])) {
                            $g = Genre::query()->firstOrCreate(['slug' => $gSlug], ['name' => $gData['name']]);
                            $genreCache[$gSlug] = $g->id;
                        }
                        $gIds[] = $genreCache[$gSlug];
                    }
                    $title->genres()->sync($gIds);
                }

                if (! empty($row['creators'])) {
                    $cIds = [];
                    foreach ($row['creators'] as $cData) {
                        $kind = CreatorKind::from($cData['kind']);
                        $ckey = $kind->value . ':' . mb_strtolower($cData['name']);
                        if (! isset($creatorCache[$ckey])) {
                            $cSlug = $cData['slug'];
                            $counter = 2;
                            while (Creator::query()->where('slug', $cSlug)->exists()) {
                                $cSlug = $cData['slug'] . '-' . $counter++;
                            }
                            $c = Creator::query()->firstOrCreate(
                                ['name' => $cData['name'], 'kind' => $kind],
                                ['slug' => $cSlug]
                            );
                            $creatorCache[$ckey] = $c->id;
                        }
                        $cIds[] = $creatorCache[$ckey];
                    }
                    $title->creators()->sync(array_unique($cIds));
                }
            }
        });
    }
}
