<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('explore_checklist_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('explore_release_id')->constrained('explore_releases')->cascadeOnDelete();
            $table->foreignId('explore_category_id')->nullable()->constrained('explore_categories')->restrictOnDelete();
            $table->string('content_key', 100);
            $table->string('title', 180);
            $table->text('description');
            $table->text('learning_objective')->nullable();
            $table->text('instruction')->nullable();
            $table->text('mastery_criteria');
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
            $table->unique(['explore_release_id', 'content_key']);
            $table->index(['explore_release_id', 'explore_category_id', 'sort_order'], 'explore_checklist_release_category_sort');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('explore_checklist_items');
    }
};
