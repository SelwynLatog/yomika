<?php

use App\Enums\CreatorKind;
use App\Enums\MalKind;
use App\Enums\MediaType;
use App\Enums\PublicationStatus;
use App\Enums\RelationType;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('titles', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('slug')->unique();
            $table->string('alternative_title')->nullable();
            $table->enum('media_type', MediaType::values())->index();
            $table->text('synopsis')->nullable();
            $table->string('cover_path')->nullable();
            $table->unsignedSmallInteger('release_year')->nullable()->index();
            $table->string('format', 50)->nullable()->index();
            $table->enum('publication_status', PublicationStatus::values())->default(PublicationStatus::Completed->value)->index();
            $table->unsignedInteger('episodes_total')->nullable();
            $table->unsignedInteger('chapters_total')->nullable();
            $table->unsignedInteger('volumes_total')->nullable();
            $table->unsignedInteger('mal_id')->nullable();
            $table->enum('mal_kind', MalKind::values())->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['mal_kind', 'mal_id']);
            $table->index('title');
        });

        Schema::create('genres', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->string('slug', 120)->unique();
            $table->timestamps();
        });

        Schema::create('genre_title', function (Blueprint $table) {
            $table->foreignId('genre_id')->constrained()->cascadeOnDelete();
            $table->foreignId('title_id')->constrained()->cascadeOnDelete();
            $table->primary(['genre_id', 'title_id']);
        });

        Schema::create('creators', function (Blueprint $table) {
            $table->id();
            $table->string('name', 180);
            $table->string('slug', 200)->unique();
            $table->enum('kind', CreatorKind::values())->index();
            $table->timestamps();

            $table->unique(['name', 'kind']);
        });

        Schema::create('creator_title', function (Blueprint $table) {
            $table->foreignId('creator_id')->constrained()->cascadeOnDelete();
            $table->foreignId('title_id')->constrained()->cascadeOnDelete();
            $table->primary(['creator_id', 'title_id']);
        });

        Schema::create('title_relations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('title_id')->constrained('titles')->cascadeOnDelete();
            $table->foreignId('related_title_id')->constrained('titles')->cascadeOnDelete();
            $table->enum('relation_type', RelationType::values());
            $table->timestamps();

            $table->unique(['title_id', 'related_title_id', 'relation_type'], 'title_relation_unique');
            $table->index('related_title_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('title_relations');
        Schema::dropIfExists('creator_title');
        Schema::dropIfExists('creators');
        Schema::dropIfExists('genre_title');
        Schema::dropIfExists('genres');
        Schema::dropIfExists('titles');
    }
};
