"""
One-shot converter (Step 7.3): turns the hard-coded texts, images, links and videos of a page view into named
page sections. Writes database/data/page-sections/{slug}.json (the first fill, values exactly as in the view) and
rewrites the view so each value is printed by App\\Support\\Site\\PageSections in the same place.

  python -I tools/sections/convert.py resources/views/pages/it-park.blade.php it-park

Run once per view; the view is then the source of the markup and the database the source of the words.
Skipped (stay hard-coded): <script>/<style>/<svg>, anything holding Blade code, tel:/mailto:/# links,
background images in style attributes, and values that would not print back byte-identically.
"""
import html
import json
import re
import sys
from pathlib import Path

INLINE = {'strong', 'b', 'em', 'i', 'u', 'br', 'span', 'a', 'sup', 'sub', 'small'}
VOID = {'img', 'source', 'br', 'input', 'meta', 'link', 'hr', 'wbr', 'col', 'area', 'embed', 'param', 'track'}
SKIP = {'script', 'style', 'svg', 'textarea', 'select', 'option', 'noscript', 'head', 'form'}
LABELS = {'h1': 'Heading', 'h2': 'Heading', 'h3': 'Heading', 'h4': 'Heading', 'h5': 'Heading', 'h6': 'Heading',
          'p': 'Paragraph', 'li': 'List item', 'button': 'Button text', 'a': 'Link text', 'span': 'Text',
          'td': 'Table cell', 'th': 'Table heading', 'label': 'Label', 'figcaption': 'Caption', 'strong': 'Bold text'}
TOKEN = re.compile(r"""\{\{--.*?--\}\}|<!--.*?-->|<(?:[^>"'{]|"[^"]*"|'[^']*'|\{\{.*?\}\}|\{!!.*?!!\}|\{)*>""", re.S)
BLADE = re.compile(r"\{\{|\{!!|(?:^|\s)@[a-z]+", re.M)
ENTITY = re.compile(r"&(?:#\d+|#x[0-9a-fA-F]+|[A-Za-z][A-Za-z0-9]*);")
ATTR = re.compile(r'(\s)([a-zA-Z_:][a-zA-Z0-9_:.-]*)="([^"]*)"')
THEME = 'wp-content/themes/generatepress_child'


class Node:
    def __init__(self, tag, start, inner_start, parent):
        self.tag, self.start, self.inner_start, self.parent = tag, start, inner_start, parent
        self.inner_end = self.end = None
        self.children = []  # Node or (start, end) text spans


def parse(src, lo, hi):
    root = Node('#root', lo, lo, None)
    root.inner_end = root.end = hi
    cur, pos = root, lo
    for m in TOKEN.finditer(src, lo, hi):
        if m.start() > pos:
            cur.children.append((pos, m.start()))
        tok = m.group(0)
        pos = m.end()
        if tok.startswith('<!--') or tok.startswith('{{--'):
            continue
        tm = re.match(r'<(/?)([a-zA-Z][a-zA-Z0-9-]*)', tok)
        if not tm:
            cur.children.append((m.start(), m.end()))
            continue
        closing, tag = tm.group(1) == '/', tm.group(2).lower()
        if closing:
            n = cur
            while n is not root and n.tag != tag:
                n = n.parent
            if n is root:
                continue  # stray closing tag
            while cur is not n:  # implicitly closed
                cur.inner_end = cur.end = m.start()
                cur = cur.parent
            n.inner_end, n.end = m.start(), m.end()
            cur = n.parent
            continue
        node = Node(tag, m.start(), m.end(), cur)
        node.open_tag = (m.start(), m.end())
        cur.children.append(node)
        if tag in VOID or tok.endswith('/>'):
            node.inner_end = node.end = m.end()
        else:
            cur = node
    if pos < hi:
        cur.children.append((pos, hi))
    return root


def php_e(s, quotes=True):
    s = s.replace('&', '&amp;').replace('<', '&lt;').replace('>', '&gt;')
    return s.replace('"', '&quot;').replace("'", '&#039;') if quotes else s


def text_ok(s):
    return '<' not in s and '>' not in s and all(ENTITY.match(s, i) for i in [m.start() for m in re.finditer('&', s)])


class Converter:
    def __init__(self, src, slug):
        self.src, self.slug = src, slug
        self.edits = []  # (start, end, replacement)
        self.rows = []
        self.group = 0
        self.group_label = ''
        self.counts = {}

    def key(self, kind):
        n = self.counts.get((self.group, kind), 0) + 1
        self.counts[(self.group, kind)] = n
        return 'b%02d.%s%d' % (self.group, kind, n)

    def add(self, kind, type_, label, value, start, end, call, key=None):
        key = key or self.key(kind)
        self.rows.append({'key': key, 'type': type_, 'group_label': self.group_label, 'label': label,
                          'sort': len(self.rows) + 1, 'value': value})
        self.edits.append((start, end, "{!! $sec->%s('%s') !!}" % (call, key)))
        return key

    def text_of(self, node):
        s = re.sub(r'<[^>]+>', ' ', self.src[node.inner_start:node.inner_end])
        return re.sub(r'\s+', ' ', html.unescape(s)).strip()

    # ---- url attributes -------------------------------------------------------------------------------------
    def url_value(self, raw):
        v = raw.replace('{{ $themeUri }}', '{site}/' + THEME)
        v = re.sub(r"\{\{ url\('/'\) \}\}", '{site}', v)
        v = re.sub(r"\{\{ (?:url|wp_url)\('(/[^']*)'\) \}\}", lambda m: '{site}' + m.group(1), v)
        if BLADE.search(v) or '{{' in v or '@' in v:
            return None
        literal = v.replace('{site}', '')
        if php_e(html.unescape(literal)) != literal:
            return None
        return html.unescape(v)

    def attributes(self, node):
        if not hasattr(node, 'open_tag'):
            return
        s, e = node.open_tag
        tag = self.src[s:e]
        attrs = {m.group(2).lower(): m for m in ATTR.finditer(tag)}
        def edit(name, kind, type_, label, value, call):
            m = attrs[name]
            self.add(kind, type_, label, value, s + m.start(3), s + m.end(3), call)
        if node.tag == 'img' and 'src' in attrs:
            v = self.url_value(attrs['src'].group(3))
            if v and not v.startswith('data:'):
                edit('src', 'img', 'image', 'Image', v, 'url')
                alt = attrs.get('alt')
                if alt and alt.group(3).strip() and not BLADE.search(alt.group(3)) and text_ok(alt.group(3)) and '"' not in alt.group(3):
                    self.add('alt', 'attr', 'Image alt text', alt.group(3), s + alt.start(3), s + alt.end(3), 'attr',
                             key=self.rows[-1]['key'] + '-alt')
        elif node.tag == 'source' and 'srcset' in attrs:
            raw = attrs['srcset'].group(3)
            v = self.url_value(raw)
            if v and ' ' not in v.strip() and ',' not in v:
                edit('srcset', 'img', 'image', 'Image (small screens)', v, 'url')
        elif node.tag == 'a' and 'href' in attrs:
            v = self.url_value(attrs['href'].group(3))
            if v and v.strip() not in ('', '#') and not re.match(r'(?i)(tel|mailto|javascript):', v):
                edit('href', 'link', 'url', 'Link address', v, 'url')
        elif node.tag == 'iframe' and 'src' in attrs:
            v = self.url_value(attrs['src'].group(3))
            if v and re.match(r'https://www\.youtube(-nocookie)?\.com/embed/', v):
                edit('src', 'video', 'video', 'YouTube video', v, 'url')

    # ---- text ------------------------------------------------------------------------------------------------
    def inline_only(self, node):
        for c in node.children:
            if isinstance(c, Node):
                if c.tag not in INLINE or not self.inline_only(c):
                    return False
        return True

    def has_decor(self, node):
        """An empty element (icon) anywhere inside, other than <br>."""
        for c in node.children:
            if isinstance(c, Node) and c.tag != 'br':
                if not self.has_text(self.src[c.inner_start:c.inner_end or c.inner_start]) or self.has_decor(c):
                    return True
        return False

    def has_text(self, s):
        return re.sub(r'&nbsp;|&#160;|\s', '', s) != ''

    def section_text(self, node, start, end):
        raw = self.src[start:end]
        lead = len(raw) - len(raw.lstrip())
        trail = len(raw) - len(raw.rstrip())
        a, b = start + lead, end - trail
        value = self.src[a:b]
        if not self.has_text(value) or BLADE.search(value):
            return
        label = LABELS.get(node.tag, 'Text')
        if '<' in value:
            if self.rich_ok(value):
                self.add('text', 'rich', label + ' (formatted)', value, a, b, 'rich')
        elif text_ok(value):
            self.add('text', 'text', label, value, a, b, 'text')

    def rich_ok(self, value):
        for m in re.finditer(r'<(/?)([a-zA-Z0-9]+)([^>]*)>', value):
            if m.group(2).lower() not in INLINE:
                return False
            for am in re.finditer(r'([a-zA-Z-]+)(?:="([^"]*)")?', m.group(3)):
                name, val = am.group(1).lower(), am.group(2) or ''
                if name not in ('class', 'style', 'href', 'target', 'rel', 'title', 'aria-level'):
                    return False
                if name == 'style' and re.search(r'[()\\]', val):
                    return False
                if name == 'href' and not re.match(r'(/(?!/)|#|https?://)', val):
                    return False
        rest = re.sub(r'<[^>]+>', '', value)
        return text_ok(rest)

    def visit(self, node):
        if node.tag in SKIP:
            return
        self.attributes(node)
        if node.tag == '#root':
            pass
        inner = self.src[node.inner_start:node.inner_end] if node.inner_end is not None else ''
        if node.tag not in VOID and node.tag != '#root' and node.children and self.inline_only(node) and self.has_text(inner) \
                and not BLADE.search(inner):
            elems = [c for c in node.children if isinstance(c, Node)]
            texts = [c for c in node.children if not isinstance(c, Node) and self.has_text(self.src[c[0]:c[1]])]
            # empty elements such as icons (<i class="fas ..."></i>) stay fixed markup: only the words around them are edited
            if self.has_decor(node):
                for c in node.children:
                    if isinstance(c, Node):
                        if self.has_text(self.src[c.inner_start:c.inner_end or c.inner_start]):
                            self.visit(c)
                    elif self.has_text(self.src[c[0]:c[1]]):
                        self.section_text(node, c[0], c[1])
                return
            if len(elems) == 1 and not texts and elems[0].tag != 'br':
                self.visit(elems[0])
            else:
                self.section_text(node, node.inner_start, node.inner_end)
            return
        for c in node.children:
            if isinstance(c, Node):
                if node.tag == '#root' and c.tag in ('section', 'div', 'main', 'header', 'footer', 'article'):
                    self.group += 1
                    self.group_label = 'Block %d' % self.group
                    heading = self.first_heading(c)
                    if heading:
                        self.group_label += ': ' + heading[:80]
                self.visit(c)
            elif node.tag != '#root':
                s, e = c
                if self.has_text(self.src[s:e]) and not BLADE.search(self.src[s:e]):
                    self.section_text(node, s, e)

    def first_heading(self, node):
        stack = [node]
        while stack:
            n = stack.pop(0)
            if n.tag in ('h1', 'h2', 'h3', 'h4'):
                t = self.text_of(n)
                if t:
                    return t
            stack.extend(c for c in n.children if isinstance(c, Node) and c.tag not in SKIP)
        return ''


def main():
    view, slug = Path(sys.argv[1]), sys.argv[2]
    with open(view, encoding='utf-8', newline='') as f:
        src = f.read()
    m = re.search(r"@section\('content'\)\n", src)
    end = src.rindex('@endsection')
    conv = Converter(src, slug)
    conv.visit(parse(src, m.end(), end))
    out, last = [], 0
    for s, e, rep in sorted(conv.edits, key=lambda x: x[0]):
        assert s >= last, (s, last)
        out.append(src[last:s] + rep)
        last = e
    out.append(src[last:])
    view.write_text(''.join(out), encoding='utf-8', newline='')
    target = Path('database/data/page-sections') / (slug + '.json')
    target.parent.mkdir(parents=True, exist_ok=True)
    target.write_text(json.dumps(conv.rows, ensure_ascii=False, indent=1) + '\n', encoding='utf-8', newline='\n')
    types = {}
    for r in conv.rows:
        types[r['type']] = types.get(r['type'], 0) + 1
    print(slug, len(conv.rows), 'sections', types, 'groups', conv.group)


if __name__ == '__main__':
    main()
