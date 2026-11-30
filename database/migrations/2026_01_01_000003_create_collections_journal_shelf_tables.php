<?php

use App\Enums\JournalKind;
use App\Enums\LoanStatus;
use App\Enums\VolumeCondition;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('collections', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name', 160);
            $table->string('slug', 180)->unique();
            $table->text('description')->nullable();
            $table->boolean('is_public')->default(false)->index();
            $table->timestamps();
        });

        Schema::create('collection_title', function (Blueprint $table) {
            $table->foreignId('collection_id')->constrained()->cascadeOnDelete();
            $table->foreignId('title_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('position')->default(0);
            $table->timestamp('added_at')->useCurrent();
            $table->primary(['collection_id', 'title_id']);
            $table->index(['collection_id', 'position']);
        });

        Schema::create('journal_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('title_id')->nullable()->constrained()->nullOnDelete();
            $table->enum('kind', JournalKind::values())->index();
            $table->string('heading', 200);
            $table->text('body');
            $table->unsignedTinyInteger('rating')->nullable();
            $table->boolean('contains_spoilers')->default(false);
            $table->boolean('is_public')->default(false)->index();
            $table->date('entry_date')->index();
            $table->timestamps();

            $table->index(['user_id', 'kind', 'entry_date']);
        });

        Schema::create('physical_volumes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('title_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('volume_number');
            $table->string('edition', 80)->default('Standard');
            $table->date('purchase_date')->nullable();
            $table->decimal('price', 10, 2)->nullable();
            $table->enum('condition', VolumeCondition::values())->default(VolumeCondition::NearMint->value);
            $table->enum('loan_status', LoanStatus::values())->default(LoanStatus::Owned->value);
            $table->string('counterparty_name', 120)->nullable();
            $table->date('loan_date')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();

            $table->unique(['user_id', 'title_id', 'volume_number', 'edition'], 'physical_volume_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('physical_volumes');
        Schema::dropIfExists('journal_entries');
        Schema::dropIfExists('collection_title');
        Schema::dropIfExists('collections');
    }
};
