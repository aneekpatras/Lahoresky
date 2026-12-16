"""Batch 5 converter: property.php, single.php, archive.php -> Blade.
Run:  python -I tools/convert/batch5.py <theme_dir> <project_dir>
"""
import re
import sys
from pathlib import Path

sys.path.insert(0, str(Path(__file__).resolve().parent))
from wpconv import *  # noqa: F401,F403

BREAD = r"<\?php if\s*\(\s*function_exists\(\s*'aioseo_breadcrumbs'\s*\)\s*\)\s*aioseo_breadcrumbs\(\);\s*\?>\n?"
FB = (r"api_key=\d+", "api_key={{ config('site.share.facebook_app_id') }}")


def apply(text, rules, label):
    for pat, rep in rules:
        text, n = re.subn(pat, lambda m, rep=rep: m.expand(rep) if '\\' in rep else rep, text, flags=re.S)
        if n == 0:
            raise SystemExit(f'[{label}] pattern not found: {pat[:80]}')
    return text


def plain_shell(text, label):
    """Templates without a "Template Name" header (single.php, archive.php)."""
    return apply(text, [(r"^<\?php\s*get_header\(\);?\s*\?>\n", "@extends('layouts.app')\n\n@section('content')\n"),
                        (r"<\?php\s*get_footer\(\);?\s*(\?>)?\s*\Z", '@endsection\n')], label)


# ---------------------------------------------------------------- property.php (list + filters)
t = page_shell(read(THEME / 'property.php'), 'property.php')
t = apply(t, [
    (BREAD, ''),
    (r"<\?php the_title\(\); \?>", '{!! $pageHeading !!}'),
    (r"<\?php if \(isset\(\$_GET\['(\w+)'\]\)\) \{\s*if \(\$_GET\['\1'\] == ([^)]+)\) echo 'selected=\"selected\"';\s*\} \?>",
     r"""{!! request()->query('\1') !== null && request()->query('\1') == \2 ? 'selected="selected"' : '' !!}"""),
    (r"<\?php for \(\$i = 1; \$i <= 15; \$i\+\+\) \{ \?>", "@for ($i = 1; $i <= 15; $i++)\n"),
    (r"<\?php echo \$i \?>", '{{ $i }}'),
    (r"<\?php \} \?>", "\n@endfor\n"),
    (r"<\?php if \(isset\(\$_GET\['(min_price|max_price)'\]\)\) echo \$_GET\['\1'\] \?>", r"{{ request()->query('\1', '') }}"),
    (r"<\?php\s*if \(!defined\('ABSPATH'\)\).*?\$wp_query = new WP_Query\(\$args\);\s*\?>", ''),
    (r"<\?php while \(\$wp_query->have_posts\(\)\) : \$wp_query->the_post\(\); \?>", '@foreach ($properties as $p)'),
    (r"<\?php echo esc_url\(get_permalink\(\)\); \?>", '{{ $p->url }}'),
    (r"<\?php \$imagepath = get_the_post_thumbnail_url\(get_the_ID\(\)\); \?>", ''),
    (r"<\?php post_class\('([^']*)'\); \?>", 'class="{{ $p->post_class }}"'),
    (r"<\?php the_post_thumbnail\('maisonco-featured-image-large'\); \?>", '{!! $p->thumbnail !!}'),
    (r"<\?php the_title\('(<h3[^']*)', '(</a></h3>)'\); \?>", r'\1{!! $p->title !!}\2'),
    (r"<\?php\s*\$floors_value = get_post_meta\(get_the_ID\(\), 'floors', true\);\s*echo \$floors_value;\s*\?>", "{!! $p->meta['floors'] !!}"),
    (r"<\?php\s*\$floors_value = get_post_meta\(get_the_ID\(\), 'floors', true\);\s*echo \(\$floors_value >= 5 && \$floors_value <= 11\) \? \$floors_value : '5-11';\s*\?>",
     "{!! ($p->meta['floors'] >= 5 && $p->meta['floors'] <= 11) ? $p->meta['floors'] : '5-11' !!}"),
    (r"<\?php echo esc_attr\(get_post_meta\(get_the_ID\(\), '(\w+)', true\)\); \?>", r"{{ $p->meta['\1'] }}"),
    (r"<\?php echo get_post_meta\(get_the_ID\(\), '(\w+)', true\); \?>", r"{!! $p->meta['\1'] !!}"),
    (re.escape('whatsapp://send?abid=' + PHONE_PRIMARY_TEL), "whatsapp://send?abid={{ config('site.contact.phone_primary_tel') }}"),
    (re.escape(f'href="tel:{PHONE_PRIMARY_TEL}"'), "href=\"tel:{{ config('site.contact.phone_primary_tel') }}\""),
    (r"<\?php\s*\$ads_image_url = get_post_meta\(get_the_ID\(\), 'ads_image_url', true\);\s*if \(!empty\(\$ads_image_url\)\) :\s*\?>", "@if ($p->meta['ads_image_url'] !== '')"),
    (r"<\?php echo esc_url\(\$ads_image_url\); \?>", "{{ $p->meta['ads_image_url'] }}"),
    (r"<\?php endif; \?>", '@endif'),
    (r"<\?php endwhile; \?>", '@endforeach'),
    (r"<\?php echo paginate_links\(array\('total' => \$wp_query->max_num_pages\)\); \?>", '{!! $pagination !!}'),
    (r"<\?php wp_reset_postdata\(\); \?>", ''),
    (r"<\?php echo site_url\(\);\s*\?>", "{{ url('/') }}"),
    (r"<\?php echo get_stylesheet_directory_uri\(\); \?>", '{{ $themeUri }}'),
], 'property.php')
write('pages/property.blade.php', check(common(t), 'property.php'))

# ---------------------------------------------------------------- single.php (posts + properties)
t = plain_shell(read(THEME / 'single.php'), 'single.php')
# the_content() block supports print their CSS in wp_footer()
t = t.replace("@section('content')\n", """@if ($blockVariationCss !== '')
@push('block_supports')
\t\t\t<style id="block-style-variation-styles-inline-css">
{!! $blockVariationCss !!}
/*# sourceURL=block-style-variation-styles-inline-css */
</style>
@endpush
@endif
@if ($blockSupportCss !== '')
@push('block_supports')
{!! $blockVariationCss === '' ? "\t\t\t" : '' !!}<style id="core-block-supports-inline-css">
{!! $blockSupportCss !!}
/*# sourceURL=core-block-supports-inline-css */
</style>
@endpush
@endif

@section('content')
""", 1)
t = apply(t, [
    (r"<\?php the_post_thumbnail\(\); \?>", '{!! $single->thumbnail !!}'),
    (r"<\?php the_title\(\); \?>", '{!! $single->title !!}'),
    (r"<\?php\s*the_post\(\);\s*\?>", ''),
    (r"<\?php the_content\(\); \?>", '{!! $contentHtml !!}'),
    (r"<\?php\s*\$post_tags = get_the_tags\(\);.*?\?>", '{!! $tagsHtml !!}'),
    FB,
    (r"<\?php\s*\$prev_post = get_previous_post\(\);\s*if \(\$prev_post && has_post_thumbnail\(\$prev_post->ID\)\) :\s*\?>", '@if ($prev)'),
    (r"<\?php endif;\s*\$next_post = get_next_post\(\);\s*if \(\$next_post && has_post_thumbnail\(\$next_post->ID\)\) :\s*\?>", "@endif\n@if ($next)"),
    (r"<\?php echo esc_url\(get_permalink\(\$(prev|next)_post->ID\)\); \?>", r'{{ $\1->url }}'),
    (r"<\?php echo '<div class=\"custom-thumbnail\">' \. get_the_post_thumbnail\(\$(prev|next)_post->ID, 'thumbnail'\) \. '</div>'; \?>",
     r'<div class="custom-thumbnail">{!! $\1->thumb !!}</div>'),
    (r"<\?php endif; \?>", '@endif'),
    (r"<\?php\s*// Your post content here.*?comments_template\(\);\s*\}\s*\?>", "@if ($commentsOpen)\n@include('partials.comments')\n@endif"),
    (r"<\?php echo esc_url\(home_url\('/'\)\); \?>", "{{ wp_url('/') }}"),
    (r"<\?php echo get_search_query\(\); \?>", "{{ request('s', '') }}"),
    (r"<\?php\s*\$categories = get_categories\(\);.*?\?>", '{!! $categoryListHtml !!}'),
    (r"<\?php\s*foreach \(\$categories as \$category\) \{\s*\$args = array\(.*?\?>", '{!! $latestPerCategoryHtml !!}'),
], 'single.php')
write('pages/single.blade.php', check(common(t), 'single.php'))

# ---------------------------------------------------------------- archive.php (category archives)
t = plain_shell(read(THEME / 'archive.php'), 'archive.php')
t = apply(t, [
    (r"<\?php\s*single_cat_title\(' '\);\s*\?>", '{!! $archiveTitle !!}'),
    (BREAD, ''),
    (r"<\?php if \(have_posts\(\)\) : \?>", '@if ($posts->isNotEmpty())'),
    (r"<\?php while \(have_posts\(\)\) : the_post\(\); \?>", '@foreach ($posts as $post)'),
    (r"<\?php the_permalink\(\); \?>", '{{ $post->url }}'),
    (r"<\?php the_post_thumbnail\(\); \?>", '{!! $post->thumbnail !!}'),
    (r"<\?php echo get_the_date\('F d,Y'\); \?>", '{{ $post->date_card }}'),
    (r"<\?php the_title\(\); \?>", '{!! $post->title !!}'),
    (r"<\?php the_excerpt\(\); \?>", '{!! $post->excerpt_html !!}'),
    (r"<\?php echo urlencode\(get_permalink\(\)\); \?>", '{{ urlencode($post->url) }}'),
    (r"<\?php echo urlencode\(get_the_title\(\)\); \?>", '{{ urlencode($post->title) }}'),
    (r"<\?php echo urlencode\(get_the_post_thumbnail_url\(\)\); \?>", '{{ urlencode($post->thumbnail_url) }}'),
    (r"<\?php echo urlencode\('https://www\.linkedin\.com/shareArticle\?mini=true&url=' \. get_permalink\(\) \. '&title=' \. get_the_title\(\)\); \?>",
     "{{ urlencode('https://www.linkedin.com/shareArticle?mini=true&url='.$post->url.'&title='.$post->title) }}"),
    (r"<\?php echo urlencode\(get_the_title\(\) \. ' ' \. get_permalink\(\)\); \?>", "{{ urlencode($post->title.' '.$post->url) }}"),
    FB,
    (r"<\?php echo urlencode\('https://www\.facebook\.com/sharer\.php\?u=' \. get_permalink\(\)\); \?>",
     "{{ urlencode('https://www.facebook.com/sharer.php?u='.$post->url) }}"),
    (r"<\?php endwhile; \?>", '@endforeach'),
    (r"<\?php\s*echo paginate_links\(\);\s*\?>", '{!! $pagination !!}'),
    (r"<\?php else : \?>", '@else'),
    (r"<p><\?php __\('No Blogs'\); \?></p>", '<p></p>'),
    (r"<\?php endif; \?>", '@endif'),
], 'archive.php')
write('pages/archive.blade.php', check(common(t), 'archive.php'))
print('OK')
