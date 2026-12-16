"""Full local HTML sweep: fetch every URL (saved live pages in reference/html + every /sitemap.xml URL) from the local
server and compare it byte for byte with a saved local baseline. Proves that a change (e.g. an admin resource, or a
save in the admin) caused 0 differences in the rendered HTML.
  python -I tools/snapshot/sweep.py baseline [localBase]   -> writes comparison/sweep/*.html
  python -I tools/snapshot/sweep.py compare  [localBase]   -> lists URLs whose HTML or status differs
"""
import difflib, os, re, sys, urllib.error, urllib.request

mode = sys.argv[1]
base = sys.argv[2] if len(sys.argv) > 2 else 'http://127.0.0.1:8000'
out = os.path.join('comparison', 'sweep')
os.makedirs(out, exist_ok=True)


class NoRedirect(urllib.request.HTTPRedirectHandler):
    def redirect_request(self, *a, **k):
        return None


opener = urllib.request.build_opener(NoRedirect)


def fetch(path):
    try:
        r = opener.open(base + path)
        return r.status, r.read().decode('utf-8', 'replace')
    except urllib.error.HTTPError as e:
        return e.code, e.read().decode('utf-8', 'replace')


paths = set()
for f in os.listdir('reference/html'):
    if f.endswith('.html'):
        n = f[:-5]
        paths.add('/' if n == 'home' else ('/?s=' + n[8:] if n.startswith('home__s-') else '/' + n.replace('__', '/') + '/'))
_, sm = fetch('/sitemap.xml')
paths |= {re.sub(r'^https?://[^/]+', '', u) for u in re.findall(r'<loc>([^<]+)</loc>', sm)}
paths |= {'/sitemap.xml', '/robots.txt'}

from concurrent.futures import ThreadPoolExecutor  # noqa: E402
with ThreadPoolExecutor(4) as pool:  # use with PHP_CLI_SERVER_WORKERS=4 on "php artisan serve"
    pages = dict(zip(sorted(paths), pool.map(fetch, sorted(paths))))

diffs = 0
for p in sorted(paths):
    status, html = pages[p]
    name = (re.sub(r'[^a-z0-9]+', '_', p.strip('/').lower()) or 'home') + '.html'
    file = os.path.join(out, name)
    # the server address differs between runs (ports): store it as a fixed token
    # (plain, JSON-escaped and URL-encoded forms, e.g. 127.0.0.1%3A8001 inside share links)
    body = f'<!-- status {status} -->\n' + re.sub(r'127\.0\.0\.1(?::|%3A|%253A)\d+', 'SITEHOST', html)
    if mode == 'baseline':
        open(file, 'w', encoding='utf-8', newline='').write(body)
        continue
    old = open(file, encoding='utf-8', newline='').read() if os.path.exists(file) else ''
    if old != body:
        diffs += 1
        print(f'--- {p}')
        for line in list(difflib.unified_diff(old.splitlines(), body.splitlines(), lineterm='', n=0))[2:12]:
            print('   ', line[:200])
print(f'{len(paths)} URLs', 'saved' if mode == 'baseline' else f'compared: {diffs} with differences')
