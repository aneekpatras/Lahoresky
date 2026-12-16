"""Batch 2 converter: about-us.php, contact-us.php, blog-page.php -> Blade.
Run:  python -I tools/convert/batch2.py <theme_dir> <project_dir>
"""
import re
import sys
from pathlib import Path

sys.path.insert(0, str(Path(__file__).resolve().parent))
from wpconv import *  # noqa: F401,F403


def testimonial_loop(text, label):
    tb = next(b.group(0) for b in re.finditer(r'<\?php.*?\?>', text, re.S) if "'post_type' => 'testimonials'" in b.group(0))
    echoes = re.findall(r"echo '(.*?)';", tb, re.S)
    head = '<h1 class="testimonial-title">TESTIMONIALS</h1>'
    prefix = ''.join(echoes[:echoes.index(head) + 1])
    p_open = next(e for e in re.findall(r"echo '(<p class=\"testimonial-content\"[^>]*>)'", tb))
    loop = ("@foreach ($testimonials as $t)\n" + prefix + p_open + '{!! $t->content !!}</p>'
            '<div class="author-name"><h5>{{ $t->client_name }}</h5>'
            "<p>{{ $t->designation === '' ? '' : ' - '.$t->designation }}</p></div></div>@endforeach\n")
    return text.replace(tb, loop, 1)


# ---------------------------------------------------------------- about-us
ab = page_shell(read(THEME / 'about-us.php'), 'about-us')
ab = testimonial_loop(ab, 'about-us')
write('pages/about-us.blade.php', check(common(ab), 'about-us'))

# ---------------------------------------------------------------- contact-us
cu = page_shell(read(THEME / 'contact-us.php'), 'contact-us')
cu = replace_once(cu, '<a href="tel:<?php echo get_option("phone_number", \'\'); ?>"><?php echo get_option("phone_number", \'\'); ?></a>',
                  "<a href=\"tel:{{ config('site.contact.phone_primary_tel') }}\">{{ config('site.contact.phone_primary') }}</a>", 'contact phone1')
cu = re.sub(re.escape(f'<a href="tel:{PHONE_SECONDARY_TEL}">  {PHONE_SECONDARY_TEXT}</a>'),
            "<a href=\"tel:{{ config('site.contact.phone_secondary_tel') }}\">  {{ config('site.contact.phone_secondary') }}</a>", cu)
cu = re.sub(r'\n\s*<!--<a href="tel:\+<\?php echo get_option\("phone_number1".*?-->', '', cu)
cu = replace_once(cu, '<a href="mailto:<?php echo get_option("email", \'\'); ?>"><?php echo get_option("email", \'\'); ?>',
                  "<a href=\"mailto:{{ config('site.contact.email') }}\">{{ config('site.contact.email') }}", 'contact email')
write('pages/contact-us.blade.php', check(common(cu), 'contact-us'))

# ---------------------------------------------------------------- blogs (blog-page.php)
bp = page_shell(read(THEME / 'blog-page.php'), 'blog-page')
R = [
    (r"<\?php if\( function_exists\( 'aioseo_breadcrumbs' \) \) aioseo_breadcrumbs\(\); \?>\n", ''),  # prints nothing on live
    (r"<\?php\s*\$paged = .*?\?>", ''),
    (r"<\?php if \(\$wp_query->have_posts\(\)\) : \?>", '@if ($posts->isNotEmpty())'),
    (r"<\?php while \(\$wp_query->have_posts\(\)\) : \$wp_query->the_post\(\); \?>", '@foreach ($posts as $post)'),
    (r"<\?php the_post_thumbnail\(\); \?>", '{!! $post->thumbnail !!}'),
    (r"<\?php echo get_the_date\('F d,Y'\); \?>", '{{ $post->date_card }}'),
    (r"<\?php the_title\(\); \?>", '{!! $post->title !!}'),
    (r"<\?php the_excerpt\(\) \?>", '{!! $post->excerpt_html !!}'),
    (r"<\?php echo urlencode\(get_permalink\(\)\); \?>", '{{ urlencode($post->url) }}'),
    (r"<\?php echo urlencode\(get_the_title\(\)\); \?>", '{{ urlencode($post->title) }}'),
    (r"<\?php echo urlencode\(get_the_post_thumbnail_url\(\)\); \?>", '{{ urlencode($post->thumbnail_url) }}'),
    (r"<\?php echo urlencode\('https://www\.linkedin\.com/shareArticle\?mini=true&url=' \. get_permalink\(\) \. '&title=' \. get_the_title\(\)\); \?>",
     "{{ urlencode('https://www.linkedin.com/shareArticle?mini=true&url='.$post->url.'&title='.$post->title) }}"),
    (r"api_key=\d+", "api_key={{ config('site.share.facebook_app_id') }}"),
    (r"<\?php echo urlencode\('https://www\.facebook\.com/sharer\.php\?u=' \. get_permalink\(\)\); \?>",
     "{{ urlencode('https://www.facebook.com/sharer.php?u='.$post->url) }}"),
    (r"<\?php echo get_permalink\(\) \?>", '{{ $post->url }}'),
    (r"<\?php endwhile; \?>", '@endforeach'),
    (r"<\?php wp_reset_postdata\(\); \?>", ''),
    (r"<\?php\s*echo paginate_links\(array\(.*?\)\);\s*\?>", '{!! $pagination !!}'),
    (r"<\?php else : \?>", '@else'),
    (r"<p><\?php __\('No Blogs'\); \?></p>", '<p></p>'),
    (r"<\?php endif; \?>", '@endif'),
    (r"<\?php echo esc_url\(home_url\('/'\)\); \?>", "{{ wp_url('/') }}"),
    (r"<\?php echo get_search_query\(\); \?>", "{{ request('s', '') }}"),
    (r"<\?php\s*\$categories = get_categories\(\);.*?\?>", '{!! $categoryListHtml !!}'),
]
for pat, rep in R:
    bp, n = re.subn(pat, lambda m, rep=rep: rep, bp, flags=re.S)
    if n == 0:
        raise SystemExit(f'[blog-page] pattern not found: {pat[:70]}')
latest_start = bp.index("<?php\n                    $args = array(")
latest_end = bp.index('?>', latest_start) + 2
bp = bp[:latest_start] + (
    "@foreach ($sidebarPosts as $lp)\n"
    '<div class="latest-post-blog">@if ($lp->thumbnail_small !== \'\')<a href="{{ $lp->url }}" class="thumbnail-wrapper">'
    '<div class="post-thumbnail-blog">{!! $lp->thumbnail_small !!}</div></a>@endif'
    '<div class="post-details"><a href="{{ $lp->url }}" class="post-title-blog">{!! $lp->title !!}</a>'
    '<span class="post-date-blog">{{ $lp->date_display }}</span></div></div>\n'
    "@endforeach") + bp[latest_end:]
write('pages/blog-page.blade.php', check(common(bp), 'blog-page'))
print('OK')
