"""Generate the "Claim your ChatGPT business profile" guide page (run from the repo root).

Writes content/pages/chatgpt-business-profile.html, adds it to content/manifest.json and content/seo.json.
Facts come from OpenAI's help article "Setting up your business on ChatGPT" and the launch post
"Introducing Businesses in ChatGPT" (November 10, 2026; updated November 19 and December 7, 2026).
Re-check them before editing the steps. House rules: no em dashes, no employee names except Cory Long.
"""
import json
import sys

sys.path.insert(0, 'tools')
from blocks import p, h, ul, buttons, group, cards, faq, head, hero, raw, steps  # noqa: E402

SLUG = 'chatgpt-business-profile'
HUB = '<a href="https://chatgpt.com/business-hub" target="_blank" rel="noopener">chatgpt.com/business-hub</a>'

CARD = '''<div class="yr-cgp" role="img" aria-label="Illustration of a claimed and verified business profile in ChatGPT">
  <div class="yr-cgp__top"><span class="yr-cgp__logo" aria-hidden="true">YB</span><div><b>Your Business <span class="yr-cgp__check" aria-hidden="true">&#10003;</span></b><small>Verified owner &middot; Business Hub</small></div></div>
  <dl class="yr-cgp__rows">
    <div><dt>Website</dt><dd>yourbusiness.com</dd></div>
    <div><dt>Category</dt><dd>Chosen by you</dd></div>
    <div><dt>Description</dt><dd>Accurate, in your own words</dd></div>
  </dl>
  <div class="yr-cgp__ins"><p>Insights</p>
    <div class="yr-cgp__bar"><span>Mentions</span><i style="--w:78%"></i></div>
    <div class="yr-cgp__bar"><span>Website clicks</span><i style="--w:54%"></i></div>
    <div class="yr-cgp__bar"><span>Discovery topics</span><i style="--w:66%"></i></div>
  </div>
  <p class="yr-cgp__cap">Illustration only. Your profile appears in ChatGPT&rsquo;s own design.</p>
</div>'''


def build():
    parts = [
        hero('Before the new year', 'Claim your business <em>on ChatGPT.</em>',
             'ChatGPT now lets owners claim and verify their business, much like a Google Business Profile. '
             'It puts you in charge of what ChatGPT says about you and shows you, for the first time, how often it recommends you. '
             'Make it the first thing you do for 2027.',
             [('Start the guide', '#guide'), ('Have us help you', '#help', True)],
             [raw(CARD)]),

        group(head('Why it matters', 'One small task, a big year ahead.',
                   'OpenAI opened Businesses in ChatGPT on November 10, 2026. More and more customers ask ChatGPT which business to call, '
                   'buy from or visit. Claiming your profile is how you take part on purpose instead of by accident.')
              + [cards([
                  ('01', 'Your facts, set straight', 'Your website, description, category and policies come from you, verified, instead of being pieced together from around the web.', None),
                  ('02', 'Your ChatGPT numbers', 'See how often ChatGPT mentions you, how many website clicks follow and the topics that lead people to you. A first for any business.', None),
                  ('03', 'The verified check', 'A blue check on your profile tells customers, and ChatGPT, that a real owner manages it.', None),
              ], 'yr-cards yr-trio')], 'yr-section yr-section--tight'),

        group([p('Before you start', 'yr-eyebrow'), h('What you&rsquo;ll need'),
               p('Gather these first and the rest goes quickly. Only the business owner, or someone authorized to represent the business, can claim it.', 'yr-lead'),
               ul(['<strong>A ChatGPT account</strong> you&rsquo;ll manage the profile with. You do not need an ads account or an enterprise plan.',
                   '<strong>One way to prove the business is yours:</strong> a code sent to the business phone (text, WhatsApp or automated call), a code sent to the business email, access to your website&rsquo;s domain, or your Shopify store.',
                   '<strong>Your legal business name,</strong> exactly as it appears on your registration documents.',
                   '<strong>The owner&rsquo;s government ID,</strong> in case OpenAI&rsquo;s verification partner, Persona, asks for it. It may also ask for business registration details or proof you can act for the business.'],
                  'yr-checks')], 'yr-section yr-bg', 860),

        group([p('Step by step', 'yr-eyebrow'), h('How to claim your profile'),
               p('Set aside one sitting. Everything happens in ChatGPT&rsquo;s Business Hub on a computer.', 'yr-lead'),
               steps([
                   ('Open Business Hub', f'Sign in to ChatGPT on the web and choose <strong>Business Hub</strong> in the sidebar, or go straight to {HUB}.'),
                   ('Find your business', 'Local businesses: search for your existing listing. Online businesses: claim your existing profile or add one. If your listing is missing, Business Hub may offer to create it; it stays private until verification is approved. Never claim a different location to get around a missing listing.'),
                   ('Prove it&rsquo;s yours', 'Choose the method Business Hub offers: <strong>Get code</strong> by phone or business email, a website domain check (a DNS record, homepage tag or file, or Cloudflare), or <strong>Connect Shopify</strong>. If someone else manages your website, choose <strong>Someone else updates it</strong> and send the instructions to us. Never share a code with anyone who contacts you.'),
                   ('Verify your identity', 'If asked, choose <strong>Continue to Persona</strong> and follow the steps. Enter your <strong>Legal business name</strong> exactly as registered. You can also finish this later from the Business tab. OpenAI emails you a decision; review times vary.'),
                   ('Complete your profile', 'Check your website, description, category and any delivery or return policies, and fix anything that&rsquo;s off. Keep the details identical to your Google Business Profile and your website.'),
                   ('Add Yroc as an admin', 'In your business, choose <strong>Admins</strong> and then <strong>Add member</strong>, and enter <strong>info@yrocconsulting.com</strong>. Pick <strong>Invite without ad account access</strong> if you see it. Let us know once you&rsquo;ve sent the invite and we&rsquo;ll accept it. We can then keep your profile current and watch your insights for you.'),
               ])], 'yr-section', 900, anchor='guide'),

        group(head('We&rsquo;re here to help', 'Do it yourself, or do it with us.',
                   'Some steps can only be done by the owner, like receiving a code or showing an ID. Everything else, we&rsquo;re happy to handle.')
              + [cards([
                  ('DIY', 'Use the guide', 'Follow the six steps above. When you reach step 6, add us as an admin so we can take it from there.', ('Back to the guide', '#guide')),
                  ('15', 'A 15 minute call with us', 'We walk through it together on a call. You do the owner-only parts, we set up and check everything else, and you&rsquo;re done in one sitting.', ('Book a time', '/book-a-strategy-call/')),
              ], 'yr-cards', 'yr-card yr-card--glow')], 'yr-section yr-dark yr-services', anchor='help'),

        faq([
            ('Does it cost anything to claim?', 'OpenAI says you don&rsquo;t need an ads account or an enterprise agreement to claim your business, and you don&rsquo;t have to advertise or publish an agent. It hasn&rsquo;t announced any fee for claiming.'),
            ('Will claiming get us recommended more?', 'Not on its own, and OpenAI is clear that claiming doesn&rsquo;t guarantee extra visibility. What it does is make sure ChatGPT has accurate, verified facts about you and gives you real numbers to work from. Recommendations still come from your reputation across the web, which is where our AI search work comes in.'),
            ('Why would OpenAI ask for an ID?', 'To confirm a real owner or authorized person manages the profile. OpenAI uses a verification company called Persona, and some features, like editing certain details, need it.'),
            ('Someone else runs our website. Can we still use the domain option?', 'Yes. Choose <strong>Someone else updates it</strong> in Business Hub and send the instructions to whoever manages your site. If that&rsquo;s us, just forward them and we&rsquo;ll take care of it.'),
            ('What if we can&rsquo;t find our business?', 'Business Hub may offer to create it. A new business stays private until verification is approved. If you&rsquo;re stuck, reply to our email or book a call and we&rsquo;ll sort it out with you.'),
            ('How long does it take?', 'Gathering what you need takes longest. The steps themselves fit in one sitting. If OpenAI reviews anything, it emails you a decision; it doesn&rsquo;t publish a set timeframe.'),
            ('Does this replace our Google Business Profile?', 'No. They&rsquo;re separate, and you want both. Keep your name, address, phone, hours and description identical on each, because AI systems trust businesses whose details match everywhere.'),
        ], 'Claiming your ChatGPT profile: FAQs'),

        group([p('Start 2027 verified', 'yr-eyebrow'), h('Your profile is waiting. <em>Claim it first.</em>'),
               p('Use the guide, or let us walk you through it. Either way, you&rsquo;ll start the new year with ChatGPT telling your story the way you want it told.', 'yr-lead'),
               buttons(('Book a 15 minute call', '/book-a-strategy-call/'), ('Call 903.300.LEADS', 'tel:+19033005323', True))], 'yr-ctaband', 960),
    ]
    return '\n\n'.join(parts) + '\n'


def main():
    html = build()
    assert '\u2014' not in html
    open(f'content/pages/{SLUG}.html', 'w').write(html)
    m = json.load(open('content/manifest.json'))
    if not any(x['slug'] == SLUG and not x.get('parent') for x in m['pages']):
        m['pages'].append({'slug': SLUG, 'title': 'Claim Your ChatGPT Business Profile', 'file': f'pages/{SLUG}.html', 'template': 'page-landing'})
    seo = json.load(open('content/seo.json'))
    seo[f'/{SLUG}/'] = ['Claim Your ChatGPT Business Profile | Yroc Consulting',
                        'A step-by-step guide to claiming and verifying your business in ChatGPT, what you need before you start, and how Yroc can help.']
    t, d = seo[f'/{SLUG}/']
    assert len(t) <= 60 and 110 <= len(d) <= 160 and '\u2014' not in t + d
    for path, data in (('content/manifest.json', m), ('content/seo.json', seo)):
        with open(path, 'w') as f:
            f.write(json.dumps(data, indent=2, ensure_ascii=False) + '\n')
    print('ok')


if __name__ == '__main__':
    main()
