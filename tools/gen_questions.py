#!/usr/bin/env python3
"""Build the AI Search Questions pages (/kb/questions/ hub + one page per question).

Usage: python3 tools/gen_questions.py

Content lives in content/questions/<slug>.json (one file per question, see ORDER below). Writes
content/pages/kb-questions*.html, the page images in theme/yroc/assets/img/questions/ (a branded header
image, also used as the share image, and a step-by-step graphic), and updates content/manifest.json and
content/seo.json. Checks the house rules and stops if they fail. Needs Pillow.
"""
import html
import json
import os
import re
import sys
import textwrap

sys.path.insert(0, 'tools')
from blocks import p, h, group, raw, details, pattern  # noqa: E402
from new_post import featured_image, FONTS, INK, GREEN, STEEL, ROOT  # noqa: E402

DATA = 'content/questions'
OUT = 'content/pages'
IMG = 'theme/yroc/assets/img/questions'
IMG_URL = '/wp-content/themes/yroc/assets/img/questions'
UPDATED = 'December 2026'

ORDER = [
    'get-recommended-by-chatgpt', 'show-up-in-google-ai-overviews', 'what-is-google-ai-mode', 'does-seo-still-matter',
    'how-chatgpt-chooses-businesses', 'check-if-ai-mentions-my-business', 'competitor-shows-up-in-ai',
    'how-long-ai-search-results', 'do-reviews-affect-ai-recommendations', 'what-is-llms-txt', 'does-schema-help-ai-search',
    'show-up-in-gemini', 'can-ai-search-bring-leads', 'seo-vs-aeo-vs-geo', 'write-content-ai-will-quote',
    'google-business-profile-ai-answers', 'should-i-block-ai-crawlers', 'ai-search-optimization-cost',
    'fix-wrong-information-in-ai', 'do-press-releases-help-ai-visibility',
]
# Hub groups (slug lists), so the hub reads as a library rather than a wall of links.
GROUPS = [
    ('Getting recommended', 'How AI picks businesses, and how to be one of them.',
     ['get-recommended-by-chatgpt', 'how-chatgpt-chooses-businesses', 'show-up-in-google-ai-overviews', 'what-is-google-ai-mode',
      'show-up-in-gemini', 'competitor-shows-up-in-ai']),
    ('Strategy and results', 'Where AI search fits, what it costs and what to expect.',
     ['does-seo-still-matter', 'seo-vs-aeo-vs-geo', 'can-ai-search-bring-leads', 'how-long-ai-search-results',
      'ai-search-optimization-cost', 'check-if-ai-mentions-my-business']),
    ('Signals that matter', 'The parts of your presence AI reads before it answers.',
     ['do-reviews-affect-ai-recommendations', 'google-business-profile-ai-answers', 'does-schema-help-ai-search',
      'write-content-ai-will-quote', 'do-press-releases-help-ai-visibility']),
    ('Technical and reputation', 'Crawlers, files and fixing what AI gets wrong.',
     ['what-is-llms-txt', 'should-i-block-ai-crawlers', 'fix-wrong-information-in-ai']),
]
GUIDES = {
    'what-is-ai-search-optimization': 'What is AI search optimization?',
    'how-ai-understands-entities': 'How AI understands entities',
    'how-ai-decides-what-to-recommend': 'How AI decides what to recommend',
    'ai-search-vs-traditional-seo': 'AI search vs. traditional SEO',
    'authority-and-trust-signals': 'Authority & trust signals',
    'structured-data-and-ai': 'The role of structured data',
    'reviews-and-reputation': 'Reviews & reputation in AI search',
    'ai-search-glossary': 'AI search glossary',
}
SERVICES = {
    '/ai-search-optimization/': ('AI Search Optimization', 'Our full program for getting recommended by ChatGPT, Gemini and Google AI.'),
    '/ai-visibility-audit/': ('Free AI Visibility Audit', 'See what AI says about your business today, and what to fix first.'),
    '/entity-optimization/': ('Entity Optimization', 'Make sure AI knows exactly who you are, what you do and where.'),
    '/schema-structured-data/': ('Schema & Structured Data', 'Structured data that confirms your business details to machines.'),
    '/ai-content-optimization/': ('AI Content Optimization', 'Pages written and structured so AI can quote them.'),
    '/ai-search-reporting/': ('AI Search Reporting', 'Weekly tracking of how often AI names your business.'),
    '/reputation-management/': ('AI Reputation Management', 'Shape how AI and search describe your business.'),
    '/reputation-management/knowledge-panel-repair/': ('Knowledge Panel & Repair', 'Fix the facts Google and AI hold about you.'),
}
ALLOWED_LINK = re.compile(r'<a href="(/[^"]*)">')
ALLOWED_TAGS = re.compile(r'</?(?:b|a)(?:\s[^>]*)?>')


def esc(s):
    """Escape text but keep the few tags the writers may use (<b>, internal <a href="/...">)."""
    keep = {}

    def stash(m):
        k = f'\x00{len(keep)}\x00'
        keep[k] = m.group(0)
        return k
    s = ALLOWED_TAGS.sub(stash, s)
    s = html.escape(s, quote=False)
    for k, v in keep.items():
        s = s.replace(k, v)
    return s


def plain(s):
    return re.sub(r'<[^>]+>', '', s)


def words(q):
    parts = [q['answer'], *q['tldr'], *q['intro'], *[x for s in q['sections'] for x in (s['heading'], *s['paragraphs'], *s.get('bullets', []))],
             *[x for s in q['steps'] for x in (s['title'], s['text'])], *q['checklist'], *[x for m in q['mistakes'] for x in (m['title'], m['text'])],
             *[x for f in q['faq'] for x in (f['q'], f['a'])]]
    return len(plain(' '.join(parts)).split())


def check(q):
    problems = []
    blob = json.dumps(q, ensure_ascii=False)
    if '\u2014' in blob:
        problems.append('em dash')
    if re.search(r'\b(Bradley|Brad|Mitch)\b', blob):
        problems.append('names an employee')
    for k in ('slug', 'question', 'seo_title', 'meta_description', 'answer', 'tldr', 'intro', 'sections', 'steps_title', 'steps', 'checklist', 'mistakes', 'faq', 'related'):
        if not q.get(k):
            problems.append(f'missing {k}')
    if len(q.get('seo_title', '')) > 58:
        problems.append(f"seo_title {len(q['seo_title'])} chars (max 58)")
    if not 110 <= len(q.get('meta_description', '')) <= 160:
        problems.append(f"meta_description {len(q.get('meta_description', ''))} chars (110 to 160)")
    for link in ALLOWED_LINK.findall(blob.replace('\\"', '"')):
        if link.startswith('/kb/questions/') and link.strip('/').split('/')[-1] not in ORDER:
            problems.append(f'link to unknown question {link}')
    for r in q.get('related', []):
        if r not in ORDER:
            problems.append(f'related {r} unknown')
    return problems


# ---------- images ----------
def steps_image(title, steps, path):
    """A clean numbered-steps graphic in the brand style (white card, green numbers)."""
    from PIL import Image, ImageDraw, ImageFont
    W = 1200
    head = ImageFont.truetype(os.path.join(FONTS, 'inter-tight-latin-800-normal.ttf'), 40)
    stitle = ImageFont.truetype(os.path.join(FONTS, 'inter-tight-latin-800-normal.ttf'), 32)
    body = ImageFont.truetype(os.path.join(FONTS, 'inter-latin-500-normal.ttf'), 24)
    num = ImageFont.truetype(os.path.join(FONTS, 'inter-tight-latin-800-normal.ttf'), 30)
    mono = ImageFont.truetype(os.path.join(FONTS, 'jetbrains-mono-latin-600-normal.ttf'), 20)
    tmp = ImageDraw.Draw(Image.new('RGB', (10, 10)))
    tlines = textwrap.wrap(title, 48)
    rows = []
    for s in steps:
        first = re.split(r'(?<=[.!?])\s', plain(s['text']))[0]
        lines = []
        for chunk in textwrap.wrap(first, 70):
            lines.append(chunk)
        rows.append((plain(s['title']), lines[:2]))
    H = 150 + 52 * len(tlines) + sum(70 + 34 * len(l) for _, l in rows) + 90
    im = Image.new('RGB', (W, H), (246, 247, 249))
    d = ImageDraw.Draw(im)
    d.rounded_rectangle([30, 30, W - 30, H - 30], 28, fill=(255, 255, 255), outline=(227, 231, 237), width=2)
    d.rectangle([80, 84, 88, 110], fill=GREEN)
    d.text((104, 84), 'STEP BY STEP', font=mono, fill=(63, 143, 28))
    y = 126
    for l in tlines:
        d.text((80, y), l, font=head, fill=INK)
        y += 52
    y += 24
    for i, (t, lines) in enumerate(rows, 1):
        d.ellipse([80, y, 136, y + 56], fill=INK)
        n = str(i)
        d.text((108 - tmp.textlength(n, font=num) / 2, y + 10), n, font=num, fill=GREEN)
        d.text((164, y + 6), t, font=stitle, fill=INK)
        yy = y + 50
        for l in lines:
            d.text((164, yy), l, font=body, fill=(84, 96, 112))
            yy += 34
        if i < len(rows):
            d.line([(108, y + 62), (108, yy + 14)], fill=(214, 237, 200), width=4)
        y = yy + 20
    url = 'yrocconsulting.com'
    d.text((W - 80 - tmp.textlength(url, font=body), H - 80), url, font=body, fill=(150, 160, 175))
    im.save(path, optimize=True)


# ---------- pages ----------
def question_page(q, by_slug):
    slug = q['slug']
    mins = max(2, round(words(q) / 230))
    hero = group([
        p('<a href="/kb/">Learning Center</a> · <a href="/kb/questions/">AI Search Questions</a>', 'yr-eyebrow'),
        h(esc(q['question']), 1),
        p(esc(q['meta_description']), 'yr-lead'),
        p(f'{mins} min read · Updated {UPDATED} · By the Yroc Consulting team', 'yr-meta'),
    ], 'yr-pagehero yr-casehero', 900)

    body = []
    body.append(raw(f'<figure class="yr-qfig"><img class="yr-og" src="{IMG_URL}/{slug}.jpg" alt="{html.escape(q["question"])}" width="1200" height="630"></figure>'))
    body.append(raw('<div class="yr-answer" data-speakable><p class="yr-answer__label">The short answer</p>'
                    f'<p class="yr-answer__text">{esc(q["answer"])}</p></div>'))
    body.append(raw('<div class="yr-tldr"><h2>TL;DR</h2><ul>' + ''.join(f'<li>{esc(t)}</li>' for t in q['tldr']) + '</ul></div>'))
    body += [p(esc(x)) for x in q['intro']]
    for s in q['sections']:
        body.append(h(esc(s['heading']), 2))
        body += [p(esc(x)) for x in s['paragraphs']]
        if s.get('bullets'):
            body.append(raw('<ul class="yr-checks">' + ''.join(f'<li>{esc(b)}</li>' for b in s['bullets']) + '</ul>'))
    body.append(h(esc(q['steps_title']), 2))
    step_alt = html.escape(q['steps_title'] + ': ' + '; '.join(f"{i}. {plain(s['title'])}" for i, s in enumerate(q['steps'], 1)))
    body.append(raw(f'<figure class="yr-qfig yr-qfig--steps"><img src="{IMG_URL}/{slug}-steps.png" alt="{step_alt}" loading="lazy"></figure>'))
    body.append(raw('<ol class="yr-qsteps">' + ''.join(f'<li><h3>{esc(s["title"])}</h3><p>{esc(s["text"])}</p></li>' for s in q['steps']) + '</ol>'))
    body.append(h('Your checklist', 2))
    body.append(raw('<ul class="yr-checklist">' + ''.join(f'<li>{esc(c)}</li>' for c in q['checklist']) + '</ul>'))
    body.append(h('Common mistakes to avoid', 2))
    body.append(raw('<div class="yr-qmistakes">' + ''.join(f'<div><b>{esc(m["title"])}</b><p>{esc(m["text"])}</p></div>' for m in q['mistakes']) + '</div>'))

    # Next steps: related questions, guides, the most relevant service.
    rel = ''.join(f'<li><a href="/kb/questions/{r}/">{html.escape(by_slug[r]["question"])}</a></li>' for r in q['related'] if r in by_slug)
    gd = ''.join(f'<li><a href="/kb/{g}/">{html.escape(GUIDES[g])}</a></li>' for g in q.get('guides', []) if g in GUIDES)
    svc = next((s for s in q.get('service', []) if s in SERVICES), '/ai-visibility-audit/')
    st, sd = SERVICES[svc]
    body.append(raw(
        '<div class="yr-qnext">'
        f'<div><p class="yr-qnext__h">Related questions</p><ul>{rel}</ul></div>'
        + (f'<div><p class="yr-qnext__h">Learning Center guides</p><ul>{gd}</ul></div>' if gd else '')
        + f'<a class="yr-qnext__cta" href="{svc}"><small>How we can help</small><b>{html.escape(st)} →</b><span>{html.escape(sd)}</span></a>'
        '</div>'))
    if q.get('sources'):
        body.append(raw('<div class="yr-sources"><p>Sources</p><ul>' + ''.join(
            f'<li><a href="{html.escape(s["url"])}" target="_blank" rel="noopener">{esc(s["label"])}</a></li>' for s in q['sources']) + '</ul></div>'))
    body_grp = group(body, 'yr-casebody yr-kbbody yr-qbody', 760)
    faq = group([p('FAQ', 'yr-eyebrow'), h('Related questions, answered', 2, 'yr-h-xl')] + [details(esc(f['q']), esc(f['a'])) for f in q['faq']],
                'yr-section yr-light yr-faq', 860)
    return hero + '\n\n' + body_grp + '\n\n' + faq + '\n\n' + pattern('yroc/cta-band') + '\n'


def hub_page(by_slug):
    hero = group([
        p('<a href="/kb/">Learning Center</a> · AI Search Questions', 'yr-eyebrow'),
        h('AI search questions, <em>answered.</em>', 1),
        p('Straight answers to the questions business owners ask most about ChatGPT, Gemini, Google AI Overviews and AI Mode. '
          'Each one starts with the short answer, then shows you exactly what to do.', 'yr-lead'),
    ], 'yr-pagehero', 900)
    sections = []
    for title, sub, slugs in GROUPS:
        cards = ''.join(
            f'<a class="yr-qcard" href="/kb/questions/{s}/"><b>{html.escape(by_slug[s]["question"])}</b>'
            f'<span>{esc(plain(by_slug[s]["answer"]).split(". ")[0].rstrip("."))}.</span><i>Read the answer →</i></a>'
            for s in slugs if s in by_slug)
        sections.append(group([p(title, 'yr-eyebrow'), h(sub, 2, 'yr-h-xl'), raw(f'<div class="yr-qgrid">{cards}</div>')], 'yr-section yr-section--tight', 1100))
    return hero + '\n\n' + '\n\n'.join(sections) + '\n\n' + pattern('yroc/cta-band') + '\n'


def main():
    by_slug, problems = {}, []
    for slug in ORDER:
        path = os.path.join(DATA, f'{slug}.json')
        if not os.path.exists(path):
            problems.append(f'{slug}: missing {path}')
            continue
        q = json.load(open(path))
        by_slug[slug] = q
        problems += [f'{slug}: {x}' for x in check(q)]
    if problems:
        sys.exit('Not built:\n  ' + '\n  '.join(problems))

    os.makedirs(IMG, exist_ok=True)
    for slug, q in by_slug.items():
        featured_image(q['question'], 'AI Search Questions', os.path.join(IMG, f'{slug}.jpg'))
        steps_image(q['steps_title'], q['steps'], os.path.join(IMG, f'{slug}-steps.png'))
        open(os.path.join(OUT, f'kb-questions-{slug}.html'), 'w').write(question_page(q, by_slug))
    open(os.path.join(OUT, 'kb-questions.html'), 'w').write(hub_page(by_slug))

    man = json.load(open('content/manifest.json'))
    pages = [x for x in man['pages'] if not (x.get('parent') == 'kb/questions' or (x['slug'] == 'questions' and x.get('parent') == 'kb'))]
    at = max(i for i, x in enumerate(pages) if x.get('parent') == 'kb' or x['slug'] == 'kb') + 1
    new = [{'slug': 'questions', 'title': 'AI Search Questions', 'parent': 'kb', 'file': 'pages/kb-questions.html', 'template': 'page-landing', 'order': 50,
            'excerpt': 'Straight answers to the questions business owners ask most about AI search.'}]
    for i, (slug, q) in enumerate(by_slug.items()):
        new.append({'slug': slug, 'title': q['question'], 'parent': 'kb/questions', 'file': f'pages/kb-questions-{slug}.html', 'template': 'page-landing',
                    'order': i, 'excerpt': q['meta_description']})
    man['pages'] = pages[:at] + new + pages[at:]
    json.dump(man, open('content/manifest.json', 'w'), indent=2, ensure_ascii=False)
    open('content/manifest.json', 'a').write('\n')

    seo = json.load(open('content/seo.json'))
    seo['/kb/questions/'] = ['AI Search Questions, Answered | Yroc Consulting',
                             'Straight answers to the questions business owners ask most about ChatGPT, Gemini, Google AI Overviews and AI Mode, with steps to act on.']
    for slug, q in by_slug.items():
        t = f"{q['seo_title']} | Yroc"
        seo[f'/kb/questions/{slug}/'] = [t if len(t) < 60 else q['seo_title'], q['meta_description']]
    json.dump(seo, open('content/seo.json', 'w'), indent=2, ensure_ascii=False)
    open('content/seo.json', 'a').write('\n')
    print(f'Built {len(by_slug)} question pages + hub.')


if __name__ == '__main__':
    main()
