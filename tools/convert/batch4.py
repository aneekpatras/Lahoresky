"""Batch 4 converter: page.php (default), thanku-page.php, live-lahore-sky.php, privacy.php, location.php -> Blade.
Run:  python -I tools/convert/batch4.py <theme_dir> <project_dir>
"""
import re
import sys
from pathlib import Path

sys.path.insert(0, str(Path(__file__).resolve().parent))
from wpconv import *  # noqa: F401,F403

BREADCRUMBS = re.compile(r"<\?php if\s*\(\s*function_exists\(\s*'aioseo_breadcrumbs'\s*\)\s*\)\s*aioseo_breadcrumbs\(\);\s*\?>\n?")  # prints nothing on live
TITLE = '<?php the_title(); ?>'


def sub(pat, rep, text, label, flags=re.S):
    out, n = re.subn(pat, lambda m: rep, text, flags=flags)
    if n == 0:
        raise SystemExit(f'[{label}] pattern not found: {pat[:70]}')
    return out


def default_shell(text):
    """page.php has no "Template Name" header: plain get_header()."""
    text = sub(r"^<\?php\s*/\*\*.*?\*/\s*get_header\(\); \?>\n", "@extends('layouts.app')\n\n@section('content')\n", text, 'page.php')
    return sub(r"<\?php\s*get_footer\(\);?.*\Z", '@endsection\n', text, 'page.php')


# ---------------------------------------------------------------- page.php (default template, e.g. why-choose-us)
pg = default_shell(read(THEME / 'page.php'))
pg = sub(r"<\?php\s*while \(have_posts\(\)\) :.*?\?>", '', pg, 'page.php')
pg = sub(r"<\?php\s*// End of the loop content.*?\?>", '', pg, 'page.php')
pg = replace_once(pg, TITLE, '{!! $pageHeading !!}', 'page.php')
pg = replace_once(pg, '<?php the_content(); ?>', '{!! $contentHtml !!}', 'page.php')
write('pages/default.blade.php', check(common(pg), 'page.php'))

# ---------------------------------------------------------------- privacy.php / location.php
for src, view in [('privacy.php', 'privacy'), ('location.php', 'location')]:
    t = page_shell(read(THEME / src), src)
    t = sub(BREADCRUMBS.pattern, '', t, src)
    if TITLE in t:
        t = replace_once(t, TITLE, '{!! $pageHeading !!}', src)
    write(f'pages/{view}.blade.php', check(common(t), src))

# ---------------------------------------------------------------- thanku-page.php
t = page_shell(read(THEME / 'thanku-page.php'), 'thanku-page.php')
t = sub(r"<!-- Event snippet for Submit lead form conversion page -->\s*<script>\s*gtag\('event', 'conversion'.*?</script>\n?",
        "@include('partials.tracking.ads-conversion')\n", t, 'thank-you conversion')
write('pages/thank-you.blade.php', check(common(t), 'thanku-page.php'))

# ---------------------------------------------------------------- live-lahore-sky.php
t = page_shell(read(THEME / 'live-lahore-sky.php'), 'live-lahore-sky.php')
t = replace_once(t, "<?php echo esc_html(get_option('live_video', '')); ?>", "{{ $legacy->option('live_video', '') }}", 'live video')
blocks = [b.group(0) for b in re.finditer(r'<\?php.*?\?>', t, re.S) if "'value' => 'construction'" in b.group(0)]
assert len(blocks) == 2, f'expected 2 construction slider loops, found {len(blocks)}'
desktop = ("@foreach ($constructionSliders as $s)\n"
           '<div class="swiper-slide mobile-image-slider"><img src="{{ $s->image }}" /></div>\n'
           "@endforeach\n")
mobile = ("@foreach ($constructionSliders as $s)\n@if ($s->image_mobile !== '')\n"
          '<div class="swiper-slide mobile-image-slider">@if ($s->link_mobile !== \'\')<a href="{{ $s->link_mobile }}">@endif'
          '<img class="" src="{{ $s->image_mobile }}" />@if ($s->link_mobile !== \'\')</a>@endif</div>\n'
          "@endif\n@endforeach\n")
t = t.replace(blocks[0], desktop, 1).replace(blocks[1], mobile, 1)
write('pages/live-lahore-sky.blade.php', check(common(t), 'live-lahore-sky.php'))
print('OK')
