<?php

namespace Tests\Feature;

use Tests\TestCase;

/** Pre-launch audit fixes (PROGRESS.md 7.5). */
class GoLiveHardeningTest extends TestCase
{
    /** Apache: the app adds the trailing slash, so .htaccess must never strip it (that loops). */
    public function test_htaccess_does_not_strip_trailing_slashes(): void
    {
        $htaccess = file_get_contents(public_path('.htaccess'));
        $rules = preg_replace('/^\s*#.*$/m', '', $htaccess);

        $this->assertDoesNotMatchRegularExpression('~RewriteCond\s+%\{REQUEST_URI\}\s+\(\.\+\)/\$~', $rules);
        $this->assertDoesNotMatchRegularExpression('~RewriteRule\s+\S+\s+%1\s+\[[^\]]*R=30[12]~', $rules);
        $this->assertStringContainsString('RewriteRule ^ index.php [L]', $rules);

        // the app side: a page without the slash gets one 301 to the slash form, which then answers 200
        $this->get('/about-us')->assertStatus(301)->assertRedirect(wp_url('/about-us/'));
        $this->get('/about-us/')->assertOk();
    }
}
