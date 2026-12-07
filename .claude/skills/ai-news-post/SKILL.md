---
name: ai-news-post
description: Research, write and publish the three-times-weekly "AI News & Tips" blog post for yrocconsulting.com (pushed to main, then published live with yroc-wp's Publish new blog posts job). Use when a scheduled run or the user asks for a new AI news post.
---

# AI News & Tips post

Three times a week (Monday, Wednesday and Friday mornings, US Central) the site publishes one post in the
**AI News & Tips** category (`ai-news`). Posts go live automatically: there is no human review,
so every check below matters.

## 1. Pick the topic

1. Read the titles of the last 10 posts in `content/posts.json` so you never repeat a topic or angle.
2. Search the web for what happened in AI in the **last 2 to 3 days** (Monday's post covers Friday and the weekend,
   Wednesday's covers Monday and Tuesday, Friday's covers Wednesday and Thursday). Good sources: official blogs and changelogs (Google Search Central,
   Google Keyword/Ads blogs, OpenAI, Anthropic, Microsoft, Perplexity, Meta), Search Engine Land,
   Search Engine Roundtable, The Verge, TechCrunch, Ars Technica, reputable newsrooms.
3. Choose the one thing a **small or mid-size business owner or marketer** would most want to know.
   Priority: changes to AI search and assistants (Google AI Overviews / AI Mode, ChatGPT search, Gemini,
   Perplexity, Copilot), local search and reviews, new tools that save time, practical how-tos.
   Skip pure funding news, model benchmarks and hype unless there is a clear "so what" for a business.
4. If the week is quiet, write an evergreen practical post instead (a tip, a checklist, a how-to,
   a myth vs fact), still tied to something current where possible.

## 2. Verify

- Every factual claim (dates, numbers, features, availability) must come from a source you actually opened.
  Prefer the primary source. If two sources disagree or you are unsure, leave the claim out.
- Link 2 to 5 sources inline (`<a href="..." target="_blank" rel="noopener">`). Never invent quotes,
  statistics, studies or URLs. Do not copy sentences from sources; write in your own words.
- No predictions stated as fact, no legal, medical or financial advice.

## 3. Write

- **Length**: 700 to 1,100 words. **Reading level**: plain English, short paragraphs (2 to 4 sentences).
- **Structure** (plain HTML, same as other posts in `content/posts/`; no `<h1>`, no inline styles, no scripts):
  - **TL;DR block first** (required; `tools/new_post.py` refuses a post without it). It is the answer block
    readers and AI assistants lift as the summary, so it must stand on its own:
    ```html
    <div class="yr-tldr">
    <h2>TL;DR</h2>
    <p>One or two plain sentences that directly answer "what happened and what should I do?"</p>
    <ul>
    <li>Key point 1 (one short sentence)</li>
    <li>Key point 2</li>
    <li>Key point 3 (usually the main action to take)</li>
    </ul>
    </div>
    ```
    Use 3 or 4 bullets, no links, no jargon, and name the thing the post is about (e.g. "ChatGPT", "Google") so it makes sense quoted alone.
  - Opening `<p>` after the TL;DR: what happened and why it matters, in 2 to 3 sentences.
  - 3 to 5 `<h2>` sections, e.g. "What changed", "Who it affects", "What to do now". Use `<h3>`, `<ul>`/`<ol>` where helpful.
  - A practical section with concrete steps the reader can take this week.
  - Closing `<p>` that ties back to AI visibility and links to one relevant page on the site, e.g.
    `/ai-visibility-audit/`, `/ai-search-optimization/`, `/reputation-management/`, `/book-a-strategy-call/`,
    or a `/kb/` article. One soft call to action, no hard sell.
- **Voice**: Yroc Consulting as an established firm ("we", "our team", office in Sherman, TX). Informative and
  educational, confident, helpful, no hype. Most readers are **business owners, not marketers or tech people**:
  - Write the way you would explain it to a smart client over coffee. If a 10th grader would stumble on a sentence, simplify it.
  - Avoid technical terms (DNS, crawlable, schema, API, LLM, feed specification, etc.). If one is unavoidable,
    explain it in plain words the first time ("a small setting on your website's domain, which your web person can add").
  - Focus on what it means for their business and what to do, not how the technology works.
  - Leave out detail that does not change what the reader does; one clear point beats three precise ones.
- **Title**: specific and useful, under 70 characters, no clickbait. **Excerpt**: 110 to 160 characters, used as the meta description.
- **Tags**: 2 to 4, comma-separated (e.g. "Google AI Overviews, Local SEO").

### House rules (from the client; never break these)
- **Never use em dashes** (the long dash). Use a comma, colon or period. En dashes only in number ranges.
- **No employee names** anywhere, except the owner, **Cory Long** (and only when relevant).
- Never state how many clients we have. Never name clients, and never name or hint at white-label clients.
- No client logos, no testimonials from the old website, no invented case results.
- Emphasis with `<strong>`, not italics.

## 4. Add and push the post

```bash
python3 tools/new_post.py --title "..." --excerpt "..." --body /path/to/body.html --tags "A, B"
```

The script checks the rules above (it refuses em dashes, bad lengths, duplicate slugs), creates the
branded featured image in `content/blog-images/`, the post file and the `posts.json` entry, dated now.
Fix anything it reports and run it again. Then:

```bash
git add content/posts.json content/posts content/blog-images
git commit -m "Blog: <title>"
git fetch origin main && git rebase origin/main
git push origin HEAD:main
```

If the push is rejected because `main` moved, fetch, rebase and push again. There is no staging site any more
(it was retired once the live site launched): nothing deploys on push, and the post is not public until step 5.

## 5. Publish live

Start the **Publish new blog posts** workflow in `yrocconsulting/yroc-wp` yourself (its 30-minute schedule is
unreliable on GitHub):

```bash
gh api -X POST repos/yrocconsulting/yroc-wp/actions/workflows/publish-blog.yml/dispatches -f ref=main
```

It only publishes when everything new on `main` since the last production deploy is blog-only (posts, blog
images, posts.json, `tools/`, `.claude/`, `.github/`, CLAUDE.md, README.md). Then poll
`https://yrocconsulting.com/ai-news/<slug>/?v=<anything>` every 20 seconds or so (up to about 10 minutes) until
it returns 200 and shows the title, and check the page once: TL;DR box present, no em dashes.
If it does not appear, check the run's log: a theme or page change waiting on `main` blocks it. Do not run
**Deploy to production** on your own in that case; say so in the report so the owner can decide.
Never touch other pages, posts or theme files, and never run the staging repo's `deploy.yml`.

## 6. Mondays only: weekly AI stats

ProRankTracker's weekly PDF lands in the shared Drive folder around 7:00 am Central on Mondays, and GitHub often
skips the scheduled stats jobs. After the post is live, make sure this week's report was used:

1. Check the newest runs of both jobs (`gh api repos/yrocconsulting/<repo>/actions/workflows/<file>/runs?per_page=1`):
   `yroc-wp` `ai-stats-production.yml` (live homepage stats) and `staging` `ai-stats.yml` (Yroc Portal).
2. If either has not run successfully today, start it:
   `gh api -X POST repos/yrocconsulting/<repo>/actions/workflows/<file>/dispatches -f ref=main`.
   If the report is not in yet (the run's log shows last week's `report_date`), wait and retry every 15 minutes
   for up to 2 hours.
3. Confirm in the logs that `report_date` is today's date, the production job says "AI stats updated" and the
   portal step returns `"ok":true`. In the report, give only aggregate numbers (never client names or domains).

## 7. Report

Finish with: the title, the live URL, the sources used, and anything you were unsure about.
