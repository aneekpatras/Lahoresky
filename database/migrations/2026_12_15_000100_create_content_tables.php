<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Content tables that replace the WordPress database (Step 4).
 * Every imported row keeps its WordPress ID in `wp_id`: it is printed in the HTML (post-123, page-id-12,
 * menu-item-45, wp-image-67, elementor-1928) and it is the key for redirects from old URLs.
 * Text that must keep its exact byte order (Elementor JSON) is stored as longText, not json.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('media', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('wp_id')->unique();
            $t->string('file', 500)->default('');           // _wp_attached_file, relative to /wp-content/uploads/
            $t->string('mime_type', 100)->default('');
            $t->unsignedInteger('width')->nullable();        // original (metadata) size
            $t->unsignedInteger('height')->nullable();
            $t->string('metadata_file', 500)->nullable();    // metadata "file" (null = no usable metadata)
            $t->json('sizes')->nullable();                   // list of {name,file,width,height,mime_type}, metadata order
            $t->text('alt')->nullable();
            $t->text('title')->nullable();
            $t->unsignedBigInteger('parent_wp_id')->default(0);
            $t->dateTime('uploaded_at')->nullable();
            $t->timestamps();
        });

        Schema::create('pages', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('wp_id')->unique();
            $t->string('slug', 200)->index();
            $t->text('title');
            $t->longText('content');
            $t->text('excerpt');
            $t->string('status', 20)->index();
            $t->string('template', 100)->default('');        // _wp_page_template ('' = default)
            $t->string('comment_status', 20)->default('closed');
            $t->integer('menu_order')->default(0);
            $t->unsignedBigInteger('parent_wp_id')->default(0);
            $t->string('elementor_edit_mode', 20)->nullable();
            $t->longText('elementor_data')->nullable();       // raw _elementor_data JSON (key order matters)
            $t->dateTime('published_at')->index();
            $t->dateTime('modified_at')->nullable();
            $t->timestamps();
        });

        foreach (['posts', 'properties'] as $name) {
            Schema::create($name, function (Blueprint $t) use ($name) {
                $t->id();
                $t->unsignedBigInteger('wp_id')->unique();
                $t->string('slug', 200)->index();
                $t->text('title');
                $t->longText('content');
                $t->text('excerpt');
                $t->string('status', 20)->index();
                $t->string('comment_status', 20)->default('closed');
                $t->foreignId('featured_media_id')->nullable()->constrained('media')->nullOnDelete();
                if ($name === 'properties') {
                    // property meta fields, kept as strings: the list filters compare them exactly as WordPress did
                    foreach (['type', 'bedrooms', 'floors', 'unit_size', 'price', 'address', 'project', 'logo_image_url', 'ads_image_url'] as $f) {
                        $t->text($f)->nullable();
                    }
                } else {
                    $t->json('oembed_cache')->nullable();      // {md5 key: html}, from _oembed_* post meta
                }
                $t->json('old_slugs')->nullable();             // _wp_old_slug values, for redirects
                $t->dateTime('published_at')->index();         // post_date (site time)
                $t->dateTime('modified_at')->nullable();
                $t->timestamps();
            });
        }

        Schema::create('categories', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('wp_id')->unique();         // term_id (printed as category-{id})
            $t->foreignId('parent_id')->nullable()->constrained('categories')->nullOnDelete();
            $t->string('name', 200);
            $t->string('slug', 200)->index();
            $t->text('description');
            $t->unsignedInteger('count')->default(0);          // WordPress term count (drives hide_empty)
            $t->timestamps();
        });

        Schema::create('tags', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('wp_id')->unique();
            $t->string('name', 200);
            $t->string('slug', 200)->index();
            $t->text('description');
            $t->unsignedInteger('count')->default(0);
            $t->timestamps();
        });

        Schema::create('categorizables', function (Blueprint $t) {
            $t->foreignId('category_id')->constrained()->cascadeOnDelete();
            $t->morphs('categorizable');
            $t->primary(['category_id', 'categorizable_type', 'categorizable_id']);
        });

        Schema::create('taggables', function (Blueprint $t) {
            $t->foreignId('tag_id')->constrained()->cascadeOnDelete();
            $t->morphs('taggable');
            $t->primary(['tag_id', 'taggable_type', 'taggable_id']);
        });

        Schema::create('menus', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('wp_id')->unique();
            $t->string('name', 200);
            $t->string('slug', 200)->unique();
            $t->timestamps();
        });

        Schema::create('menu_items', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('wp_id')->unique();          // printed as menu-item-{id}
            $t->foreignId('menu_id')->constrained()->cascadeOnDelete();
            $t->unsignedBigInteger('parent_wp_id')->default(0);
            $t->integer('position')->default(0);                // menu_order
            $t->text('title');                                  // '' = use the linked object's title
            $t->text('attr_title');
            $t->string('type', 50);                              // post_type | taxonomy | custom
            $t->string('object', 50);                            // page | post | category | custom ...
            $t->unsignedBigInteger('object_wp_id')->default(0);
            $t->text('url');
            $t->string('target', 50)->default('');
            $t->string('xfn', 200)->default('');
            $t->json('classes')->nullable();
            $t->string('status', 20)->default('publish');
            $t->timestamps();
        });

        Schema::create('sliders', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('wp_id')->unique();
            $t->text('title');
            $t->string('page_key', 50)->index();                 // 'home' | 'construction'
            $t->foreignId('image_media_id')->nullable()->constrained('media')->nullOnDelete();
            $t->foreignId('image_mobile_media_id')->nullable()->constrained('media')->nullOnDelete();
            $t->text('link');
            $t->text('link_mobile');
            $t->string('status', 20)->index();
            $t->dateTime('published_at')->index();
            $t->timestamps();
        });

        Schema::create('testimonials', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('wp_id')->unique();
            $t->text('title');
            $t->longText('content');
            $t->string('client_name', 200)->default('');
            $t->string('designation', 200)->default('');
            $t->string('status', 20)->index();
            $t->dateTime('published_at')->index();
            $t->timestamps();
        });

        Schema::create('options', function (Blueprint $t) {
            $t->id();
            $t->string('key', 191)->unique();
            $t->json('value')->nullable();
            $t->timestamps();
        });

        Schema::create('seo', function (Blueprint $t) {
            $t->id();
            $t->string('path', 500);                            // '/about-us/'
            $t->nullableMorphs('seoable');
            // Overrides: null = the WordPress default the live site prints (title formula, no description, permalink).
            $t->text('title')->nullable();
            $t->text('description')->nullable();
            $t->string('canonical', 500)->nullable();
            $t->string('robots', 100)->nullable();
            $t->json('aioseo')->nullable();                      // inactive AIOSEO plugin values, kept for Step 6
            $t->timestamps();
            $t->unique(['path'], 'seo_path_unique');
        });
    }

    public function down(): void
    {
        foreach (['seo', 'options', 'testimonials', 'sliders', 'menu_items', 'menus', 'taggables', 'categorizables',
            'tags', 'categories', 'properties', 'posts', 'pages', 'media'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
