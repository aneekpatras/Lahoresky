<?php

namespace Tests\Feature;

use Tests\TestCase;

/** Step 6: head SEO tags exactly as live prints them (tools/snapshot/headcheck.py compares all saved live pages). */
class MetaTagsTest extends TestCase
{
    private function headOf(string $url): string
    {
        $html = $this->get($url)->assertOk()->getContent();

        return substr($html, 0, strpos($html, '<body'));
    }

    public function test_singular_views_have_canonical_and_shortlink(): void
    {
        $home = url('/').'/';
        $cases = [
            '/' => ['<title>Lahore Sky</title>', $home, $home],
            '/about-us/' => ['<title>About Us &#8211; Lahore Sky</title>', url('/about-us').'/', $home.'?p=18'],
            '/blogs/page/2/' => ['<title>Blogs &#8211; Page 2 &#8211; Lahore Sky</title>', url('/blogs').'/', $home.'?p=12'],
            '/property/page/2/' => ['<title>Property &#8211; Page 2 &#8211; Lahore Sky</title>', url('/property').'/', $home.'?p=14'],
            '/property-item/1-bed-apartments-price/' => [null, url('/property-item/1-bed-apartments-price').'/', $home.'?p=1035'],
            '/how-to-buy-commercial-property-in-2024/' => ['<title>How to Buy Commercial Property in 2024 &#8211; Lahore Sky</title>',
                url('/how-to-buy-commercial-property-in-2024').'/', $home.'?p=338'],
        ];
        foreach ($cases as $url => [$title, $canonical, $shortlink]) {
            $head = $this->headOf($url);
            if ($title) {
                $this->assertStringContainsString($title, $head, $url);
            }
            $this->assertSame(1, substr_count($head, 'rel="canonical"'), $url);
            $this->assertStringContainsString('<link rel="canonical" href="'.$canonical.'" />'."\n"
                ."<link rel='shortlink' href='".$shortlink."' />", $head, $url);
        }
    }

    public function test_category_archives_have_neither_canonical_nor_shortlink(): void
    {
        foreach (['/category/apartments/', '/category/construction-projects/under-construction-projects/'] as $url) {
            $head = $this->headOf($url);
            $this->assertStringNotContainsString('rel="canonical"', $head, $url);
            $this->assertStringNotContainsString('shortlink', $head, $url);
        }
    }

    public function test_no_invented_seo_tags(): void
    {
        foreach (['/', '/about-us/', '/how-to-buy-commercial-property-in-2024/', '/category/apartments/'] as $url) {
            $head = $this->headOf($url);
            $this->assertStringContainsString("<meta name='robots' content='max-image-preview:large' />", $head);
            $this->assertDoesNotMatchRegularExpression('~<meta\s+(name|property)=["\'](description|keywords|og:|twitter:)~i', $head, $url);
        }
    }
}
