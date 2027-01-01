# Portfolio site

arjcodes.com: the hand-built portfolio pages, a blog, and a Filament admin dashboard with visitor numbers.
Laravel 13 and Filament 5, the same setup as painlessprogramming.com and mathuser.com.

The static version of the site is kept in the `static-site` branch.

## How it is put together

| Where | What |
|---|---|
| `resources/site/*.html` | The portfolio pages, exactly as designed. Edit them as plain HTML. Each is served without the ending (`/work`), and the old `/work.html` redirects there for good; `/` is `index.html`. |
| `public/assets/` | CSS, JavaScript, screenshots and the share image |
| `public/js/track.js` | Anonymous, cookie-free visit counting, shown in the admin under Visitors |
| `app/Support/SitePages.php` | Serves the pages, adds the tracker and, once a post is live, a Blog link in the menu |
| `resources/views/blog/` | Blog list (`/blog`) and post pages (`/blog/your-post`) |
| `app/Filament/` | The admin: dashboard, blog posts, visitors, users, login with username or email, profile |
| `SlipwindRoomController` | Introduces Slipwind players to each other by a five-letter room code (`/slipwind/room...`). Holds connection offers only until they are answered; the race itself never passes through the site. Rooms go after 30 quiet minutes or 4 hours. |
| `/sitemap.xml` | Built on request: every page plus live posts |

Admin: https://arjcodes.com/admin. Log in with the username or email. "Forgot password" on the login page emails a reset link.

## Deploy (Hostinger)

The repository is deployed with Hostinger's Git deploy into `domains/arjcodes.com/public_html/app`, which runs `composer install`.
The `.htaccess` in `public_html` sends every request to `app/public/`. There is no `.env` on the server: the built-in defaults
(`config/*.php`) are the production settings.

- Database: SQLite in `database/database.sqlite` (not in Git).
- App key: made by the server on first run in `storage/app/private/.app-key` (not in Git).
- New migrations and the admin account are set up by the first page request after a deploy (`App\Support\Installer`), because there is no SSH.
- Mail (password reset) goes through PHP `mail()` from arj@arjcodes.com, so no mailbox password is stored anywhere.
- Uploaded images go to `public/uploads/` (not in Git).
- The visitor-country file (DB-IP Lite) downloads itself once a month.

## Local development

```
composer install
cp .env.example .env
php artisan serve
php artisan test
```

## Screenshot slots to fill

Three case study pages have dashed placeholder boxes waiting for real dashboard screenshots. These are the highest trust assets on the site, so fill them before sharing the link widely.

Save the images into `public/assets/` with these names, then replace the placeholder `<div class="evidence-slot">...</div>` with an `<img>` tag:

```html
<img src="assets/evidence-ai-citations.png" alt="Bing Webmaster Tools AI citation report showing daily citations for painlessprogramming.com">
```

| Screenshot | File | Page | Status |
|---|---|---|---|
| Bing AI citation chart | `public/assets/evidence-ai-citations.png` | Painless Programming | Still needed |
| Site Explorer indexed URLs | `public/assets/evidence-site-explorer.png` | Painless Programming | Placed |
| Kitchen Artisan performance | `public/assets/evidence-kitchen-artisan.png` | Kitchen Artisan | Placed |
| Kitchen Artisan top queries | `public/assets/evidence-kitchen-artisan-queries.png` | Kitchen Artisan | Placed |
| WoodMark performance | `public/assets/evidence-woodmark-performance.png` | WoodMark Kitchen | Placed |
| WoodMark top queries | `public/assets/evidence-woodmark-queries.png` | WoodMark Kitchen | Placed |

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
