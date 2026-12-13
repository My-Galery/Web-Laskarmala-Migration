<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('otp_challenges', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->id();
            $table->char('legacy_uuid', 36)->nullable()->unique();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('code_hash', 255);
            $table->dateTime('expires_at');
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->dateTime('used_at')->nullable();
            $table->string('purpose', 30)->default('admin_login');
            $table->timestamps();
            $table->index(['user_id', 'purpose']);
            $table->index('expires_at');
            $table->index('used_at');
        });

        Schema::create('categories', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->id();
            $table->string('type', 20);
            $table->string('name', 100);
            $table->string('slug', 120);
            $table->string('description', 500)->nullable();
            $table->timestamps();
            $table->unique(['type', 'slug']);
            $table->index(['type', 'name']);
        });

        Schema::create('berita', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->id();
            $table->char('legacy_uuid', 36)->nullable()->unique();
            $table->foreignId('category_id')->nullable()->constrained('categories')->nullOnDelete();
            $table->string('slug', 220)->unique();
            $table->string('title', 220);
            $table->string('excerpt', 500);
            $table->string('category_label', 100)->nullable();
            $table->dateTime('published_at')->nullable();
            $table->string('author_name', 120);
            $table->json('tags');
            $table->json('content');
            $table->string('cover_image_path', 255)->nullable();
            $table->string('cover_image_alt', 255)->nullable();
            $table->string('status', 20)->default('published');
            $table->string('seo_title', 220)->nullable();
            $table->string('meta_description', 320)->nullable();
            $table->timestamps();
            $table->index(['status', 'published_at']);
            $table->index('category_id');
        });

        Schema::create('hacks', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->id();
            $table->char('legacy_uuid', 36)->nullable()->unique();
            $table->foreignId('category_id')->nullable()->constrained('categories')->nullOnDelete();
            $table->string('slug', 220)->unique();
            $table->string('title', 220);
            $table->string('category_label', 100)->nullable();
            $table->string('summary', 600);
            $table->json('keywords');
            $table->json('steps');
            $table->text('quick');
            $table->string('cover_image_path', 255)->nullable();
            $table->string('status', 20)->default('published');
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->index('category_id');
            $table->index(['status', 'sort_order']);
        });

        Schema::create('gallery_albums', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->id();
            $table->string('name', 160);
            $table->string('slug', 180)->unique();
            $table->text('description')->nullable();
            $table->date('event_date')->nullable();
            $table->string('cover_image_path', 255)->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('is_published')->default(true);
            $table->timestamps();
            $table->index(['is_published', 'event_date']);
            $table->index('sort_order');
        });

        Schema::create('galeri', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->id();
            $table->char('legacy_uuid', 36)->nullable()->unique();
            $table->foreignId('album_id')->nullable()->constrained('gallery_albums')->nullOnDelete();
            $table->string('title', 220);
            $table->string('type', 10);
            $table->string('file_path', 255)->nullable();
            $table->string('external_url', 1000)->nullable();
            $table->text('legacy_url')->nullable();
            $table->string('alt_text', 255)->nullable();
            $table->text('caption')->nullable();
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
            $table->index(['album_id', 'sort_order']);
            $table->index('type');
            $table->index('created_at');
        });

        Schema::create('join_applications', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->id();
            $table->string('full_name', 120);
            $table->string('student_number', 40)->nullable();
            $table->string('class_name', 60);
            $table->string('major', 120)->nullable();
            $table->string('email', 191);
            $table->string('phone', 30);
            $table->text('motivation')->nullable();
            $table->text('experience')->nullable();
            $table->string('status', 20)->default('new');
            $table->text('admin_notes')->nullable();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('reviewed_at')->nullable();
            $table->dateTime('privacy_accepted_at')->nullable();
            $table->dateTime('submitted_at');
            $table->timestamps();
            $table->index('status');
            $table->index('submitted_at');
            $table->index('email');
            $table->index('reviewed_by');
        });

        Schema::create('contact_messages', function (Blueprint $table) {
            $table->engine = 'InnoDB';
            $table->id();
            $table->string('sender_name', 120);
            $table->string('email', 191);
            $table->string('phone', 30)->nullable();
            $table->string('subject', 180);
            $table->text('message');
            $table->string('status', 20)->default('new');
            $table->text('admin_notes')->nullable();
            $table->dateTime('read_at')->nullable();
            $table->foreignId('processed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
            $table->index('status');
            $table->index('created_at');
            $table->index('email');
            $table->index('processed_by');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contact_messages');
        Schema::dropIfExists('join_applications');
        Schema::dropIfExists('galeri');
        Schema::dropIfExists('gallery_albums');
        Schema::dropIfExists('hacks');
        Schema::dropIfExists('berita');
        Schema::dropIfExists('categories');
        Schema::dropIfExists('otp_challenges');
    }
};
