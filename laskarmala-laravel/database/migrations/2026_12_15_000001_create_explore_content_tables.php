<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('explore_modules', function (Blueprint $table): void {
            $table->id();
            $table->string('slug', 80)->unique();
            $table->string('name', 120);
            $table->string('type', 30)->unique();
            $table->boolean('is_active')->default(true)->index();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('explore_categories', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('explore_module_id')->constrained('explore_modules')->restrictOnDelete();
            $table->string('name', 120);
            $table->string('slug', 140);
            $table->text('description')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
            $table->unique(['explore_module_id', 'slug']);
            $table->index(['explore_module_id', 'sort_order']);
        });

        Schema::create('explore_releases', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('explore_module_id')->constrained('explore_modules')->restrictOnDelete();
            $table->unsignedSmallInteger('version_major')->nullable();
            $table->unsignedSmallInteger('version_minor')->nullable();
            $table->string('title', 180);
            $table->text('release_notes')->nullable();
            $table->string('status', 20)->default('draft')->index();
            $table->dateTime('released_at')->nullable()->index();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('created_by_username', 60);
            $table->foreignId('published_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('published_by_username', 60)->nullable();
            $table->foreignId('restored_from_release_id')->nullable()->constrained('explore_releases')->restrictOnDelete();
            $table->unsignedInteger('new_content_count')->default(0);
            $table->unsignedInteger('updated_content_count')->default(0);
            $table->unsignedInteger('archived_content_count')->default(0);
            $table->timestamps();
            $table->unique(['explore_module_id', 'version_major', 'version_minor'], 'explore_release_version_unique');
            $table->index(['explore_module_id', 'status', 'released_at']);
        });

        Schema::create('explore_quiz_questions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('explore_release_id')->constrained('explore_releases')->cascadeOnDelete();
            $table->foreignId('explore_category_id')->nullable()->constrained('explore_categories')->restrictOnDelete();
            $table->string('content_key', 100);
            $table->text('prompt');
            $table->text('explanation')->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
            $table->unique(['explore_release_id', 'content_key']);
            $table->index(['explore_release_id', 'sort_order']);
        });

        Schema::create('explore_quiz_options', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('explore_quiz_question_id')->constrained('explore_quiz_questions')->cascadeOnDelete();
            $table->string('option_key', 30);
            $table->text('label');
            $table->boolean('is_correct')->default(false);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
            $table->unique(['explore_quiz_question_id', 'option_key']);
            $table->index(['explore_quiz_question_id', 'sort_order']);
        });

        Schema::create('explore_semaphore_lessons', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('explore_release_id')->constrained('explore_releases')->cascadeOnDelete();
            $table->foreignId('explore_category_id')->nullable()->constrained('explore_categories')->restrictOnDelete();
            $table->string('content_key', 100);
            $table->string('title', 180);
            $table->text('instruction');
            $table->string('example_text', 255)->nullable();
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
            $table->unique(['explore_release_id', 'content_key']);
            $table->index(['explore_release_id', 'sort_order']);
        });

        Schema::create('explore_content_audits', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('explore_module_id')->constrained('explore_modules')->restrictOnDelete();
            $table->foreignId('explore_release_id')->nullable()->constrained('explore_releases')->nullOnDelete();
            $table->foreignId('related_release_id')->nullable()->constrained('explore_releases')->restrictOnDelete();
            $table->foreignId('actor_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('actor_username', 60);
            $table->string('action', 40);
            $table->string('subject_type', 40)->nullable();
            $table->string('subject_key', 120)->nullable();
            $table->string('summary', 255)->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->index(['explore_module_id', 'created_at']);
            $table->index(['explore_release_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('explore_content_audits');
        Schema::dropIfExists('explore_semaphore_lessons');
        Schema::dropIfExists('explore_quiz_options');
        Schema::dropIfExists('explore_quiz_questions');
        Schema::dropIfExists('explore_releases');
        Schema::dropIfExists('explore_categories');
        Schema::dropIfExists('explore_modules');
    }
};
