<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Editable texts, images, links and videos of the page views (Step 7.3). One row per named section. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('page_sections', function (Blueprint $table) {
            $table->id();
            $table->string('page_slug', 100);
            $table->string('key', 100);
            $table->string('type', 10); // text | attr | rich | url | image | video
            $table->string('group_label', 200)->default('');
            $table->string('label', 200)->default('');
            $table->unsignedInteger('sort')->default(0);
            $table->longText('value');
            $table->timestamps();
            $table->unique(['page_slug', 'key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('page_sections');
    }
};
