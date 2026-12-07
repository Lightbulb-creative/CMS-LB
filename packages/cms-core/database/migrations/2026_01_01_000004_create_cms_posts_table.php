<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cms_posts', function (Blueprint $table): void {
            $table->id();
            $table->string('slug')->unique();
            $table->json('title');
            $table->json('excerpt')->nullable();
            $table->json('content')->nullable();
            $table->json('blocks')->nullable();
            $table->string('status', 20)->default('draft')->index();
            $table->boolean('is_pinned')->default(false)->index();
            $table->timestamp('published_at')->nullable()->index();
            $table->timestamp('expires_at')->nullable()->index();
            $table->foreignId('author_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('approved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->string('preview_token', 64)->nullable()->unique();
            $table->json('seo_meta')->nullable();
            $table->json('wcag_report')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('cms_category_post', function (Blueprint $table): void {
            $table->foreignId('category_id')->constrained('cms_categories')->cascadeOnDelete();
            $table->foreignId('post_id')->constrained('cms_posts')->cascadeOnDelete();
            $table->primary(['category_id', 'post_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cms_category_post');
        Schema::dropIfExists('cms_posts');
    }
};
