# Sanōma — Coffee & Matcha Bar

PHP + SQLite, no framework and no build step. Needs PHP 8.1+ with pdo_sqlite and gd.

## Running

XAMPP: `sudo /opt/lampp/lampp startapache`, then open http://localhost/sanoma/
Without Apache: `/opt/lampp/bin/php -S localhost:8000 router.php`, then open http://localhost:8000/

Dashboard: `/admin/`. The first visit asks you to create the admin account (localhost only).

## Pages

Home (photo slideshow), About, Menu (photo panels per category; QR code under Dashboard → QR code), Booking, Store, Press, Journal, Events. `links.php` is the link-in-bio page.
Booking requests are saved to the dashboard; no message is sent automatically.
The Store takes orders through WhatsApp (set the number under Settings); there is no online payment.

## Site lock

Dashboard → Settings → Site lock. Visitors get a maintenance page (HTTP 503); a logged in admin sees the real site. Set a visitor password there to let people with the password in.

## Folder permissions

XAMPP's Apache runs as `daemon`, so `data/` and `uploads/` must be writable:

    chmod 777 data uploads
    chmod 666 data/sanoma.sqlite   # if the file exists

That is enough for a local machine. In production, `chown` the folders to the web server user and use 750/640.

## Backup

Copy `data/sanoma.sqlite` and `uploads/`.

## Font

The site uses Roboto Mono. The "Rindu Hujan" accent font in the asset pack is a DEMO (personal use only),
so it is not included. Buy a licence before using it.
