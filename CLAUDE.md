# CLAUDE.md

This file provides guidance to Claude Code (claude.ai/code) when working with code in this repository.

## Project

Single-page marketing site (Greek content) for Βασδάρης Ε.Π.Ε. — a carpet-cleaning business and exhibition-equipment supplier. It is plain static HTML, CSS and vanilla JS, plus one PHP mail endpoint. There is no package.json, build step, bundler, linter or test suite, and the folder is not a git repository yet.

The global `CLAUDE.md` stack defaults (TypeScript, Vue/Nuxt, Prisma, Vercel) do not apply here. This project is plain HTML/CSS/JS and PHP, with hand-written CSS (no Tailwind build). If you add tooling, ask Chris first. There is no Vercel deployment: the project is worked on locally only, so ignore the global Vercel rules.

The site was rebuilt from the approved "Warm Editorial" mockup (`mockups/v1-editorial.html`). The previous site is kept untouched in `_old-site/` (old `index.html`, `css/`, `js/`) for reference.

## Running it

- Static parts: serve the folder with any static server (for example a small `node` script on 127.0.0.1) and open `index.html`. Playwright blocks `file:` URLs, so use a server for screenshots.
- The contact form posts to `mailer.php` (relative to the page, so both must sit in the same folder) and needs PHP with a working `mail()`.

## Architecture

- `index.html` is the whole site as one page, `lang="el"`. Sections and ids, in order: hero, `#istoria` (timeline, stats, "why us", ICAP), `#tapitokatharistirio` (4 steps), `#prosfores` (3 offers), `#epidiorthwseis` (cards), `#epitopou`, `#gallery`, `#ektheseis` (with `#tsoxes` colour grid), `#epikoinonia` (form), footer. The ESPA and association banners sit in a row at the bottom of the hero (`.hero__support`). Nav and footer links are in-page anchors, all with matching ids.
- CSS loads in this order:
  - `css/general.css`: design tokens (`:root` colours `--cream`, `--sand`, `--terra`, `--ink`, fonts Literata and Commissioner, radii), reset, type scale, `.container`, `.section*`, `.btn*`, `.link`, `.checklist`. Root font size stays 100%.
  - `css/style.css`: per-section styles, BEM-like names (`.hero__*`, `.timeline*`, `.step*`, `.offer*`, `.card*`, `.feature*`, `.gallery`, `.logos`, `.tsoxes`, `.form*`, `.footer*`).
  - `css/queries.css`: every responsive override, as `max-width` breakpoints (75em, 64em, 44em, 34em). The mobile menu starts at 64em. Add responsive rules here, not in the other two files.
- `js/script.js` (`defer`): current year in `.year`; mobile menu (`.nav-toggle` toggles `.nav-open` on `.header` and `aria-expanded`; link click and Escape close it); `.is-scrolled` on the sticky header; contact form submit (fetch JSON to `mailer.php`, shows the server's `message`, honeypot `website` sent along); the header shrinks after 60px of scroll and grows back under 20px; the menu closes on desktop resize. Smooth scrolling is CSS (`scroll-behavior`, off for reduced motion). The `js` class on `<html>` is set inline in `<head>`; without JavaScript the nav simply wraps.
- `mailer.php` reads a JSON body (`name`, `email`, `body`, honeypot `website`), validates it and calls `mail()` to the hard-coded recipient `info@vasdaris.gr`.
- Google Fonts (Literata, Commissioner) load from the CDN. There are no other third-party scripts or icon fonts; icons are CSS masks/inline.
- Images in `img/` are grouped by purpose: `brand/` (logo files, favicon; the header and footer use `logo-vasdaris-vertical.png`, the SVG has live text and must be outlined before print), `banners/`, `backgrounds/` (the hero currently uses `bg-carpet.jpg` as a temporary photo), `partners/`, and section folders. `_unused/` holds files no page references; kept on purpose. White-on-transparent partner logos get the `.logo--mono` filter.
- `mockups/` holds the design mockup (`v1-editorial.html`), its screenshots and the logo sources. It is not part of the live site.

## Gotchas

- `mailer.php` accepts POST with a JSON content type only, checks that any `Origin` header matches the host, validates and length-limits the fields, rejects CR/LF in `name` and `email`, has a honeypot (`website`) and a per-IP limit of 5 sent messages per hour (a small file in the system temp folder; returns 429), sends from a fixed `noreply@vasdaris.gr` with `Reply-To` set to the visitor, and returns Greek error messages with status 400, 403, 405, 429 or 500. There is no CAPTCHA. Only the 405, content-type and origin checks were run (PHP CLI); the body validation, rate limit and `mail()` have not been tested on a real host: test one message after hosting.
- The hero photo is temporary: replace it with a Greek-looking family on a thick carpet when a suitable photo exists (Chris asked for dark straight hair, fair or olive skin, no blonde or curly hair, a mother with children, focus on the carpet).
- The footer has no social links on purpose (the old ones had no real URLs). Add them when the accounts exist.
- Large PDFs in `pdf/` and many images are served as-is. There is no image optimisation step; images below the fold use `loading="lazy"` (element screenshots need them forced to eager).
