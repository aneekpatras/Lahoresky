"""Shared helpers for the theme-PHP -> Blade converters (batch1.py, batch2.py)."""
import re
import sys
from pathlib import Path

THEME = Path(sys.argv[1])
PROJ = Path(sys.argv[2])
VIEWS = PROJ / 'resources' / 'views'
THEME_URI = "<?php echo esc_url(get_stylesheet_directory_uri()); ?>"
LEAD_ENDPOINT = "{{ url('/leads/submit') }}"

# Contact values and IDs from the theme source live in private_literals.py (git-ignored; copy the .example file).
from private_literals import PHONE_PRIMARY_TEL, PHONE_SECONDARY_TEL, PHONE_SECONDARY_TEXT, META_PIXEL_ID  # noqa: E402
_d = lambda v: re.sub(r"\D", "", v)
# the old fixed checks: both phone numbers (digits, and the "92 315" spacing) and the Meta Pixel ID
PRIVATE_FORBIDDEN = [re.escape(_d(PHONE_SECONDARY_TEL)[2:]), re.escape(_d(PHONE_PRIMARY_TEL)[2:]),
                     _d(PHONE_SECONDARY_TEL)[:2] + r"\s?" + _d(PHONE_SECONDARY_TEL)[2:5], re.escape(META_PIXEL_ID)]


def read(p):
    return Path(p).read_text(encoding='utf-8')


def write(rel, text):
    out = VIEWS / rel
    out.parent.mkdir(parents=True, exist_ok=True)
    out.write_text(text, encoding='utf-8', newline='\n')
    print('wrote', out.relative_to(PROJ))


def replace_once(text, old, new, label):
    n = text.count(old)
    if n != 1:
        raise SystemExit(f'[{label}] expected exactly 1 occurrence, found {n}: {old[:80]!r}')
    return text.replace(old, new)


def common(text):
    text = text.replace(THEME_URI, '{{ $themeUri }}')
    text = re.sub(r'data-sitekey="6Ld[^"]+"', 'data-sitekey="{{ config(\'site.recaptcha.site_key\') }}"', text)
    text = text.replace("<?php echo admin_url('admin-ajax.php'); ?>", LEAD_ENDPOINT)
    text = text.replace("<?php echo esc_url(get_site_url(null, '/thank-you/')); ?>", "{{ wp_url('/thank-you/') }}")
    # internal absolute links/assets -> app URL (identical in production, local in dev)
    text = re.sub(r'https://lahoresky\.com\.pk/(wp-content/[^"\')\s?#]+)', r"{{ url('/\1') }}", text)
    text = re.sub(r'href="https://lahoresky\.com\.pk/([a-z0-9-]+/)"', lambda m: 'href="{{ wp_url(\'/' + m.group(1) + '\') }}"', text)
    return text


def check(text, label):
    problems = []
    if '<?' in text:
        problems.append('PHP tag left')
    for pat in [r'GTM-[A-Z0-9]+', r'AW-\d+', r'GT-[A-Z0-9]+', r'6Ld[0-9A-Za-z_-]{20,}',
                r'ipify', r'ipapi', r'unpkg\.com', r'tawk\.to/[0-9a-f]{10,}',
                r'[A-Za-z0-9._%+-]+@gmail\.com'] + PRIVATE_FORBIDDEN:
        if re.search(pat, text):
            problems.append('forbidden literal: ' + pat)
    if problems:
        raise SystemExit(f'[{label}] ' + '; '.join(problems))
    return text




def page_shell(text, label):
    """get_header() / get_footer() wrapper of a page template -> @extends / @section."""
    text, n1 = re.subn(r"^<\?php\s*/\*.*?Template Name:.*?\*/\s*get_header\(\);(?:\s*//[^\n]*)*\s*\?>\n",
                       "@extends('layouts.app')\n\n@section('content')\n", text, count=1, flags=re.S)
    text, n2 = re.subn(r"<\?php\s*get_footer\(\);?.*\Z", '@endsection\n', text, count=1, flags=re.S)
    if n1 != 1 or n2 != 1:
        raise SystemExit(f'[{label}] header/footer not converted ({n1}, {n2})')
    return text
