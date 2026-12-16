"""Batch 1 converter: GeneratePress child theme PHP -> Blade (layout parts + front page).

Reads the original theme (read-only) and the captured live HTML, writes resources/views/...
Run:  python -I tools/convert/batch1.py <theme_dir> <project_dir>
Fails loudly if any PHP tag, hard-coded tracking ID, phone number or geo-IP call survives.
"""
import re
import sys
from pathlib import Path

sys.path.insert(0, str(Path(__file__).resolve().parent))
from wpconv import *  # noqa: F401,F403  (THEME, PROJ, VIEWS, read, write, replace_once, common, check)

THEME = Path(sys.argv[1])
PROJ = Path(sys.argv[2])
VIEWS = PROJ / 'resources' / 'views'
REF_HOME = PROJ / 'reference' / 'html' / 'home.html'

THEME_URI = "<?php echo esc_url(get_stylesheet_directory_uri()); ?>"
LEAD_ENDPOINT = "{{ url('/leads/submit') }}"


# ---------------------------------------------------------------- legacy <head> blocks (from live HTML)
ref = read(REF_HOME)


def block_by_id(tag, ident):
    m = re.search(r'(<%s id="%s">.*?</%s>)' % (tag, re.escape(ident), tag), ref, re.S)
    if not m:
        raise SystemExit('missing block ' + ident)
    return m.group(1)


head_styles = '\n'.join(block_by_id('style', i) for i in [
    'wp-img-auto-sizes-contain-inline-css'])
mid_styles = '\n'.join(block_by_id('style', i) for i in [
    'wp-emoji-styles-inline-css', 'classic-theme-styles-inline-css', 'global-styles-inline-css'])
generate_inline = block_by_id('style', 'generate-style-inline-css')
elementor_lazy_style = re.search(r'(<style>\s*\.e-con\.e-parent:nth-of-type.*?</style>)', ref, re.S).group(1)
a11y = block_by_id('script', 'generate-a11y')
elementor_lazy_script = re.search(r'(<script>\s*\( \(\) => \{\s*const lazyloadRunObserver.*?</script>)', ref, re.S).group(1)
menu_before = block_by_id('script', 'generate-menu-js-before')

for label, chunk in [('head-styles', head_styles), ('mid', mid_styles), ('gen', generate_inline)]:
    if 'lahoresky.com.pk' in chunk:
        print(f'note: {label} contains live-domain URLs (kept verbatim)')

write('partials/legacy/wp-head-early.blade.php', '@verbatim\n' + head_styles + '\n@endverbatim\n')
write('partials/legacy/wp-head-core-styles.blade.php', '@verbatim\n' + mid_styles + '\n@endverbatim\n')
write('partials/legacy/wp-head-generate-inline.blade.php', '@verbatim\n' + generate_inline + '\n@endverbatim\n')
write('partials/legacy/wp-head-elementor-lazy.blade.php', '@verbatim\n' + elementor_lazy_style + '\n@endverbatim\n')
write('partials/legacy/wp-footer-core.blade.php',
      '@verbatim\n' + a11y + '\n' + elementor_lazy_script + '\n@endverbatim\n')
write('partials/legacy/wp-footer-generate-menu.blade.php', '@verbatim\n' + menu_before + '\n@endverbatim\n')

# ---------------------------------------------------------------- functions.php -> modals + lightbox
fn = read(THEME / 'functions.php')
m = re.search(r'function popup\(\) \{\n    \?>\n(.*?)\n    <\?php\n\}', fn, re.S)
modals = m.group(1)
modals = re.sub(r'data-sitekey="6Ld[^"]+"', 'data-sitekey="{{ config(\'site.recaptcha.site_key\') }}"', modals)
write('partials/modals.blade.php', check(common(modals), 'modals'))

m = re.search(r'function lightbox\(\)\n\{\n\?>\n(.*?)\n<\?php\n\}', fn, re.S)
write('partials/lightbox-scripts.blade.php', '@verbatim\n' + check(m.group(1), 'lightbox') + '\n@endverbatim\n')

m = re.search(r"function mobile_logo_home\(\)\n\{\n    if \(is_front_page\(\)\) \{\n    \?>\n(.*?)\n    <\?php\n    \}", fn, re.S)
write('partials/home-inline-style.blade.php', check(m.group(1), 'home-style'))

# ---------------------------------------------------------------- header.php (body part)
hdr = read(THEME / 'header.php')
body = hdr[hdr.index('<body <?php body_class(); ?>>') + len('<body <?php body_class(); ?>>'):]
body = re.sub(r'\s*<!-- Google Tag Manager \(noscript\) -->.*?<!-- End Google Tag Manager \(noscript\) -->',
              "\n\n    @include('partials.tracking.gtm-noscript')", body, flags=re.S)
for slug, extra in [('left-side', ''), ('right-side', ''), ('mobile-menu', '')]:
    body = re.sub(r"<\?php\s*wp_nav_menu\(array\(\s*'menu' => '%s',.*?\)\);\s*\?>" % slug,
                  "{!! $menus['%s'] !!}" % slug, body, count=1, flags=re.S)
body = body.replace('<?php the_custom_logo() ?>', '{!! $customLogo !!}')
write('partials/header.blade.php', check(common(body), 'header'))

# ---------------------------------------------------------------- social_links.php
soc = read(THEME / 'template-parts' / 'social_links.php')
soc = re.sub(r"<!--Start of Tawk\.to Script-->.*?<!--End of Tawk\.to Script-->",
             "@include('partials.tracking.tawk')", soc, flags=re.S)
soc = re.sub(r'https://api\.whatsapp\.com/send\?phone=\d+',
             "https://api.whatsapp.com/send?phone={{ config('site.contact.whatsapp') }}", soc)
write('partials/social-links.blade.php', check(common(soc), 'social-links'))

# ---------------------------------------------------------------- footer.php
ft = read(THEME / 'footer.php')
ft = replace_once(ft, '<?php\nwp_footer();\n?>\n', "@include('partials.wp-footer')\n", 'footer')
ft = replace_once(ft, '<a href="tel:<?php echo get_option("phone_number", \'\'); ?>"><?php echo get_option("phone_number", \'\'); ?></a>',
                  "<a href=\"tel:{{ config('site.contact.phone_primary_tel') }}\">{{ config('site.contact.phone_primary') }}</a>", 'footer')
ft = re.sub(re.escape(f'<a href="tel:{PHONE_SECONDARY_TEL}">&nbsp; {PHONE_SECONDARY_TEXT}</a>'),
            "<a href=\"tel:{{ config('site.contact.phone_secondary_tel') }}\">&nbsp; {{ config('site.contact.phone_secondary') }}</a>", ft)
ft = re.sub(r'\n\s*<!--<a href="tel:\+<\?php echo get_option\("phone_number1".*?-->', '', ft)
ft = replace_once(ft, '<a href="mailto:<?php echo get_option("email", \'\'); ?>"><?php echo get_option("email", \'\'); ?>',
                  "<a href=\"mailto:{{ config('site.contact.email') }}\">{{ config('site.contact.email') }}", 'footer')
ft = re.sub(r"<\?php\s*wp_nav_menu\(array\(\s*'menu' => 'quicklinks',.*?\)\);\s*\?>", "{!! $menus['quicklinks'] !!}", ft, flags=re.S)
ft = re.sub(r"<\?php echo get_option\('(facebook|instagram|youtube|linkedin|pinterest)_link', ''\); \?>",
            r"{{ $legacy->option('\1_link') }}", ft)
ft = replace_once(ft, "<?php get_template_part('template-parts/social_links', 'social-links'); ?>",
                  "@include('partials.social-links')", 'footer')
ft = replace_once(ft, '<script src="https://unpkg.com/libphonenumber-js/bundle/libphonenumber-js.min.js"></script>',
                  "<script src=\"{{ asset('vendor/libphonenumber-js/1.13.18/libphonenumber-js.min.js') }}\"></script>", 'footer')
# geo-IP lookup (ipify + ipapi.co) removed: prefill the configured dialing code instead
g_start = ft.index('    const dialingCodes = {')
g_end = ft.index("    document.getElementById('schedule-form')")
ft = ft[:g_start] + """    // Third-party geo-IP country lookup removed (privacy + speed); default dialing code from config.
    const dialingCode = @json(config('site.forms.default_dial_code'));

    if (phoneInput) {
        phoneInput.value = dialingCode + ' ';
        phoneInput.addEventListener('input', function() {
            if (!phoneInput.value.startsWith(dialingCode)) {
                phoneInput.value = dialingCode + ' ' + phoneInput.value.replace(dialingCode, '').trim();
            }
        });
    } else {
        console.warn('Phone input element not found.');
    }

""" + ft[g_end:]
ft = ft.replace('\n</body>\n\n</html>', '\n')
write('partials/footer.blade.php', check(common(ft), 'footer'))

# ---------------------------------------------------------------- frontpage.php
fp = read(THEME / 'frontpage.php')
fp = re.sub(r'^<\?php\s*/\*\s*Template Name: Front Page\s*\*/\s*get_header\(\);\s*\?>\n',
            "@extends('layouts.app')\n\n{{-- mobile_logo_home(): printed in wp_head on the front page only --}}\n@push('wp_head')\n@include('partials.home-inline-style')\n@endpush\n\n@section('content')\n", fp, flags=re.S)
php_blocks = list(re.finditer(r'<\?php.*?\?>', fp, re.S))
slider_blocks = [b for b in php_blocks if "'post_type' => 'slider'" in b.group(0)]
assert len(slider_blocks) == 2, len(slider_blocks)
desktop = ("@foreach ($homeSliders as $s)\n"
           '<div class="swiper-slide mobile-image-slider"><img src="{{ $s->image }}" /></div>@endforeach\n')
mobile = ("@foreach ($homeSliders as $s)\n@if ($s->image_mobile !== '')\n"
          '<div class="swiper-slide mobile-image-slider">@if ($s->link_mobile !== \'\')<a href="{{ $s->link_mobile }}">@endif'
          '<img class="" src="{{ $s->image_mobile }}" />@if ($s->link_mobile !== \'\')</a>@endif</div>@endif\n@endforeach\n')
fp = fp.replace(slider_blocks[0].group(0), desktop, 1).replace(slider_blocks[1].group(0), mobile, 1)

tb = next(b.group(0) for b in re.finditer(r'<\?php.*?\?>', fp, re.S) if "'post_type' => 'testimonials'" in b.group(0))
echoes = re.findall(r"echo '(.*?)';", tb, re.S)
prefix = ''.join(e for e in echoes[:echoes.index('<h1 class="testimonial-title">TESTIMONIALS</h1>') + 1])
testimonials = ("@foreach ($testimonials as $t)\n" + prefix +
                '<p class="testimonial-content" data-aos="fade-left">{!! $t->content !!}</p>'
                '<div class="author-name"><h5>{{ $t->client_name }}</h5>'
                "<p>{{ $t->designation === '' ? '' : ' - '.$t->designation }}</p></div></div>@endforeach\n")
fp = fp.replace(tb, testimonials, 1)

start = fp.index("    <?php\n    echo '<h1 class=\"m-blogs\">Lastest Posts</h1>'; ?>")
end = fp.index('<?php endif; ?>') + len('<?php endif; ?>')
latest = '''    <h1 class="m-blogs">Lastest Posts</h1>    <div class="col-lg-12 px-3 col-md-12">
        <div class="row">
@forelse ($latestPosts as $post)
                    <div class="col-lg-4 pb-4 col-md-6 full-card">
                        <div class="card">
                            <a href="{{ $post->url }}">{!! $post->thumbnail !!}</a>
                            <div class="card-body">
								<div class="card-content">
									<h2 class="card-title-custom pt-3">
										<a href="{{ $post->url }}">
											{!! $post->title !!}										</a>
									</h2>
									<p>{!! $post->excerpt_html !!}</p>
								</div>
                                <div class="d-flex items-justified-space-between mt-4">
                                    <!-- <p class="text-secondary   date-size ">{{ \\Illuminate\\Support\\Carbon::parse($post->date)->format('F d,Y') }}</p> -->
                                    <div class="text-end ">
                                        <a href="{{ $post->url }}" class="btn-color-blog">Read More
                                        </a>
                                    </div>
                                </div>
                            </div>

                        </div>
                    </div>

@empty
                <p></p>
@endforelse'''
# original markup between the query and the loop is "<div ...><div class="row">" -- keep structure from source
region = fp[start:end]
assert '<div class="col-lg-12 px-3 col-md-12">' in region
fp = fp[:start] + latest + fp[end:]
fp = fp.replace("<?php echo home_url('/why-choose-us/'); ?>", "{{ wp_url('/why-choose-us/') }}")
fp = re.sub(r"<\?php\s*get_footer\(\);.*?\?>\s*$", '@endsection\n', fp, flags=re.S)
write('pages/front-page.blade.php', check(common(fp), 'front-page'))
print('OK')
