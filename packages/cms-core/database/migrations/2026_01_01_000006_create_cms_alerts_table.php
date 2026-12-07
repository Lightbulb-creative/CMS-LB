<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cms_alerts', function (Blueprint $table): void {
            $table->id();
            $table->json('title');
            $table->json('message')->nullable();
            $table->string('severity', 20)->default('warning'); // info | warning | critical
            $table->json('cta_label')->nullable();
            $table->string('cta_url')->nullable();
            $table->boolean('is_active')->default(false)->index();
            $table->boolean('is_dismissible')->default(true);
            $table->timestamp('starts_at')->nullable()->index();
            $table->timestamp('ends_at')->nullable()->index();
            $table->integer('priority')->default(0);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cms_alerts');
    }
};
