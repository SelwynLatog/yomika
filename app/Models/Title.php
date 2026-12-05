<?php

namespace App\Models;

use App\Enums\CreatorKind;
use App\Enums\MalKind;
use App\Enums\MediaType;
use App\Enums\PublicationStatus;
use App\Enums\RelationType;
use App\Models\Concerns\HasUniqueSlug;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Collection as SupportCollection;
use Illuminate\Support\Facades\Storage;

class Title extends Model
{
    use HasUniqueSlug, SoftDeletes;

    protected $fillable = [
        'title',
        'slug',
        'alternative_title',
        'media_type',
        'synopsis',
        'cover_path',
        'release_year',
        'format',
        'publication_status',
        'episodes_total',
        'chapters_total',
        'volumes_total',
        'mal_id',
        'mal_kind',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'media_type' => MediaType::class,
            'publication_status' => PublicationStatus::class,
            'mal_kind' => MalKind::class,
            'release_year' => 'integer',
            'episodes_total' => 'integer',
            'chapters_total' => 'integer',
            'volumes_total' => 'integer',
            'mal_id' => 'integer',
        ];
    }

    public function creatorUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function genres(): BelongsToMany
    {
        return $this->belongsToMany(Genre::class);
    }

    public function creators(): BelongsToMany
    {
        return $this->belongsToMany(Creator::class);
    }

    public function studios(): BelongsToMany
    {
        return $this->creators()->where('kind', CreatorKind::Studio->value);
    }

    public function authors(): BelongsToMany
    {
        return $this->creators()->where('kind', CreatorKind::Author->value);
    }

    public function artists(): BelongsToMany
    {
        return $this->creators()->where('kind', CreatorKind::Artist->value);
    }

    public function libraryEntries(): HasMany
    {
        return $this->hasMany(LibraryEntry::class);
    }

    public function journalEntries(): HasMany
    {
        return $this->hasMany(JournalEntry::class);
    }

    public function collections(): BelongsToMany
    {
        return $this->belongsToMany(Collection::class)
            ->withPivot(['position', 'added_at']);
    }

    public function physicalVolumes(): HasMany
    {
        return $this->hasMany(PhysicalVolume::class);
    }

    public function relationsFrom(): HasMany
    {
        return $this->hasMany(TitleRelation::class, 'title_id');
    }

    public function relationsTo(): HasMany
    {
        return $this->hasMany(TitleRelation::class, 'related_title_id');
    }

    public function reports(): MorphMany
    {
        return $this->morphMany(Report::class, 'reportable');
    }

    /**
     * Collect both direct and inverse title relations for display.
     *
     * @return SupportCollection<int, object{title: Title, relation_type: RelationType, label: string, relation_id: int, is_inverse: bool}>
     */
    public function allRelatedTitles(): SupportCollection
    {
        $forward = $this->relationsFrom->map(function (TitleRelation $rel) {
            if (! $rel->relatedTitle) {
                return null;
            }

            return (object) [
                'relation_id' => $rel->id,
                'title' => $rel->relatedTitle,
                'relation_type' => $rel->relation_type,
                'label' => $rel->relation_type->label(),
                'is_inverse' => false,
            ];
        })->filter();

        $inverse = $this->relationsTo->map(function (TitleRelation $rel) {
            if (! $rel->title) {
                return null;
            }

            $inverseType = $rel->relation_type->inverse();

            return (object) [
                'relation_id' => $rel->id,
                'title' => $rel->title,
                'relation_type' => $inverseType,
                'label' => $inverseType->label(),
                'is_inverse' => true,
            ];
        })->filter();

        return $forward
            ->concat($inverse)
            ->unique(fn (object $item) => $item->title->id.':'.$item->relation_type->value)
            ->values();
    }

    /**
     * Plain-text synopsis from an imported (Jikan / AniList) description: line breaks kept, markup,
     * entities and the "[Written by MAL Rewrite]" credit removed.
     */
    public static function synopsisFromImport(string $raw): ?string
    {
        $text = preg_replace('/<br\s*\/?>/i', "\n", $raw) ?? $raw;
        $text = strip_tags($text);
        $text = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        $text = preg_replace('/\s*\[Written by MAL Rewrite\]\s*$/i', '', $text) ?? $text;
        $text = preg_replace('/\n{3,}/', "\n\n", $text) ?? $text;

        $trimmed = trim($text);

        return $trimmed !== '' ? $trimmed : null;
    }

    protected function coverUrl(): Attribute
    {
        return Attribute::get(fn (): string => $this->cover_path && Storage::disk('public')->exists($this->cover_path)
            ? asset('storage/'.$this->cover_path)
            : $this->generatePlaceholderCover());
    }

    public function generatePlaceholderCover(): string
    {
        $words = preg_split('/[\s:;\-]+/', trim($this->title ?: 'Y')) ?: [];
        $initials = collect($words)
            ->filter()
            ->take(2)
            ->map(fn (string $w) => mb_strtoupper(mb_substr($w, 0, 1)))
            ->implode('') ?: 'YM';

        $hash = abs(crc32($this->slug ?: $this->title ?: 'yomika'));
        $h1 = $hash % 360;
        $h2 = ($h1 + 52) % 360;
        $h3 = ($h1 + 118) % 360;
        $shortTitle = mb_strimwidth($this->title ?: 'Untitled', 0, 26, '...');
        $badge = strtoupper($this->format ?: ($this->media_type?->value ?? 'TITLE'));

        $svg = sprintf(
            '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 300 450" width="300" height="450">'
            .'<defs>'
            .'<linearGradient id="bg" x1="0" y1="0" x2="1" y2="1">'
            .'<stop offset="0%%" stop-color="hsl(%d,68%%,42%%)"/>'
            .'<stop offset="55%%" stop-color="hsl(%d,72%%,32%%)"/>'
            .'<stop offset="100%%" stop-color="hsl(%d,75%%,22%%)"/>'
            .'</linearGradient>'
            .'<radialGradient id="glow" cx="0.25" cy="0.2" r="0.75">'
            .'<stop offset="0%%" stop-color="rgba(255,255,255,0.32)"/>'
            .'<stop offset="100%%" stop-color="rgba(255,255,255,0)"/>'
            .'</radialGradient>'
            .'</defs>'
            .'<rect width="300" height="450" fill="url(#bg)"/>'
            .'<rect width="300" height="450" fill="url(#glow)"/>'
            .'<circle cx="240" cy="84" r="76" fill="rgba(255,255,255,0.08)"/>'
            .'<rect x="24" y="24" width="110" height="28" rx="14" fill="rgba(255,255,255,0.2)"/>'
            .'<text x="79" y="42" text-anchor="middle" fill="#ffffff" font-family="system-ui,-apple-system,sans-serif" font-size="12" font-weight="700" letter-spacing="1.2">%s</text>'
            .'<text x="150" y="232" text-anchor="middle" fill="rgba(255,255,255,0.92)" font-family="system-ui,-apple-system,sans-serif" font-size="82" font-weight="800" letter-spacing="2">%s</text>'
            .'<rect x="20" y="370" width="260" height="56" rx="16" fill="rgba(0,0,0,0.25)"/>'
            .'<text x="150" y="403" text-anchor="middle" fill="#ffffff" font-family="system-ui,-apple-system,sans-serif" font-size="15" font-weight="600">%s</text>'
            .'</svg>',
            $h1,
            $h2,
            $h3,
            htmlspecialchars($badge, ENT_XML1 | ENT_QUOTES, 'UTF-8'),
            htmlspecialchars($initials, ENT_XML1 | ENT_QUOTES, 'UTF-8'),
            htmlspecialchars($shortTitle, ENT_XML1 | ENT_QUOTES, 'UTF-8')
        );

        return 'data:image/svg+xml;base64,'.base64_encode($svg);
    }
}
