"""Batch 3 converter: project and floor templates -> Blade.
Run:  python -I tools/convert/batch3.py <theme_dir> <project_dir>
"""
import re
import sys
from pathlib import Path

sys.path.insert(0, str(Path(__file__).resolve().parent))
from wpconv import *  # noqa: F401,F403

# theme template file -> view name
TEMPLATES = {
    'lahore-sky-project.php': 'lahore-sky-project',
    'dfo_mall.php': 'dfo-mall',
    'food_court.php': 'food-court',
    'it-park.php': 'it-park',
    'sky-terraces.php': 'sky-terraces',
    'residential_appartments.php': 'residential-appartments',
    'hotel_appartments.php': 'hotel-appartments',
}

for src, view in TEMPLATES.items():
    t = page_shell(read(THEME / src), src)
    t = re.sub(r"<\?php\s*\$upload_dir = wp_upload_dir\(\);\s*\?>", '', t)
    t = t.replace("<?php echo esc_url($upload_dir['baseurl']); ?>", "{{ url('/wp-content/uploads') }}")
    t = t.replace('<?php echo get_stylesheet_directory_uri(); ?>', '{{ $themeUri }}')
    t = t.replace('<?php echo site_url();?>', "{{ url('/') }}")
    t = t.replace(f'href="tel:{PHONE_PRIMARY_TEL}"', "href=\"tel:{{ config('site.contact.phone_primary_tel') }}\"")
    t = common(t)
    write(f'pages/{view}.blade.php', check(t, src))
print('OK')
