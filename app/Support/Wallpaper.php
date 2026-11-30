<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Support\Facades\File;

class Wallpaper
{
    private const EXTENSIONS = ['jpg', 'jpeg', 'png', 'webp', 'avif'];

    protected static ?array $memo = null;

    /**
     * List all available wallpaper files in public/images/bg sorted alphabetically.
     *
     * @return array<int, array{filename: string, url: string}>
     */
    public static function all(): array
    {
        if (static::$memo !== null && ! app()->runningUnitTests()) {
            return static::$memo;
        }

        $directory = public_path('images/bg');

        if (! File::isDirectory($directory)) {
            return [];
        }

        $files = collect(File::files($directory))
            ->filter(function (\SplFileInfo $file) {
                return in_array(strtolower($file->getExtension()), self::EXTENSIONS, true);
            })
            ->sortBy(fn (\SplFileInfo $file) => strtolower($file->getFilename()))
            ->values()
            ->map(function (\SplFileInfo $file) {
                $filename = $file->getFilename();

                return [
                    'filename' => $filename,
                    'url' => asset('images/bg/' . rawurlencode($filename)),
                ];
            })
            ->all();

        if (! app()->runningUnitTests()) {
            static::$memo = $files;
        }

        return $files;
    }

    public static function currentFilename(): ?string
    {
        $wallpapers = self::all();

        if (empty($wallpapers)) {
            return null;
        }

        $configured = Setting::getValue('background_image');

        if ($configured) {
            foreach ($wallpapers as $item) {
                if ($item['filename'] === $configured) {
                    return $item['filename'];
                }
            }
        }

        return $wallpapers[0]['filename'];
    }

    public static function currentUrl(): ?string
    {
        $filename = self::currentFilename();

        return $filename ? asset('images/bg/' . rawurlencode($filename)) : null;
    }
}
