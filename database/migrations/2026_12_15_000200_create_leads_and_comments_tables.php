<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Step 5: lead forms and comments.
 * Every submission is stored first; mail and the CRM webhook run afterwards as separate queued jobs and record
 * their own outcome, so a failing mail server or webhook never loses a lead (on live, one failure discarded it).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('leads', function (Blueprint $t) {
            $t->id();
            $t->string('form', 30)->index();             // contact | register_interest | schedule_visit | property_inquiry
            $t->string('name', 200);
            $t->string('email', 254);
            $t->string('phone', 50)->nullable();
            $t->text('message')->nullable();
            $t->string('city', 100)->nullable();
            $t->date('visit_date')->nullable();
            $t->string('bedrooms', 100)->nullable();
            $t->string('project', 200)->nullable();
            $t->string('budget', 100)->nullable();
            $t->string('call_time', 100)->nullable();
            $t->string('page_url', 500)->nullable();
            $t->json('utm')->nullable();
            $t->string('ip', 45)->nullable();
            $t->string('user_agent', 500)->nullable();
            $t->boolean('recaptcha_passed')->nullable();  // null = form has no captcha / captcha not configured
            $t->timestamp('notified_at')->nullable();     // admin notification mailed
            $t->timestamp('confirmed_at')->nullable();    // thank-you mail to the visitor
            $t->string('webhook_status', 20)->default('pending'); // pending | sent | failed | skipped
            $t->unsignedSmallInteger('webhook_attempts')->default(0);
            $t->unsignedSmallInteger('webhook_response_code')->nullable();
            $t->timestamp('webhook_sent_at')->nullable();
            $t->timestamps();
        });

        Schema::create('comments', function (Blueprint $t) {
            $t->id();
            $t->unsignedBigInteger('wp_id')->nullable()->unique(); // none imported: the 12 old ones were all spam/unapproved
            $t->morphs('commentable');                             // post | property
            $t->foreignId('parent_id')->nullable()->constrained('comments')->nullOnDelete();
            $t->string('author_name', 245);
            $t->string('author_email', 100);
            $t->string('author_url', 200)->default('');
            $t->text('content');
            $t->string('status', 20)->default('pending')->index(); // pending | approved | spam | trash
            $t->string('ip', 45)->nullable();
            $t->string('user_agent', 255)->nullable();
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('comments');
        Schema::dropIfExists('leads');
    }
};
