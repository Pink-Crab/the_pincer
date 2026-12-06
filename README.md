# The Pink Pincer

A fictional Nottinghamshire country pub, built as a PinkCrab demo on Statamic 6 (Laravel 13, Antlers). The venue, its people, rooms, menus and events are all made up and nothing on the site can be booked. Design source: the Pen.dev archive `pincer.zip` supplied by the owner (kept outside this repository).

## Install and run

```
composer install
cp .env.example .env && php artisan key:generate
npm ci
mkdir -p storage/framework/{cache/data,sessions,views} storage/logs && chmod -R ug+rw storage bootstrap/cache
npm run build        # Vite: resources/css/site.css and resources/js/site.js
php artisan serve    # or serve public/ with PHP-FPM
```

Content is flat files: `content/` (collections, globals, navigation, trees), the content model is in `resources/blueprints/` and `resources/fieldsets/`. Create a control panel user with `php please make:user`.

Each page's "Last updated" date and `dateModified` come from the entry's `updated_at` (a Unix time). A control panel save sets it. When you edit an entry file by hand, set `updated_at` to the time of the change (`date +%s`). Without it Statamic falls back to the file's modified time, which a release build resets to the same commit time on every file.

## Tests and style

```
php vendor/bin/phpunit      # recurrence, upload rules, page shells
vendor/bin/pint --test app tests
```

## Structure

- Collections: `pages` (blueprints `home`, `page`, `listing`), `menus` (Bard menu with a `menu_item` set), `events` (dated, monthly repeats), `spaces`, `people`, `changes`.
- Asset container `pub_images`: jpg, jpeg, png and webp only, 8 MB, at least 600×400. Glide presets are in `config/statamic/assets.php`. `public/assets/pub-images/.htaccess` stops scripts running from the upload folder (Apache); on nginx add the equivalent `location ~* ^/assets/.*\\.(php|phtml|phar)$ { return 403; }`.
- Globals: `pub_details`, `pinkcrab_details` (verified business details, one place).
- `app/Tags/Events.php` (`{{ events:upcoming }}`, `{{ events:next }}`), `app/Support/EventOccurrences.php`, `app/Modifiers/PubTime.php`.

## Browsers

Current evergreen browsers (Chrome, Edge, Firefox, Safari, last two versions). Without JavaScript the navigation links stay visible.

## Deploy

Production is https://pinkpincer.co.uk, served by Plesk from `current/public`. Code changes go on `develop`, then through a pull request into `main`. Ask the owner before every push and every merge into `main`. Deploy GitHub `main` only.

The site home is `/var/www/vhosts/pinkpincer.co.uk`. Each deployment prepares `releases/<UTC timestamp>-<shortsha>`, then atomically switches the `current` symlink. Preserve `shared/.env`, `shared/storage/app` and `shared/storage/logs`; run site commands as `pinkpincer`. Use `/opt/plesk/php/8.5/bin/php`, the Composer phar at `/opt/psa/var/modules/composer/composer.phar`, and Node 22 at `/opt/plesk/node/22/bin`. Never print environment files or secrets.

After switching, check that `/` and `/enquire` return 200 and that `/enquire` contains the enquiry form and its Turnstile site-key attribute. If either check fails, restore the previous release. The production enquiry form remains controlled by the existing shared environment configuration. Check `/sitemap.xml`, `/robots.txt`, `/llms.txt` and the IndexNow verification file too. Exclude `www.pinkpincer.co.uk` from checks until its known SSL issue is fixed.

## Search and privacy

Public pages on `pinkpincer.co.uk` are indexable. Development hosts, preview paths, preview query parameters and error responses remain excluded. The former `PINCER_NOINDEX` flag is no longer used. The sitemap reads published, routed Statamic entries; the social card has editable SVG source beside its rendered 1200×630 PNG. AI crawler controls in Cloudflare are managed separately by the owner.

The cookie policy is `/cookie-policy`. Cookie settings in the footer can independently enable Google Analytics through GTM and Microsoft Clarity. Optional scripts load only after consent, in the production environment, on the production host, outside previews. Advertising consent stays denied. Preferences expire after 180 days; withdrawal removes known first-party analytics cookies and reloads to stop running scripts. Enquiry content is marked for Clarity masking. Cookie-free Umami runs on the production site and excludes query strings and fragments.

Provider IDs are in `config/pincer.php`. The GTM container must contain the site's published GA4 configuration; Clarity project settings and marketing-box account connections are managed separately. Site code does not create or link those accounts. The supplied IndexNow verification file is in `public/`; use the marketing box's Test action after it is deployed, before submitting URLs.

## Static asset delivery

`deploy/nginx.conf` contains the Plesk additional nginx directives: gzip for text responses, one-year cache/Expires headers for Vite build assets, and seven-day cache/Expires headers for public images and icons. Dynamic HTML retains Laravel's private/no-cache response headers. Install the snippet as `/var/www/vhosts/system/pinkpincer.co.uk/conf/vhost_nginx.conf`, preserving any existing custom directives, and regenerate the domain with `plesk sbin httpdmng --reconfigure-domain pinkpincer.co.uk`. Validate nginx configuration before reloading, then verify the public cache and compression headers through Cloudflare. Keep the prior nginx directives available for rollback.
