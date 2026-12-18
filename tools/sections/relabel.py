"""
Gives the page sections clear admin labels (Step 7.3 polish). Reads the converted views, works out what each
section is from where it sits (hero, heading, list item, card, button, image, link...) and rewrites only
"group_label" and "label" in database/data/page-sections/{slug}.json. Keys and values are never changed.

  python -I tools/sections/relabel.py            (all pages)
"""
import json
import re
import sys
from pathlib import Path

sys.path.insert(0, str(Path(__file__).resolve().parent))
from convert import Node, parse  # noqa: E402

PAGES = {'lahore-sky-project': 'lahore-sky-project', 'it-park': 'it-park', 'hotel-appartments': 'hotel-appartments',
         'dfo-mall': 'dfo-mall', 'food-court': 'food-court', 'studio-and-1-bedroom-apartments': 'sky-terraces',
         'residential-appartments': 'residential-appartments', 'home-page': 'front-page', 'about-us': 'about-us',
         'privacy-policy': 'privacy', 'lahore-sky-live': 'live-lahore-sky'}
CALL = re.compile(r"\{!! \$sec->(text|attr|rich|url)\('([^']+)'\) !!\}")
HEAD = {'h1', 'h2', 'h3', 'h4', 'h5', 'h6'}
SMALL = {'IT', 'DFO', 'MOU', 'OZ', 'ROI', 'FAQ', 'FAQS', 'LS', 'PDF', '24/7', 'MALL', 'PARK'}
KEEP_UPPER = {'IT', 'DFO', 'MOU', 'OZ', 'ROI', 'FAQ', 'FAQS', 'LS', 'PDF', '24/7'}


def nice(text, limit=48):
    text = re.sub(r'\s+', ' ', re.sub(r'<[^>]+>', ' ', text)).strip(' :-–')
    text = re.sub(r'&[#\w]+;', lambda m: {'&amp;': '&', '&#8217;': "'", '&rsquo;': "'", '&nbsp;': ' '}.get(m.group(0), ''), text)
    if sum(c.isupper() for c in text) > 0.7 * max(1, sum(c.isalpha() for c in text)):
        small = {'of', 'the', 'in', 'and', 'for', 'to', 'a', 'an', 'at', 'on', 'with', 'by', 'or'}

        def word(w, first):
            parts = []
            for part in w.split('-'):
                if part.upper() in KEEP_UPPER:
                    parts.append(part.upper())
                elif part.lower() in small and not first:
                    parts.append(part.lower())
                else:
                    parts.append(part[:1].upper() + part[1:].lower())
            return '-'.join(parts)
        text = ' '.join(word(w, i == 0) for i, w in enumerate(text.split(' ')))
    if len(text) > limit:
        text = text[:limit].rsplit(' ', 1)[0] + '…'
    return text


class Labeler:
    def __init__(self, src):
        self.src = src
        start = re.search(r"@section\('content'\)\n", src).end()
        self.root = parse(src, start, src.rindex('@endsection'))
        self.parents = {}
        self.index(self.root)

    def index(self, node):
        for c in node.children:
            if isinstance(c, Node):
                self.parents[id(c)] = node
                self.index(c)

    def deepest(self, pos, node=None):
        node = node or self.root
        for c in node.children:
            if isinstance(c, Node) and c.start <= pos < (c.end or c.start):
                return self.deepest(pos, c)
        return node

    def chain(self, node):
        out = []
        while node is not None and node.tag != '#root':
            out.append(node)
            node = self.parents.get(id(node))
        return out

    def text(self, node):
        return re.sub(r'\s+', ' ', re.sub(r'<[^>]+>|\{!!.*?!!\}', ' ', self.src[node.inner_start:node.inner_end or node.inner_start])).strip()

    def has_head(self, node):
        return any(isinstance(c, Node) and (c.tag in HEAD or self.has_head(c)) for c in node.children if isinstance(c, Node) and c.tag not in ('ul', 'ol'))

    def repeated(self, node):
        """A box that has at least one sibling of the same tag and class that also holds a heading (a card)."""
        parent = self.parents.get(id(node))
        if parent is None or parent.tag == '#root':
            return False
        same = [c for c in parent.children if isinstance(c, Node) and c.tag == node.tag and self.classes(c) == self.classes(node) and self.has_head(c)]
        return len(same) >= 2

    def classes(self, node):
        if not hasattr(node, 'open_tag'):
            return ''
        m = re.search(r'class="([^"]*)"', self.src[node.open_tag[0]:node.open_tag[1]])
        return m.group(1) if m else ''


def relabel(slug, view):
    src = Path('resources/views/pages/%s.blade.php' % view).read_text(encoding='utf-8')
    rows = json.loads(Path('database/data/page-sections/%s.json' % slug).read_text(encoding='utf-8'))
    by_key = {r['key']: r for r in rows}
    values = {r['key']: r['value'] for r in rows}
    lab = Labeler(src)
    blocks = [c for c in lab.root.children if isinstance(c, Node) and c.tag in ('section', 'div', 'main', 'header', 'footer', 'article')]
    state = {}
    for m in CALL.finditer(src):
        call, key = m.group(1), m.group(2)
        bno = int(key[1:3])
        st = state.setdefault(bno, {'heads': 0, 'paras': 0, 'texts': 0, 'imgs': 0, 'links': 0, 'buttons': 0,
                                     'lists': [], 'cards': [], 'img_of': {}, 'link_of': {}, 'card_counts': {}})
        node = lab.deepest(m.start())
        chain = lab.chain(node)
        in_tag = hasattr(node, 'open_tag') and node.open_tag[0] <= m.start() < node.open_tag[1]
        tags = [n.tag for n in chain]
        cls = ' '.join(lab.classes(n) for n in chain)
        side = ' (mobile)' if 'mobile' in cls else (' (desktop)' if 'desktop' in cls else '')
        # a "card": a repeated box below the block heading that has its own heading
        card = None
        for n in chain[1:] if not in_tag else chain:
            if n.tag in ('div', 'li', 'article') and lab.has_head(n) and lab.repeated(n):
                card = n
                break
        cno = None
        if card is not None:
            if id(card) not in [id(c) for c in st['cards']]:
                st['cards'].append(card)
            cno = [id(c) for c in st['cards']].index(id(card)) + 1
        prefix = 'Item %d ' % cno if cno else ''

        if call == 'url' and in_tag and node.tag in ('img', 'source'):
            st['imgs'] += 1
            n = st['imgs']
            st['img_of'][key] = n
            what = 'Image (small screens)' if node.tag == 'source' else 'Image'
            label = (prefix + 'image' if cno else ('Banner image' if bno == 1 and n <= 2 else what + ' %d' % n)) + side
            if node.tag == 'source' and not cno:
                label = ('Banner image' if bno == 1 else 'Image %d' % n) + ' (small screens)'
        elif call == 'attr':
            base = key.rsplit('-alt', 1)[0]
            ref = by_key.get(base, {}).get('label', 'Image')
            label = ref + ' – alt text'
        elif call == 'url' and in_tag and node.tag == 'iframe':
            label = 'YouTube video (embed address)'
        elif call == 'url':
            st['links'] += 1
            label = (prefix + 'link address') if cno else 'Link %d address' % st['links']
            st['link_of'][id(node)] = label.replace(' address', '')
        else:  # element text
            el = next((n for n in chain if n.tag not in ('strong', 'b', 'em', 'i', 'span', 'small', 'u')), node)
            plain = re.sub(r'&[#\w]+;', 'x', values[key])
            bold = any(n.tag in ('strong', 'b') for n in chain[:chain.index(el)]) if el in chain else False
            if len(plain.strip()) <= 2 and not re.search(r'[A-Za-z0-9]', values[key].replace('&times;', '')):
                label = 'Symbol "%s" (decoration)' % ('×' if 'times' in values[key] else values[key].strip())
            elif el.tag == 'p' and bold and not cno:
                st['heads'] += 1
                label = 'Subheading %d' % max(1, st['heads'] - 1) if st['heads'] > 1 else 'Heading'
            elif el.tag in HEAD:
                if cno:
                    label = prefix + 'title'
                else:
                    st['heads'] += 1
                    label = ('Hero heading' if bno == 1 else 'Heading') if st['heads'] == 1 else 'Subheading %d' % (st['heads'] - 1)
            elif el.tag == 'li':
                lst = next((n for n in chain if n.tag in ('ul', 'ol')), None)
                if lst is not None and id(lst) not in [id(x) for x in st['lists']]:
                    st['lists'].append(lst)
                lno = [id(x) for x in st['lists']].index(id(lst)) + 1 if lst is not None else 1
                items = [c for c in lst.children if isinstance(c, Node) and c.tag == 'li'] if lst is not None else []
                ino = next((i + 1 for i, c in enumerate(items) if c.start <= m.start() < (c.end or c.start)), 1)
                label = (prefix if cno else ('List %d: ' % lno if lno > 1 or len(st['lists']) > 1 else 'List: ')) + 'point %d' % ino
                label = label.replace('Item %d point' % (cno or 0), 'Item %d: point' % (cno or 0))
            elif el.tag == 'button':
                st['buttons'] += 1
                label = 'Button %d text' % st['buttons']
            elif el.tag == 'a':
                lbl = st['link_of'].get(id(el))
                if not lbl:
                    st['links'] += 1
                    lbl = (prefix + 'link') if cno else 'Link %d' % st['links']
                    st['link_of'][id(el)] = lbl
                label = lbl + ' text'
            elif el.tag == 'p' or el.tag in ('div', 'td', 'label', 'figcaption'):
                if cno:
                    st['card_counts'][cno] = st['card_counts'].get(cno, 0) + 1
                    k = st['card_counts'][cno]
                    label = prefix + ('text' if k == 1 else 'text %d' % k)
                else:
                    st['paras'] += 1
                    label = 'Paragraph %d' % st['paras']
            else:
                st['texts'] += 1
                label = (prefix + 'text') if cno else 'Text %d' % st['texts']
        by_key[key]['label'] = label[0].upper() + label[1:]

    # block names: the block's first heading, else a role; numbered 1, 2, 3... in page order
    shown = 0
    for i, block in enumerate(blocks, 1):
        keys = [k for k in by_key if int(k[1:3]) == i]
        if not keys:
            continue
        head = next((k for k in keys if by_key[k]['label'] in ('Hero heading', 'Heading')), None)
        if head:
            name = nice(values[head])
        elif all(by_key[k]['type'] in ('image', 'attr') for k in keys):
            name = 'Banner' if i == 1 else ('Gallery' if len(keys) > 4 else 'Image')
        else:
            first = next((k for k in keys if by_key[k]['type'] in ('text', 'rich')), keys[0])
            name = nice(values[first], 40)
        name = ('Hero: ' if shown == 0 and not name.startswith('Banner') else '') + name
        shown += 1
        for k in keys:
            by_key[k]['group_label'] = '%d. %s' % (shown, name)

    Path('database/data/page-sections/%s.json' % slug).write_text(json.dumps(rows, ensure_ascii=False, indent=1) + '\n',
                                                                    encoding='utf-8', newline='\n')
    return rows


if __name__ == '__main__':
    only = sys.argv[1:] or list(PAGES)
    for slug in only:
        rows = relabel(slug, PAGES[slug])
        groups = []
        for r in rows:
            if r['group_label'] not in groups:
                groups.append(r['group_label'])
        print(slug, len(rows), 'sections,', len(groups), 'groups')
