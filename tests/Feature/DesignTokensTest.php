<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\File;
use Tests\TestCase;

/**
 * Guards the theme contract: views use theme tokens so the dark-text mode and the
 * minimum type size hold everywhere, instead of literals that only work on one theme.
 */
class DesignTokensTest extends TestCase
{
    /**
     * @return array<string, string>
     */
    private function views(): array
    {
        return collect(File::allFiles(resource_path('views')))
            ->reject(fn ($file) => str_starts_with($file->getRelativePathname(), 'vendor'))
            ->mapWithKeys(fn ($file) => [$file->getRelativePathname() => $file->getContents()])
            ->all();
    }

    public function test_views_use_the_accent_token_instead_of_its_hex_value(): void
    {
        foreach ($this->views() as $path => $contents) {
            $this->assertStringNotContainsStringIgnoringCase('#22e564', $contents, $path);
        }
    }

    public function test_no_text_is_set_below_twelve_pixels(): void
    {
        foreach ($this->views() as $path => $contents) {
            $this->assertDoesNotMatchRegularExpression('/text-\[(9|10|11)px\]/', $contents, $path);
        }
    }

    public function test_charts_take_their_colours_from_the_theme(): void
    {
        foreach (['stats/index.blade.php', 'stats/yearbook.blade.php'] as $path) {
            $contents = File::get(resource_path("views/{$path}"));
            $this->assertStringNotContainsString("'#ffffff'", $contents, $path);
            $this->assertStringNotContainsString('rgba(255,255,255', str_replace(' ', '', $contents), $path);
        }
    }

    public function test_backlog_priority_does_not_borrow_status_colours(): void
    {
        $contents = File::get(resource_path('views/backlog/index.blade.php'));

        $this->assertStringContainsString('$entry->priority->colorClass()', $contents);
    }

    public function test_headings_do_not_ask_for_weights_the_display_font_does_not_ship(): void
    {
        foreach ($this->views() as $path => $contents) {
            $this->assertDoesNotMatchRegularExpression('/<h1[^>]*font-(extrabold|black)/', $contents, $path);
        }
    }
}
