# Portfolio site

Static site. No build step, no dependencies, no package manager. Every file is served exactly as written.

## Deploy to GitHub Pages

1. Copy every file in this folder into the root of your Pages repository.
2. Commit and push to the branch Pages is serving from.
3. GitHub picks up `404.html` automatically for unknown URLs.

If you use a custom domain, add a `CNAME` file containing just the domain, then update the two places the site hardcodes its address:

- The `<link rel="canonical">` in `index.html`
- Every `<loc>` in `sitemap.xml`, plus the `Sitemap:` line in `robots.txt`

## Files

| File | Purpose |
|---|---|
| `index.html` | Homepage: hero, data theatre, selected work, services, contact |
| `work.html` | Full work index with category filters |
| `case-painless-programming.html` | Flagship case study, AI citation data |
| `case-kitchen-artisan.html` | Client SEO case study, three month growth |
| `case-woodmark-kitchen.html` | Long term client case study, page one rankings |
| `case-locovise.html` | Product case study, routing algorithm |
| `about.html` | Background and how you work |
| `contact.html` | Contact routes and project brief prompts |
| `404.html` | Not found page |
| `assets/site.css` | All styling |
| `assets/site.js` | All behaviour |
| `sitemap.xml`, `robots.txt` | Search engine basics |

## Screenshot slots to fill

Three case study pages have dashed placeholder boxes waiting for real dashboard screenshots. These are the highest trust assets on the site, so fill them before sharing the link widely.

Save the images into `assets/` with these names, then replace the placeholder `<div class="evidence-slot">...</div>` with an `<img>` tag:

```html
<img src="assets/evidence-ai-citations.png" alt="Bing Webmaster Tools AI citation report showing daily citations for painlessprogramming.com">
```

| Screenshot | File | Page | Status |
|---|---|---|---|
| Bing AI citation chart | `assets/evidence-ai-citations.png` | Painless Programming | Still needed |
| Site Explorer indexed URLs | `assets/evidence-site-explorer.png` | Painless Programming | Placed |
| Kitchen Artisan performance | `assets/evidence-kitchen-artisan.png` | Kitchen Artisan | Placed |
| Kitchen Artisan top queries | `assets/evidence-kitchen-artisan-queries.png` | Kitchen Artisan | Placed |
| WoodMark performance | `assets/evidence-woodmark-performance.png` | WoodMark Kitchen | Placed |
| WoodMark top queries | `assets/evidence-woodmark-queries.png` | WoodMark Kitchen | Placed |

Account avatars have been masked out of the placed screenshots. Do the same for any you add.

Always write a real `alt` description. It is an accessibility requirement and the images are otherwise invisible to search engines.

## Numbers to refresh

The data on this site is a snapshot taken on 10 August 2026. Diary a quarterly update, because stale numbers are worse than no numbers if a client checks.

- Homepage theatre and Painless Programming case study: citation totals, daily averages, peak day, impressions, indexed pages, backlinks
- Kitchen Artisan case study: impressions, clicks, click through rate, average position
- Homepage panels: the stat on each row

## Link policy

All outbound links are dofollow by design. `rel="noopener"` appears on links that open in a new tab, which is a security attribute only and does not affect link equity. Do not add `nofollow` to your own properties, since those links are meant to pass authority to them.

## Editing notes

- No em dashes or en dashes anywhere. Keep it that way.
- Colours, fonts, and spacing are all CSS custom properties at the top of `site.css`. Change a token there rather than hunting through rules.
- Charts read their data from a `data-values` attribute on `.plot`, as a plain comma separated list. Updating a chart means editing that one string.
- Every animation is disabled under `prefers-reduced-motion`. If you add new motion, respect that.
- Work page filters are driven by the `data-kind` attribute on each panel. Add a keyword there and it filters automatically.
