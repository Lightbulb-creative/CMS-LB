<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cms_sites', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->string('domain')->nullable()->unique();
            $table->string('description')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });

        Schema::table('users', function (Blueprint $table): void {
            $table->foreignId('site_id')->nullable()->after('id')->constrained('cms_sites')->nullOnDelete();
        });

        Schema::table('cms_posts', function (Blueprint $table): void {
            $table->foreignId('site_id')->nullable()->after('id')->constrained('cms_sites')->nullOnDelete();
        });

        Schema::table('cms_events', function (Blueprint $table): void {
            $table->foreignId('site_id')->nullable()->after('id')->constrained('cms_sites')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('cms_events', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('site_id');
        });
        Schema::table('cms_posts', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('site_id');
        });
        Schema::table('users', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('site_id');
        });
        Schema::dropIfExists('cms_sites');
    }
};
