<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('cms_contact_submissions', function (Blueprint $table): void {
            $table->id();
            $table->string('form_key', 50)->default('contact')->index();
            $table->string('sender_name');
            $table->string('sender_email');
            $table->string('sender_phone', 40)->nullable();
            $table->string('subject')->nullable();
            $table->text('message');
            $table->string('ip_hash', 64)->nullable();
            $table->timestamp('rodo_accepted_at');
            $table->string('status', 20)->default('new')->index(); // new | in_progress | closed
            $table->timestamp('retain_until')->nullable()->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('cms_contact_submissions');
    }
};
