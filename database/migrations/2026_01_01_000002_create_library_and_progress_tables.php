<?php

use App\Enums\LibraryStatus;
use App\Enums\PriorityLevel;
use App\Enums\ProgressMetric;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('library_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('title_id')->constrained()->cascadeOnDelete();
            $table->enum('status', LibraryStatus::values())->index();
            $table->unsignedInteger('episodes_watched')->default(0);
            $table->unsignedInteger('chapters_read')->default(0);
            $table->unsignedInteger('volumes_read')->default(0);
            $table->unsignedTinyInteger('rating')->nullable();
            $table->boolean('is_favorite')->default(false)->index();
            $table->enum('priority', PriorityLevel::values())->nullable()->index();
            $table->date('started_on')->nullable();
            $table->date('completed_on')->nullable()->index();
            $table->timestamp('last_progress_at')->nullable()->index();
            $table->timestamps();

            $table->unique(['user_id', 'title_id']);
            $table->index(['user_id', 'status']);
        });

        Schema::create('tags', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name', 60);
            $table->timestamps();

            $table->unique(['user_id', 'name']);
        });

        Schema::create('library_entry_tag', function (Blueprint $table) {
            $table->foreignId('library_entry_id')->constrained()->cascadeOnDelete();
            $table->foreignId('tag_id')->constrained()->cascadeOnDelete();
            $table->primary(['library_entry_id', 'tag_id']);
        });

        Schema::create('progress_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->foreignId('library_entry_id')->constrained()->cascadeOnDelete();
            $table->enum('metric', ProgressMetric::values());
            $table->unsignedInteger('from_value');
            $table->unsignedInteger('to_value');
            $table->timestamp('logged_at')->useCurrent()->index();

            $table->index(['user_id', 'logged_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('progress_logs');
        Schema::dropIfExists('library_entry_tag');
        Schema::dropIfExists('tags');
        Schema::dropIfExists('library_entries');
    }
};
