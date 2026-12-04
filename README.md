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

Local development only for now. Flow: feature branch → dev site → pull request into `develop`. Moving `develop` to staging, `main`, any deploy, DNS or a public URL needs the owner's approval. Set `APP_ENV=production`, `APP_DEBUG=false` and `SESSION_SECURE_COOKIE=true` in the host's `.env`. Pages are `noindex` until `PINCER_NOINDEX=false`.
