<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inquiries', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100)->nullable();
            $table->string('phone', 30);
            $table->string('service', 120);
            $table->string('location', 100)->nullable();
            $table->string('urgency', 10)->default('unknown');          // yes | no | unknown
            $table->text('message')->nullable();
            $table->string('status', 20)->default('new');               // new | contacted | closed
            $table->string('source_page', 120)->nullable();             // sanitized path, no query
            $table->string('notification_status', 20)->default('pending'); // pending | sent | failed
            $table->uuid('submission_token')->unique();
            $table->timestamps();

            $table->index(['notification_status', 'created_at']);
            $table->index(['status', 'created_at']);
        });

        Schema::create('inquiry_photos', function (Blueprint $table) {
            $table->id();
            $table->foreignId('inquiry_id')->constrained()->cascadeOnDelete();
            $table->string('path');                                     // random name on the private disk
            $table->string('mime', 50);
            $table->unsignedInteger('size');
            $table->timestamps();

            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inquiry_photos');
        Schema::dropIfExists('inquiries');
    }
};
