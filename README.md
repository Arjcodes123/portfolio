# Portfolio site

Static site. No build step, no dependencies, no package manager. Every file is served exactly as written.

## Deploy

Live at https://arjcodes.com on Hostinger (Premium plan). Upload every file in this folder, including `.htaccess`, into `domains/arjcodes.com/public_html`. The canonical link, sitemap and robots.txt already point at arjcodes.com.

## Files

| File | Purpose |
|---|---|
| `index.html` | Homepage: hero, data theatre, selected work, services, contact |
| `work.html` | Full work index with category filters |
| `case-painless-programming.html` | Flagship case study, AI citation data |
| `case-kitchen-artisan.html` | Client SEO case study, three month growth |
| `case-woodmark-kitchen.html` | Long term client case study, page one rankings |
| `case-locovise.html` | Product case study, routing algorithm |
| `case-learning-platforms.html` | The Learning Club and Sir Sarim's Math Room, websites and LMS |
| `about.html` | Background and how you work |
| `contact.html` | Contact routes and project brief prompts |
| `404.html` | Not found page |
| `assets/site.css` | All styling |
| `assets/site.js` | All behaviour and analytics events |
| `assets/consent.js` | Cookie banner and consent defaults for Google Analytics |
| `assets/shots/` | Screenshots of the live projects |
| `privacy.html`, `terms.html` | Legal pages. Update `privacy.html` if the tracking changes |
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

Most data on this site is a snapshot taken on 10 August 2026. The homepage growth section was refreshed on 12 December 2026 from Search Console and Bing Webmaster emails. Diary a quarterly update, because stale numbers are worse than no numbers if a client checks.

- Homepage theatre and Painless Programming case study: citation totals, daily averages, peak day, impressions, indexed pages, backlinks
- Kitchen Artisan case study: impressions, clicks, click through rate, average position
- Homepage panels: the stat on each row

## Link policy

All outbound links are dofollow by design. `rel="noopener"` appears on links that open in a new tab, which is a security attribute only and does not affect link equity. Do not add `nofollow` to your own properties, since those links are meant to pass authority to them.

## Editing notes

- Colours, fonts, and spacing are all CSS custom properties at the top of `site.css`. Change a token there rather than hunting through rules.
- Charts read their data from a `data-values` attribute on `.plot`, as a plain comma-separated list. Updating a chart means editing that one string.
- Every animation is disabled under `prefers-reduced-motion`. If you add new motion, respect that.
- Work page filters are driven by the `data-kind` attribute on each panel. Add a keyword there, and it filters automatically.
