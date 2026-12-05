<?php

namespace Tests\Feature;

use App\Enums\LoanStatus;
use App\Enums\VolumeCondition;
use App\Models\PhysicalVolume;
use App\Models\Title;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ShelfTest extends TestCase
{
    use RefreshDatabase;

    private User $user;

    private Title $manga;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
        $this->user = User::query()->where('username', 'selwatch')->firstOrFail();
        $this->manga = Title::query()->where('slug', 'kokou-no-hito')->firstOrFail();
    }

    public function test_editing_a_volume_keeps_fields_the_form_did_not_send(): void
    {
        $volume = PhysicalVolume::query()->create([
            'user_id' => $this->user->id,
            'title_id' => $this->manga->id,
            'volume_number' => 3,
            'edition' => 'Standard',
            'purchase_date' => '2025-02-01',
            'loan_date' => '2025-03-01',
            'notes' => 'Signed copy',
            'condition' => VolumeCondition::Mint,
            'loan_status' => LoanStatus::Lent,
            'counterparty_name' => 'Aki',
        ]);

        $this->actingAs($this->user)->put(route('shelf.update', $volume), [
            'title_id' => $this->manga->id,
            'volume_number' => 3,
            'edition' => 'Standard',
            'price' => '9.99',
            'condition' => VolumeCondition::Good->value,
            'loan_status' => LoanStatus::Lent->value,
        ])->assertRedirect();

        $volume->refresh();
        $this->assertSame('2025-02-01', $volume->purchase_date?->format('Y-m-d'));
        $this->assertSame('2025-03-01', $volume->loan_date?->format('Y-m-d'));
        $this->assertSame('Signed copy', $volume->notes);
        $this->assertSame(VolumeCondition::Good, $volume->condition);
    }

    public function test_shelf_renders_one_shared_edit_dialog_with_every_field(): void
    {
        foreach ([1, 2, 3] as $n) {
            PhysicalVolume::query()->create([
                'user_id' => $this->user->id, 'title_id' => $this->manga->id, 'volume_number' => $n,
                'edition' => 'Standard', 'condition' => VolumeCondition::Mint, 'loan_status' => LoanStatus::Owned,
            ]);
        }

        $html = $this->actingAs($this->user)->get(route('shelf.index'))->assertOk()->getContent();

        // Layout's quick-add, report and confirm dialogs, plus the shelf's add + edit: never one per volume.
        $this->assertSame(5, substr_count($html, 'role="dialog"'));
        $this->assertStringContainsString('id="edit-purchase-date"', $html);
        $this->assertStringContainsString('id="edit-loan-date"', $html);
    }
}
