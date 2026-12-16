"""Compare the SEO tags in <head> (title, robots, description, keywords, canonical, shortlink, og:*, twitter:*) of every
saved live page in reference/html with the local page. htmldiff.py only compares <body>, so this covers the head.
python -I tools/snapshot/headcheck.py [localBase=http://127.0.0.1:8000] [refDir=reference/html]"""
import os, re, sys, urllib.error, urllib.request

base = sys.argv[1] if len(sys.argv) > 1 else 'http://127.0.0.1:8000'
ref_dir = sys.argv[2] if len(sys.argv) > 2 else 'reference/html'
LIVE = 'https://lahoresky.com.pk'
TAG = re.compile(r"""<title>[^<]*</title>|<meta\s+(?:name|property)=['"](?:robots|description|keywords|og:[^'"]+|twitter:[^'"]+)['"][^>]*>"""
                 r"""|<link\s+rel=['"](?:canonical|shortlink)['"][^>]*>""", re.I)


class NoRedirect(urllib.request.HTTPRedirectHandler):
    def redirect_request(self, *a, **k):
        return None


opener = urllib.request.build_opener(NoRedirect)


def head_tags(html):
    head = html[:html.find('<body')] if '<body' in html else html
    return [re.sub(r'\s+', ' ', t.strip()) for t in TAG.findall(head)]


def path_for(name):
    if name == 'home':
        return '/'
    if name.startswith('home__s-'):
        return '/?s=' + name[len('home__s-'):]
    return '/' + name.replace('__', '/') + '/'


ok = bad = 0
for f in sorted(os.listdir(ref_dir)):
    if not f.endswith('.html'):
        continue
    path = path_for(f[:-5])
    live = head_tags(open(os.path.join(ref_dir, f), encoding='utf-8').read())
    try:
        resp = opener.open(base + path)
        status, html = resp.status, resp.read().decode('utf-8')
    except urllib.error.HTTPError as e:
        status, html = e.code, e.read().decode('utf-8', 'replace')
    ours = head_tags(html.replace(base, LIVE))
    if live == ours:
        ok += 1
        continue
    bad += 1
    print(f'--- {path} (local {status})')
    for t in live:
        if t not in ours:
            print('  live only :', t[:200])
    for t in ours:
        if t not in live:
            print('  local only:', t[:200])
    if sorted(live) == sorted(ours):
        print('  (same tags, different order)')
print(f'{ok} identical, {bad} different')
