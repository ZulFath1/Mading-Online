<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('posts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->restrictOnDelete();
            $table->unsignedInteger('category_id');
            $table->foreign('category_id')->references('id')->on('categories')->restrictOnDelete();
            $table->unsignedInteger('semester_id');
            $table->foreign('semester_id')->references('id')->on('semesters')->restrictOnDelete();
            $table->string('title', 150);
            $table->string('slug', 180)->unique();
            $table->text('body');
            $table->string('type', 20)->default('pengumuman');
            $table->string('status', 20)->default('draft');
            $table->boolean('is_important')->default(false);
            $table->boolean('is_pinned')->default(false);
            $table->dateTime('published_at')->nullable();
            $table->dateTime('expired_at')->nullable();
            $table->unsignedInteger('views_count')->default(0);
            $table->timestamps();

            // Performance indexes per BAB VIII .docx
            $table->index(['status', 'published_at'], 'idx_posts_status_published');
            $table->index(['category_id', 'status'], 'idx_posts_category_status');
            $table->index('semester_id', 'idx_posts_semester');
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE posts ADD FULLTEXT INDEX ft_posts_title_body (title, body)');
        }

        Schema::create('post_tag', function (Blueprint $table) {
            $table->foreignId('post_id')->constrained('posts')->cascadeOnDelete();
            $table->unsignedInteger('tag_id');
            $table->foreign('tag_id')->references('id')->on('tags')->cascadeOnDelete();
            $table->primary(['post_id', 'tag_id']);
        });

        Schema::create('attachments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('post_id')->constrained('posts')->cascadeOnDelete();
            $table->string('original_name', 180);
            $table->string('file_path', 255);
            $table->string('disk', 20)->default('local');
            $table->string('mime_type', 80);
            $table->unsignedInteger('size_bytes');
            $table->string('alt_text', 180)->nullable();
            $table->boolean('is_compressed')->default(false);
            $table->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attachments');
        Schema::dropIfExists('post_tag');
        Schema::dropIfExists('posts');
    }
};
