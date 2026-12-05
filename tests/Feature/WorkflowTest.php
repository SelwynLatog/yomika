<?php

namespace Tests\Feature;

use App\Enums\LoanStatus;
use App\Enums\MediaType;
use App\Enums\VolumeCondition;
use App\Models\Collection;
use App\Models\JournalEntry;
use App\Models\LibraryEntry;
use App\Models\PhysicalVolume;
use App\Models\Title;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\TestCase;

class WorkflowTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->user = User::query()->where('username', 'selwatch')->firstOrFail();
    }

    public function test_suggest_can_be_limited_to_titles_with_manga_volumes(): void
    {
        $results = $this->getJson(route('catalog.suggest', ['q' => 'a', 'media' => 'manga']))
            ->assertOk()
            ->json('results');

        $this->assertNotEmpty($results);
        $mangaIds = Title::query()->whereIn('media_type', [MediaType::Manga, MediaType::Both])->pluck('id')->all();
        foreach ($results as $result) {
            $this->assertContains($result['id'], $mangaIds);
        }
    }

    /** Title pickers search the catalog instead of listing every title in a <select>. */
    public function test_title_pickers_do_not_list_the_whole_catalog(): void
    {
        $collection = Collection::query()->forUser($this->user)->firstOrFail();
        $catalogSize = Title::query()->count();

        $journalEntry = JournalEntry::query()->where('user_id', $this->user->id)->firstOrFail();
        $admin = User::query()->where('username', 'admin')->firstOrFail();

        $pages = [
            [$this->user, route('collections.show', $collection)], [$this->user, route('journal.create')],
            [$this->user, route('journal.edit', $journalEntry)], [$this->user, route('journal.index')],
            [$this->user, route('shelf.index')], [$admin, route('admin.titles.edit', Title::query()->firstOrFail())],
        ];

        foreach ($pages as [$who, $url]) {
            $html = $this->actingAs($who)->get($url)->assertOk()->getContent();
            $this->assertLessThan($catalogSize, substr_count($html, '<option'), "{$url} still lists the catalog");
        }
    }

    public function test_journal_create_preselects_the_title_it_was_opened_for(): void
    {
        $title = Title::query()->firstOrFail();

        $this->actingAs($this->user)->get(route('journal.create', ['title_id' => $title->id]))
            ->assertOk()
            ->assertSee('value="'.$title->id.'"', false)
            ->assertSee(e($title->title), false);
    }

    public function test_journal_filter_only_offers_titles_the_user_wrote_about(): void
    {
        $html = $this->actingAs($this->user)->get(route('journal.index'))->getContent();
        $written = JournalEntry::query()->where('user_id', $this->user->id)->whereNotNull('title_id')->distinct()->count('title_id');

        preg_match('/<select[^>]*name="title_id"[^>]*>(.*?)<\/select>/s', $html, $select);
        $this->assertSame($written + 1, substr_count($select[1], '<option'));
    }

    public function test_shelf_adds_a_range_of_volumes_and_skips_ones_already_owned(): void
    {
        $manga = Title::query()->where('slug', 'kokou-no-hito')->firstOrFail();
        PhysicalVolume::query()->create([
            'user_id' => $this->user->id, 'title_id' => $manga->id, 'volume_number' => 2,
            'edition' => 'Standard', 'condition' => VolumeCondition::Mint, 'loan_status' => LoanStatus::Owned,
        ]);

        $this->actingAs($this->user)->post(route('shelf.store'), [
            'title_id' => $manga->id,
            'volume_number' => 1,
            'volume_to' => 5,
            'edition' => 'Standard',
            'condition' => VolumeCondition::NearMint->value,
            'loan_status' => LoanStatus::Owned->value,
        ])->assertRedirect()->assertSessionHasNoErrors();

        $numbers = PhysicalVolume::query()->forUser($this->user)->where('title_id', $manga->id)->orderBy('volume_number')->pluck('volume_number')->all();
        $this->assertSame([1, 2, 3, 4, 5], $numbers);
    }

    public function test_shelf_range_end_cannot_precede_its_start(): void
    {
        $manga = Title::query()->where('slug', 'kokou-no-hito')->firstOrFail();

        $this->actingAs($this->user)->post(route('shelf.store'), [
            'title_id' => $manga->id, 'volume_number' => 5, 'volume_to' => 2,
            'condition' => VolumeCondition::NearMint->value, 'loan_status' => LoanStatus::Owned->value,
        ])->assertSessionHasErrors('volume_to');
    }

    /** Destructive actions confirm through the app's dialog, never the browser's confirm(). */
    public function test_views_do_not_use_native_confirm_dialogs(): void
    {
        foreach (File::allFiles(resource_path('views')) as $file) {
            $this->assertStringNotContainsString('confirm(', $file->getContents(), $file->getRelativePathname());
        }
    }

    /** Every filter control has an accessible name, by label or aria-label. */
    public function test_filter_controls_are_labelled(): void
    {
        $admin = User::query()->where('username', 'admin')->firstOrFail();
        $pages = [
            [$this->user, route('catalog.index')], [$this->user, route('library.index')], [$this->user, route('backlog.index')],
            [$this->user, route('journal.index')], [$this->user, route('shelf.index')],
            [$admin, route('admin.users.index')], [$admin, route('admin.titles.index')],
        ];

        foreach ($pages as [$who, $url]) {
            $html = $this->actingAs($who)->get($url)->getContent();
            preg_match_all('/<form[^>]*method="GET"[^>]*>(.*?)<\/form>/s', $html, $forms);

            foreach ($forms[1] as $form) {
                $form = preg_replace('/<label\b[^>]*>.*?<\/label>/s', '', $form);
                preg_match_all('/<(select|input)\b((?:[^>"]|"[^"]*")*)>/', $form, $controls, PREG_SET_ORDER);
                foreach ($controls as [$tag, , $attrs]) {
                    if (str_contains($attrs, 'type="hidden"')) {
                        continue;
                    }
                    $this->assertMatchesRegularExpression('/aria-label="|\bid="/', $attrs, "Unlabelled filter control on {$url}: {$tag}");
                }
            }
        }
    }

    public function test_library_entry_form_keeps_favorite_when_saved(): void
    {
        $entry = LibraryEntry::query()->forUser($this->user)->firstOrFail();
        $entry->update(['is_favorite' => true]);

        $this->actingAs($this->user)->patch(route('library.update', $entry), [
            'status' => $entry->status->value,
            'is_favorite' => '1',
        ])->assertRedirect();

        $this->assertTrue($entry->refresh()->is_favorite);
    }
}
