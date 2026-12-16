"""Compare local page HTML with the captured live HTML, token by token (whitespace-normalised).
python -I tools/snapshot/htmldiff.py <localUrl> <referenceHtmlFile> [maxDiffs]"""
import difflib, re, sys, urllib.error, urllib.parse, urllib.request
local_url, ref_file = sys.argv[1], sys.argv[2]
maxd = int(sys.argv[3]) if len(sys.argv) > 3 else 8
base = re.match(r'https?://[^/]+', local_url).group(0)
try:
    raw = urllib.request.urlopen(local_url).read()
except urllib.error.HTTPError as e:  # error pages (404/410) are compared too; the status is shown
    print(f'local status {e.code}')
    raw = e.read()
ours = raw.decode('utf-8').replace(base, 'https://lahoresky.com.pk').replace(urllib.parse.quote(base, safe=''), 'https%3A%2F%2Flahoresky.com.pk')
live = open(ref_file, encoding='utf-8').read()
def toks(s):
    s = s[s.index('<body'):]
    return [t for t in re.split(r'(<[^>]+>)', re.sub(r'\s+', ' ', s)) if t.strip()]
a, b = toks(live), toks(ours)
ops = [o for o in difflib.SequenceMatcher(None, a, b, autojunk=False).get_opcodes() if o[0] != 'equal']
print(f'{len(a)} live tokens, {len(b)} local tokens, {len(ops)} differing runs')
for tag, i1, i2, j1, j2 in ops[:maxd]:
    print(f'--- {tag} live[{i1}:{i2}] local[{j1}:{j2}]')
    print('  live :', ''.join(a[i1:i2])[:260])
    print('  local:', ''.join(b[j1:j2])[:260])
