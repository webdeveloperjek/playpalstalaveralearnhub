# Playpals Talavera Learning Hub

A responsive website for the play-based learning hub in La Torre, Talavera, Nueva Ecija. It uses PHP, SQLite, HTML, CSS, and vanilla JavaScript.

## GitHub Pages

The [public site](https://webdeveloperjek.github.io/playpalstalaveralearnhub/) uses the generated `index.html` at the root of `main`. Its reservation form sends requests by email through [FormSubmit](https://formsubmit.co/documentation). The inbox owner must confirm FormSubmit’s one-time activation email before delivery starts. General enquiries can go through Facebook or the hub’s phone number.

After editing the PHP template, regenerate and commit `index.html` with `php -r "ob_start(); require 'public/index.php'; file_put_contents('index.html', ob_get_clean());"`.

## Run locally

Use PHP 8.3 or later with PDO SQLite enabled. From the project directory, run `php -S 127.0.0.1:8000 -t public` and open [the local preview](http://127.0.0.1:8000).

## Host and receive requests

- Set the hosting document root to `public/` and serve the site over HTTPS.
- PHP stores enquiries and reservation requests in `storage/requests.sqlite` by default. On a host with disposable releases, set `PLAYPALS_DB` to an absolute SQLite file path in a persistent directory outside the document root. Give the PHP process write access to that directory.
- Staff with server access can run `php requests.php` from the project directory to review submissions as newline-delimited JSON. Use the same `PLAYPALS_DB` setting as the website. Staff contact families using the details they provided and confirm available class slots directly.

## Site content

Program ages, enrollment information, and visiting details came from the hub’s [mirrored Facebook posts](https://www.govserv.org/PH/Talavera/331568440047928/Playpals-Learning-Hub---Talavera). The program and enrollment copy can be updated in `public/index.php`. The gallery uses AI-generated illustrations of activity types. The hero links to the hub’s [Facebook Videos tab](https://www.facebook.com/playtalaveralearnhub/videos/) when an approved clip is unavailable. To use the on-page video overlay, save the original clip as `public/assets/playpals-hero.mp4` and regenerate `index.html`.

Nunito is served locally under the [SIL Open Font License](public/assets/nunito-OFL.txt).
