<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** Step 7: admin role and Filament app (TOTP) two-factor authentication. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->string('role', 20)->default('none')->after('password'); // only 'admin' may open the panel
            $t->text('app_authentication_secret')->nullable()->after('role');          // encrypted
            $t->text('app_authentication_recovery_codes')->nullable()->after('app_authentication_secret'); // encrypted, hashed codes
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->dropColumn(['role', 'app_authentication_secret', 'app_authentication_recovery_codes']);
        });
    }
};
