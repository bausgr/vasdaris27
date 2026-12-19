# Vasdaris.gr

Marketing website (Greek) for **Βασδάρης Ε.Π.Ε.**, a carpet-cleaning business and exhibition-carpet supplier in Koropi, Attica, active since 1949.

Live site: <https://vasdaris.gr/>

## What it is

A single-page site built with plain HTML, hand-written CSS and vanilla JavaScript, plus one PHP endpoint for the contact form. There is no build step, bundler, package manager or test suite.

Sections, in order: hero, history, how we work, offers, repairs, on-site cleaning, gallery, exhibitions (with the carpet colour chart), contact, footer.

## Structure

```
index.html        the whole page (lang="el")
css/general.css   design tokens, reset, type scale, buttons
css/style.css     per-section styles
css/queries.css   all responsive rules (breakpoints 75em, 64em, 44em, 34em)
js/script.js      mobile menu, sticky header, contact form submit
mailer.php        contact form endpoint (JSON in, JSON out)
.htaccess         https redirect, security headers, browser caching
img/              images, grouped by purpose (brand, banners, history, partners, ...)
pdf/              linked PDF documents
```

Fonts (Literata, Commissioner) are loaded from Google Fonts.

## Run locally

Serve the folder with any static server and open `index.html`, for example:

```powershell
npx serve .
```

The contact form needs PHP. With PHP installed you can run the whole site, form included, with:

```powershell
php -S 127.0.0.1:8000
```

`mail()` only works if the machine has a mail server, so locally the form reaches the "message could not be sent" answer. That is expected.

## Contact form (`mailer.php`)

- Accepts POST with a JSON body (`name`, `email`, `body`) and answers with JSON in Greek.
- Checks the content type and the `Origin` header, validates and length-limits every field, rejects line breaks in header fields, and has a honeypot field (`website`).
- Allows 5 messages per hour per IP address (a small file in the system temp folder).
- Sends to a fixed recipient from a fixed `noreply@` address, with the visitor's address in `Reply-To`.
- Written to run on PHP 5.2 and newer, because the current host is on an old PHP version. The subject line is encoded by hand as UTF-8.

## Deploying

The site is uploaded by FTP (FileZilla) to the web root. Upload:

`index.html`, `mailer.php`, `.htaccess`, and the `css/`, `js/`, `img/`, `pdf/` folders.

Do not upload `.git/`, `CLAUDE.md`, `README.md`, or any local-only folders. `.htaccess` is a hidden file: turn on "Force showing hidden files" in FileZilla. After uploading, send one test message through the form.

## Git workflow

`main` is what is live. Work happens on a branch (`feature/…`, `fix/…`, `chore/…`, `docs/…`), goes through a pull request, and is merged into `main` after review. Commits use Conventional Commits.

## Known to-do

- Replace the temporary hero photo (a family on a thick carpet is wanted).
- Self-host the Google Fonts.
- Optimise the large images.
- Add social links once the accounts exist.
- Move the host to a current PHP version.
